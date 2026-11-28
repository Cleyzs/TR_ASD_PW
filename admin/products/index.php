<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes'
    . DIRECTORY_SEPARATOR . 'bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            throw new InvalidArgumentException('Produk yang dipilih tidak valid.');
        }

        $statement = db()->prepare('SELECT image_path FROM products WHERE id = :id');
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();
        if ($product === false) {
            throw new InvalidArgumentException('Produk tidak ditemukan.');
        }

        db()->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $id]);
        try {
            delete_product_image($product['image_path']);
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            set_flash('warning', 'Produk terhapus, tetapi file gambarnya gagal dihapus dari server.');
            redirect('index.php');
        }

        set_flash('success', 'Produk berhasil dihapus.');
        redirect('index.php');
    } catch (InvalidArgumentException $exception) {
        set_flash('danger', $exception->getMessage());
        redirect('index.php');
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        set_flash(
            'danger',
            $exception->getCode() === '23000'
                ? 'Produk tidak dapat dihapus karena masih digunakan oleh data lain.'
                : 'Produk gagal dihapus karena terjadi masalah database.'
        );
        redirect('index.php');
    }
}

$statement = db()->query(
    'SELECT p.id, p.name, p.price, p.stock, p.image_path, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     ORDER BY p.id DESC'
);
$products = $statement->fetchAll();
$pageTitle = 'Kelola Produk';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . '_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Kelola Produk</h1>
    <a class="btn btn-primary" href="form.php">Tambah Produk</a>
</div>
<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-striped align-middle mb-0">
        <thead>
        <tr>
            <th>Gambar</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($products === []): ?>
            <tr><td colspan="6" class="text-center py-4">Belum ada produk.</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $product): ?>
            <tr>
                <td>
                    <?php if ($product['image_path'] !== null): ?>
                        <img src="../../uploads/products/<?= e($product['image_path']) ?>"
                             alt="<?= e($product['name']) ?>" width="64" height="48"
                             class="object-fit-cover rounded">
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td><?= e($product['name']) ?></td>
                <td><?= e($product['category_name']) ?></td>
                <td>Rp <?= e(number_format((float) $product['price'], 0, ',', '.')) ?></td>
                <td><?= e($product['stock']) ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= e($product['id']) ?>">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus produk ini?')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . '_footer.php'; ?>
