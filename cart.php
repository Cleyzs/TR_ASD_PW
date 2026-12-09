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
<div class="page-head">
    <h1>Keranjang Belanja</h1>
    <?php if ($items !== []): ?>
        <form method="post" onsubmit="return confirm('Kosongkan seluruh keranjang?')">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn btn--sm btn--outline-danger">Kosongkan</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($items === []): ?>
    <div class="empty-state">
        <span class="empty-state__mark" aria-hidden="true"></span>
        <h2>Keranjang masih kosong</h2>
        <p>Belum ada hidangan yang dipilih. Mulai jelajahi katalog untuk menambahkan produk.</p>
        <a class="btn btn--primary" href="<?= e($katalogUrl) ?>">Lihat Katalog</a>
    </div>
<?php else: ?>
    <div class="cart-list">
        <?php foreach ($items as $item): ?>
            <article class="cart-item">
                <div class="cart-item__product">
                    <?php if ($item['image_path'] !== null): ?>
                        <img src="uploads/products/<?= e($item['image_path']) ?>"
                             alt="<?= e($item['name']) ?>" class="product-thumb"
                             onerror="this.remove();">
                    <?php endif; ?>
                    <div>
                        <p class="cart-item__name"><?= e($item['name']) ?></p>
                        <p class="cart-item__stock">Stok tersedia: <?= e($item['stock']) ?></p>
                    </div>
                </div>

                <div>
                    <span class="cart-item__label">Harga</span>
                    <p class="cart-item__price"><?= e(rupiah($item['price'])) ?></p>
                </div>

                <div>
                    <span class="cart-item__label">Jumlah</span>
                    <div class="qty-stepper">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?= e($item['id']) ?>">
                            <input type="hidden" name="qty" value="<?= e($item['qty'] - 1) ?>">
                            <button class="qty-stepper__btn" type="submit"
                                    aria-label="Kurangi jumlah" <?= $item['qty'] <= 1 ? 'disabled' : '' ?>>&minus;</button>
                        </form>
                        <span class="qty-stepper__value"><?= e($item['qty']) ?></span>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?= e($item['id']) ?>">
                            <input type="hidden" name="qty" value="<?= e($item['qty'] + 1) ?>">
                            <button class="qty-stepper__btn" type="submit"
                                    aria-label="Tambah jumlah" <?= $item['qty'] >= $item['stock'] ? 'disabled' : '' ?>>+</button>
                        </form>
                    </div>
                </div>

                <div class="cart-item__subtotal">
                    <span class="cart-item__label">Subtotal</span>
                    <p><?= e(rupiah($item['subtotal'])) ?></p>
                </div>

                <form class="cart-item__remove" method="post"
                      onsubmit="return confirm('Hapus produk ini dari keranjang?')">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= e($item['id']) ?>">
                    <button type="submit" class="btn btn--sm btn--outline-danger">Hapus</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="cart-summary">
        <div class="cart-summary__row">
            <span>Total belanja</span>
            <span class="cart-summary__total"><?= e(rupiah($total)) ?></span>
        </div>
        <div class="cart-actions">
            <a class="btn btn--outline" href="<?= e($katalogUrl) ?>">Lanjut Belanja</a>
            <a class="btn btn--primary btn--lg" href="checkout.php">Checkout</a>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
