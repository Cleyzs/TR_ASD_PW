<?php
declare(strict_types=1);

/**
 * ============================================================
 * HALAMAN DEMO SEMENTARA - BUKAN BAGIAN TUGAS ANGGOTA 2
 * ============================================================
 * Katalog & detail produk adalah tugas anggota 1. Halaman ini hanya
 * disediakan supaya modul keranjang bisa diuji sebelum halaman
 * katalog anggota 1 tersedia. Boleh dihapus kapan saja.
 *
 * Integrasi untuk anggota 1: cukup tampilkan tombol lewat
 * cart_add_form($product['id'], (int) $product['stock'])
 * dari includes/cart.php.
 */

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'app.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'cart.php';

$products = db()->query(
    'SELECT p.id, p.name, p.description, p.price, p.stock, p.image_path, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     ORDER BY c.name, p.name'
)->fetchAll();

$pageTitle = 'Katalog (Demo)';
require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_header.php';
?>
<div class="alert alert-info small">
    Halaman demo sementara milik anggota 2. Katalog & detail produk sebenarnya dikerjakan anggota 1.
</div>
<h1 class="h3 mb-3">Katalog Produk</h1>

<?php if ($products === []): ?>
    <div class="bg-white rounded shadow-sm p-4 text-center">
        Belum ada produk. Import <code>database/anggota2_schema.sql</code> atau tambah lewat panel admin.
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($products as $product): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <?php if ($product['image_path'] !== null): ?>
                        <img src="uploads/products/<?= e($product['image_path']) ?>"
                             class="card-img-top" alt="<?= e($product['name']) ?>"
                             style="height: 180px; object-fit: cover;">
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column">
                        <div class="text-muted small mb-1"><?= e($product['category_name']) ?></div>
                        <h2 class="h6"><?= e($product['name']) ?></h2>
                        <p class="text-muted small flex-grow-1"><?= e($product['description']) ?></p>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold"><?= e(rupiah($product['price'])) ?></span>
                            <span class="text-muted small">Stok: <?= e($product['stock']) ?></span>
                        </div>
                        <?= cart_add_form((int) $product['id'], (int) $product['stock'], 'btn btn-primary w-100') ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_footer.php'; ?>
