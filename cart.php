<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'cart.php';

require_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);

        $action = (string) ($_POST['action'] ?? '');
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);

        switch ($action) {
            case 'add':
                if ($productId === false || $productId === null) {
                    throw new InvalidArgumentException('Produk yang dipilih tidak valid.');
                }
                $qty = filter_var($_POST['qty'] ?? 1, FILTER_VALIDATE_INT);
                if ($qty === false || $qty === null) {
                    $qty = 1;
                }
                cart_add($productId, $qty);
                set_flash('success', 'Produk berhasil ditambahkan ke keranjang.');
                break;

            case 'update':
                if ($productId === false || $productId === null) {
                    throw new InvalidArgumentException('Produk yang dipilih tidak valid.');
                }
                $qty = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT);
                if ($qty === false || $qty === null) {
                    throw new InvalidArgumentException('Jumlah produk tidak valid.');
                }
                cart_update($productId, $qty);
                set_flash('success', 'Jumlah produk diperbarui.');
                break;

            case 'remove':
                if ($productId === false || $productId === null) {
                    throw new InvalidArgumentException('Produk yang dipilih tidak valid.');
                }
                cart_remove($productId);
                set_flash('success', 'Produk dihapus dari keranjang.');
                break;

            case 'clear':
                cart_clear();
                set_flash('success', 'Keranjang dikosongkan.');
                break;

            default:
                throw new InvalidArgumentException('Aksi keranjang tidak dikenal.');
        }
    } catch (InvalidArgumentException $exception) {
        set_flash('danger', $exception->getMessage());
    }

    redirect('cart.php');
}

$items = cart_items();
$total = cart_total($items);
$pageTitle = 'Keranjang Belanja';
$katalogUrl = katalog_url();
require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Keranjang Belanja</h1>
    <?php if ($items !== []): ?>
        <form method="post" onsubmit="return confirm('Kosongkan seluruh keranjang?')">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn btn-sm btn-outline-danger">Kosongkan</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($items === []): ?>
    <div class="bg-white rounded shadow-sm p-5 text-center">
        <p class="mb-3">Keranjang kamu masih kosong.</p>
        <a class="btn btn-primary" href="<?= e($katalogUrl) ?>">Lihat Katalog</a>
    </div>
<?php else: ?>
    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table align-middle mb-0">
            <thead>
            <tr>
                <th>Produk</th>
                <th class="text-end">Harga</th>
                <th class="text-center" style="width: 190px;">Jumlah</th>
                <th class="text-end">Subtotal</th>
                <th class="text-center">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($item['image_path'] !== null): ?>
                                <img src="uploads/products/<?= e($item['image_path']) ?>"
                                     alt="<?= e($item['name']) ?>" class="product-thumb rounded">
                            <?php endif; ?>
                            <div>
                                <div class="fw-semibold"><?= e($item['name']) ?></div>
                                <div class="text-muted small">Stok tersedia: <?= e($item['stock']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="text-end"><?= e(rupiah($item['price'])) ?></td>
                    <td>
                        <div class="d-flex align-items-center justify-content-center gap-2">
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= e($item['id']) ?>">
                                <input type="hidden" name="qty" value="<?= e($item['qty'] - 1) ?>">
                                <button class="btn btn-sm btn-outline-secondary" type="submit"
                                        aria-label="Kurangi jumlah" <?= $item['qty'] <= 1 ? 'disabled' : '' ?>>&minus;</button>
                            </form>
                            <span class="fw-semibold"><?= e($item['qty']) ?></span>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="product_id" value="<?= e($item['id']) ?>">
                                <input type="hidden" name="qty" value="<?= e($item['qty'] + 1) ?>">
                                <button class="btn btn-sm btn-outline-secondary" type="submit"
                                        aria-label="Tambah jumlah" <?= $item['qty'] >= $item['stock'] ? 'disabled' : '' ?>>+</button>
                            </form>
                        </div>
                    </td>
                    <td class="text-end fw-semibold"><?= e(rupiah($item['subtotal'])) ?></td>
                    <td class="text-center">
                        <form method="post" onsubmit="return confirm('Hapus produk ini dari keranjang?')">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= e($item['id']) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr class="table-light">
                <th colspan="3" class="text-end">Total</th>
                <th class="text-end fs-5"><?= e(rupiah($total)) ?></th>
                <th></th>
            </tr>
            </tfoot>
        </table>
    </div>

    <div class="d-flex justify-content-between mt-3">
        <a class="btn btn-outline-secondary" href="<?= e($katalogUrl) ?>">Lanjut Belanja</a>
        <a class="btn btn-primary btn-lg" href="checkout.php">Checkout</a>
    </div>
<?php endif; ?>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
