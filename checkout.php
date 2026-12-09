<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'cart.php';

$userId = require_user();

$items = cart_items();
if ($items === []) {
    set_flash('warning', 'Keranjang masih kosong. Tambahkan produk terlebih dahulu.');
    redirect('cart.php');
}

$form = [
    'nama_penerima' => '',
    'telepon' => '',
    'alamat' => '',
    'catatan' => '',
];

if (!isset($_POST['nama_penerima'])) {
    try {
        $statement = db()->prepare('SELECT nama FROM users WHERE id = :id');
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();
        if ($user !== false) {
            $form['nama_penerima'] = (string) $user['nama'];
        }
    } catch (PDOException $exception) {
        
        error_log($exception->getMessage());
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['nama_penerima'] = trim((string) ($_POST['nama_penerima'] ?? ''));
    $form['telepon'] = trim((string) ($_POST['telepon'] ?? ''));
    $form['alamat'] = trim((string) ($_POST['alamat'] ?? ''));
    $form['catatan'] = trim((string) ($_POST['catatan'] ?? ''));

    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);

        if ($form['nama_penerima'] === '' || mb_strlen($form['nama_penerima']) > 100) {
            $errors[] = 'Nama penerima wajib diisi dan maksimal 100 karakter.';
        }

        if ($form['telepon'] === '' || !preg_match('/\A[0-9+\-\s()]{8,20}\z/', $form['telepon'])) {
            $errors[] = 'Nomor telepon wajib diisi (8-20 digit, boleh memakai +, -, atau spasi).';
        }

        if ($form['alamat'] === '' || mb_strlen($form['alamat']) > 255) {
            $errors[] = 'Alamat pengiriman wajib diisi dan maksimal 255 karakter.';
        }

        if (mb_strlen($form['catatan']) > 500) {
            $errors[] = 'Catatan maksimal 500 karakter.';
        }

        if ($errors === []) {
            $pdo = db();
            $pdo->beginTransaction();

            try {
                
                $lockStatement = $pdo->prepare(
                    'SELECT id, name, price, stock FROM products WHERE id = :id FOR UPDATE'
                );

                $orderLines = [];
                $total = 0.0;

                foreach ($items as $item) {
                    $lockStatement->execute(['id' => $item['id']]);
                    $product = $lockStatement->fetch();

                    if ($product === false) {
                        throw new RuntimeException(
                            'Produk "' . $item['name'] . '" sudah tidak tersedia. Perbarui keranjang.'
                        );
                    }

                    $stock = (int) $product['stock'];
                    if ($stock < $item['qty']) {
                        throw new RuntimeException(
                            'Stok "' . $product['name'] . '" tinggal ' . $stock . '. Perbarui jumlah di keranjang.'
                        );
                    }

                    $price = (float) $product['price'];
                    $subtotal = round($price * $item['qty'], 2);
                    $total += $subtotal;

                    $orderLines[] = [
                        'product_id' => $item['id'],
                        'nama_produk' => (string) $product['name'],
                        'harga_satuan' => $price,
                        'qty' => $item['qty'],
                        'subtotal' => $subtotal,
                    ];
                }

                $total = round($total, 2);
                $kode = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

                $insertOrder = $pdo->prepare(
                    'INSERT INTO pesanan
                        (kode_pesanan, user_id, nama_penerima, telepon, alamat, catatan, total_harga, status)
                     VALUES
                        (:kode, :user_id, :nama_penerima, :telepon, :alamat, :catatan, :total, :status)'
                );
                $insertOrder->execute([
                    'kode' => $kode,
                    'user_id' => $userId,
                    'nama_penerima' => $form['nama_penerima'],
                    'telepon' => $form['telepon'],
                    'alamat' => $form['alamat'],
                    'catatan' => $form['catatan'],
                    'total' => $total,
                    'status' => 'diproses',
                ]);

                $pesananId = (int) $pdo->lastInsertId();

                $insertDetail = $pdo->prepare(
                    'INSERT INTO detail_pesanan
                        (pesanan_id, product_id, nama_produk, harga_satuan, qty, subtotal)
                     VALUES
                        (:pesanan_id, :product_id, :nama_produk, :harga_satuan, :qty, :subtotal)'
                );

                $reduceStock = $pdo->prepare(
                    'UPDATE products
                     SET stock = stock - :qty_decrement
                     WHERE id = :id AND stock >= :qty_check'
                );

                foreach ($orderLines as $line) {
                    $insertDetail->execute([
                        'pesanan_id' => $pesananId,
                        'product_id' => $line['product_id'],
                        'nama_produk' => $line['nama_produk'],
                        'harga_satuan' => $line['harga_satuan'],
                        'qty' => $line['qty'],
                        'subtotal' => $line['subtotal'],
                    ]);

                    $reduceStock->execute([
                        'qty_decrement' => $line['qty'],
                        'id' => $line['product_id'],
                        'qty_check' => $line['qty'],
                    ]);
                    if ($reduceStock->rowCount() !== 1) {
                        throw new RuntimeException(
                            'Stok "' . $line['nama_produk'] . '" tidak mencukupi. Perbarui keranjang.'
                        );
                    }
                }

                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }

            cart_clear();
            set_flash('success', 'Pesanan ' . $kode . ' berhasil dibuat.');
            redirect('order_detail.php?id=' . $pesananId . '&baru=1');
        }
    } catch (InvalidArgumentException $exception) {
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        
        error_log($exception->getMessage());
        $errors[] = 'Pesanan gagal disimpan karena masalah database. Coba lagi beberapa saat.';
    } catch (RuntimeException $exception) {
        $errors[] = $exception->getMessage();
    }
}

