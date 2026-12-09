<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'cart.php';

require_user();

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$product = false;

if ($productId === false || $productId === null || $productId < 1) {
    http_response_code(400);
    $pageTitle = 'ID produk tidak valid';
} else {
    $statement = db()->prepare(
        'SELECT p.id, p.name, p.description, p.price, p.stock, p.image_path,
                c.name AS category_name
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.id = :id'
    );
    $statement->execute(['id' => $productId]);
    $product = $statement->fetch();

    if ($product === false) {
        http_response_code(404);
        $pageTitle = 'Produk tidak ditemukan';
    } else {
        $pageTitle = (string) $product['name'];
    }
}

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<?php if ($product === false): ?>
    <section class="detail-message">
        <p class="eyebrow">Katalog produk</p>
        <h1><?= $productId === false || $productId === null || $productId < 1
            ? 'Tautan produk tidak valid'
            : 'Produk tidak ditemukan' ?></h1>
        <p>
            <?= $productId === false || $productId === null || $productId < 1
                ? 'ID produk yang diminta tidak valid.'
                : 'Produk mungkin sudah tidak tersedia atau telah dihapus.' ?>
        </p>
        <a class="btn btn--primary" href="index.php">Kembali ke katalog</a>
    </section>
<?php else: ?>
    <nav class="detail-breadcrumb" aria-label="Navigasi breadcrumb">
        <a href="index.php">Katalog</a>
        <span aria-hidden="true">/</span>
        <span><?= e($product['category_name']) ?></span>
    </nav>

    <article class="product-detail">
        <div class="product-detail-image">
            <?php if ($product['image_path'] !== null): ?>
                <img src="uploads/products/<?= e($product['image_path']) ?>"
                     alt="<?= e($product['name']) ?>"
                     onerror="var p = this.parentElement; this.remove(); p.classList.add('is-image-missing');">
            <?php else: ?>
                <span class="product-image-placeholder" aria-hidden="true">MAKANAN</span>
            <?php endif; ?>
        </div>
        <div class="product-detail-content">
            <p class="eyebrow"><?= e($product['category_name']) ?></p>
            <h1><?= e($product['name']) ?></h1>
            <p class="detail-price"><?= e(rupiah($product['price'])) ?></p>
            <div class="detail-divider"></div>
            <h2>Deskripsi produk</h2>
            <p class="detail-description"><?= nl2br(e($product['description'])) ?></p>
            <p class="detail-stock">
                Ketersediaan:
                <strong class="<?= (int) $product['stock'] > 0 ? 'in-stock' : 'out-of-stock' ?>">
                    <?= (int) $product['stock'] > 0
                        ? 'Tersedia (' . e($product['stock']) . ')'
                        : 'Stok habis' ?>
                </strong>
            </p>

            <?php if ((int) $product['stock'] > 0): ?>
                <form method="post" action="cart.php" class="detail-cart-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
                    <label for="qty">Jumlah</label>
                    <input class="input input--qty" id="qty" name="qty" type="number"
                           value="1" min="1" max="<?= e($product['stock']) ?>" required>
                    <button class="btn btn--primary btn--lg add-to-cart-button" type="submit">
                        Tambah ke keranjang
                    </button>
                </form>
            <?php else: ?>
                <button class="btn btn--primary btn--lg add-to-cart-button" type="button" disabled>
                    Stok habis
                </button>
            <?php endif; ?>
            <a class="back-to-catalog" href="index.php">&larr; Kembali ke katalog</a>
        </div>
    </article>
<?php endif; ?>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
