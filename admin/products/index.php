<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes'
    . DIRECTORY_SEPARATOR . 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['category_action'])) {
    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);
        $action = (string) $_POST['category_action'];
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('Nama kategori wajib diisi dan maksimal 100 karakter.');
        }
        if (mb_strlen($description) > 500) {
            throw new InvalidArgumentException('Deskripsi kategori maksimal 500 karakter.');
        }

        if ($action === 'add') {
            $statement = db()->prepare('INSERT INTO categories (name, description) VALUES (:name, :description)');
            $statement->execute(['name' => $name, 'description' => $description]);
            set_flash('success', 'Kategori berhasil ditambahkan.');
        } elseif ($action === 'edit') {
            if ($id === false || $id === null || $id < 1) {
                throw new InvalidArgumentException('Kategori yang dipilih tidak valid.');
            }
            $statement = db()->prepare('UPDATE categories SET name = :name, description = :description WHERE id = :id');
            $statement->execute(['name' => $name, 'description' => $description, 'id' => $id]);
            set_flash('success', 'Kategori berhasil diperbarui.');
        } elseif ($action === 'delete') {
            if ($id === false || $id === null || $id < 1) {
                throw new InvalidArgumentException('Kategori yang dipilih tidak valid.');
            }
            db()->prepare('DELETE FROM categories WHERE id = :id')->execute(['id' => $id]);
            set_flash('success', 'Kategori berhasil dihapus.');
        } else {
            throw new InvalidArgumentException('Aksi kategori tidak dikenal.');
        }

        redirect('index.php#kategori');
    } catch (InvalidArgumentException $exception) {
        set_flash('danger', $exception->getMessage());
        redirect('index.php#kategori');
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        set_flash(
            'danger',
            $exception->getCode() === '23000'
                ? 'Nama kategori sudah digunakan atau kategori masih dipakai produk.'
                : 'Kategori gagal disimpan karena masalah database.'
        );
        redirect('index.php#kategori');
    }
}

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
    'SELECT p.id, p.name, p.price, p.stock, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     ORDER BY p.id DESC'
);
$products = $statement->fetchAll();

$categories = db()->query(
    'SELECT c.id, c.name, c.description, COUNT(p.id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name, c.description
     ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Kelola Produk';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Kelola Produk</h1>
    <a class="btn btn-primary" href="form.php">Tambah Produk</a>
</div>
<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-striped align-middle mb-0">
        <thead>
        <tr>
            <th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($products === []): ?>
            <tr><td colspan="5" class="text-center py-4">Belum ada produk.</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $product): ?>
            <tr>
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

<section id="kategori" class="card mt-4">
    <div class="card-header">Kategori produk</div>
    <div class="card-body">
        <form method="post" class="row g-2 mb-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="category_action" value="add">
            <div class="col-md-4">
                <input class="form-control" name="name" maxlength="100" placeholder="Nama kategori" required>
            </div>
            <div class="col-md-6">
                <input class="form-control" name="description" maxlength="500" placeholder="Deskripsi (opsional)">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">Tambah</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                <tr><th>Nama</th><th>Deskripsi</th><th class="text-center">Produk</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($categories === []): ?>
                    <tr><td colspan="4" class="text-center text-muted">Belum ada kategori.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= e($category['name']) ?></td>
                        <td><?= e($category['description']) ?></td>
                        <td class="text-center"><?= e($category['product_count']) ?></td>
                        <td class="text-nowrap">
                            <button class="btn btn-sm btn-outline-primary" type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#edit-kategori-<?= e($category['id']) ?>">
                                Edit
                            </button>
                            <form method="post" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="category_action" value="delete">
                                <input type="hidden" name="id" value="<?= e($category['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <tr class="collapse" id="edit-kategori-<?= e($category['id']) ?>">
                        <td colspan="4">
                            <form method="post" class="row g-2">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="category_action" value="edit">
                                <input type="hidden" name="id" value="<?= e($category['id']) ?>">
                                <div class="col-md-4">
                                    <input class="form-control form-control-sm" name="name" maxlength="100"
                                           value="<?= e($category['name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <input class="form-control form-control-sm" name="description" maxlength="500"
                                           value="<?= e($category['description']) ?>">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-sm btn-primary w-100" type="submit">Simpan</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'footer.php'; ?>