$total = cart_total($items);
$pageTitle = 'Checkout';
require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Langkah terakhir</p>
        <h1>Checkout</h1>
    </div>
    <a class="link-arrow" href="cart.php">Kembali ke keranjang</a>
</div>

<?php foreach ($errors as $error): ?>
    <div class="alert alert--danger" role="alert"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="checkout-layout">
    <form method="post" class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Data Pengiriman</h2>
        </div>
        <div class="panel__body">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="form-stack">
                <div class="field">
                    <label class="field__label" for="nama_penerima">Nama penerima</label>
                    <input class="input" id="nama_penerima" name="nama_penerima" maxlength="100"
                           required value="<?= e($form['nama_penerima']) ?>">
                </div>
                <div class="field">
                    <label class="field__label" for="telepon">Nomor telepon</label>
                    <input class="input" id="telepon" name="telepon" maxlength="20"
                           required value="<?= e($form['telepon']) ?>" placeholder="08xxxxxxxxxx">
                    <span class="field__hint">Contoh: 0812 3456 7890</span>
                </div>
                <div class="field">
                    <label class="field__label" for="alamat">Alamat pengiriman</label>
                    <textarea class="textarea" id="alamat" name="alamat" rows="3" maxlength="255"
                              required><?= e($form['alamat']) ?></textarea>
                </div>
                <div class="field">
                    <label class="field__label" for="catatan">Catatan (opsional)</label>
                    <textarea class="textarea" id="catatan" name="catatan" rows="2"
                              maxlength="500"><?= e($form['catatan']) ?></textarea>
                </div>
            </div>

            <div class="cart-actions section-block">
                <button class="btn btn--primary btn--lg" type="submit">Buat Pesanan</button>
                <a class="btn btn--outline" href="cart.php">Kembali ke Keranjang</a>
            </div>
        </div>
    </form>

    <aside class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Ringkasan Pesanan</h2>
        </div>
        <div class="panel__body">
            <ul class="summary-list">
                <?php foreach ($items as $item): ?>
                    <li class="summary-list__item">
                        <span>
                            <?= e($item['name']) ?>
                            <span class="summary-list__qty">x<?= e($item['qty']) ?></span>
                        </span>
                        <span><?= e(rupiah($item['subtotal'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="summary-list__total">
                <span>Total</span>
                <strong><?= e(rupiah($total)) ?></strong>
            </div>
        </div>
    </aside>
</div>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
