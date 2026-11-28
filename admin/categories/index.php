<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes'
    . DIRECTORY_SEPARATOR . 'bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            throw new InvalidArgumentException('Kategori yang dipilih tidak valid.');
        }

        db()->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $id]);
        set_flash('success', 'Kategori berhasil dihapus.');
    } catch (InvalidArgumentException $exception) {
        set_flash('danger', $exception->getMessage());
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        set_flash(
            'danger',
            $exception->getCode() === '23000'
                ? 'Kategori tidak dapat dihapus karena masih digunakan oleh produk.'
                : 'Kategori gagal dihapus karena terjadi masalah database.'
        );
    }

    redirect('index.php');
}

$categories = db()->query(
    'SELECT c.id, c.name, c.description, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name, c.description
     ORDER BY c.name'
)->fetchAll();
$pageTitle = 'Kelola Kategori';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . '_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Kelola Kategori</h1>
    <a class="btn btn-primary" href="form.php">Tambah Kategori</a>
</div>
<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-striped align-middle mb-0">
        <thead><tr><th>Nama</th><th>Deskripsi</th><th>Jumlah produk</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if ($categories === []): ?>
            <tr><td colspan="4" class="text-center py-4">Belum ada kategori.</td></tr>
        <?php endif; ?>
        <?php foreach ($categories as $category): ?>
            <tr>
                <td><?= e($category['name']) ?></td>
                <td><?= e($category['description']) ?></td>
                <td><?= e($category['product_count']) ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-outline-primary" href="form.php?id=<?= e($category['id']) ?>">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= e($category['id']) ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . '_footer.php'; ?>
