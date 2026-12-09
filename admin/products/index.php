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
<div class="admin-page-head">
    <div>
        <p class="eyebrow">Etalase warung</p>
        <h1>Kelola Produk</h1>
    </div>
    <a class="btn btn--primary" href="form.php">Tambah Produk</a>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Nama</th>
                <th>Kategori</th>
                <th class="u-end">Harga</th>
                <th class="u-center">Stok</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($products === []): ?>
                <tr><td colspan="5" class="table__empty">Belum ada produk.</td></tr>
            <?php endif; ?>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td class="u-strong"><?= e($product['name']) ?></td>
                    <td><?= e($product['category_name']) ?></td>
                    <td class="u-end u-nowrap">Rp <?= e(number_format((float) $product['price'], 0, ',', '.')) ?></td>
                    <td class="u-center"><?= e($product['stock']) ?></td>
                    <td class="u-nowrap">
                        <a class="btn btn--sm btn--outline" href="form.php?id=<?= e($product['id']) ?>">Edit</a>
                        <form method="post" class="inline-form" onsubmit="return confirm('Hapus produk ini?')">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                            <button class="btn btn--sm btn--outline-danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="kategori" class="panel section-block">
    <div class="panel__head">
        <h2 class="panel__title">Kategori produk</h2>
        <span class="u-small u-muted"><?= e(count($categories)) ?> kategori</span>
    </div>
    <div class="panel__body">
        <form method="post" class="admin-form admin-form--inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="category_action" value="add">
            <div class="field">
                <label class="field__label" for="kategori-nama">Nama kategori</label>
                <input class="input" id="kategori-nama" name="name" maxlength="100"
                       placeholder="Nama kategori" required>
            </div>
            <div class="field">
                <label class="field__label" for="kategori-deskripsi">Deskripsi (opsional)</label>
                <input class="input" id="kategori-deskripsi" name="description" maxlength="500"
                       placeholder="Deskripsi singkat">
            </div>
            <button class="btn btn--primary" type="submit">Tambah</button>
        </form>

        <?php if ($categories === []): ?>
            <p class="u-muted section-block">Belum ada kategori.</p>
        <?php else: ?>
            <div class="category-admin-list section-block">
                <?php foreach ($categories as $category): ?>
                    <article class="category-admin-item">
                        <div class="category-admin-item__head">
                            <div>
                                <p class="category-admin-item__name"><?= e($category['name']) ?></p>
                                <p class="category-admin-item__desc">
                                    <?= $category['description'] === '' ? 'Tanpa deskripsi.' : e($category['description']) ?>
                                </p>
                            </div>
                            <span class="badge badge--neutral"><?= e($category['product_count']) ?> produk</span>
                        </div>

                        <div class="category-admin-item__actions">
                            <details class="disclosure">
                                <summary>Edit</summary>
                                <div class="disclosure__panel">
                                    <form method="post" class="admin-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="category_action" value="edit">
                                        <input type="hidden" name="id" value="<?= e($category['id']) ?>">
                                        <div class="field">
                                            <label class="field__label" for="edit-nama-<?= e($category['id']) ?>">Nama kategori</label>
                                            <input class="input" id="edit-nama-<?= e($category['id']) ?>" name="name"
                                                   maxlength="100" value="<?= e($category['name']) ?>" required>
                                        </div>
                                        <div class="field">
                                            <label class="field__label" for="edit-desc-<?= e($category['id']) ?>">Deskripsi</label>
                                            <input class="input" id="edit-desc-<?= e($category['id']) ?>" name="description"
                                                   maxlength="500" value="<?= e($category['description']) ?>">
                                        </div>
                                        <div class="admin-form__actions">
                                            <button class="btn btn--primary btn--sm" type="submit">Simpan</button>
                                            <button class="btn btn--sm btn--outline-danger" type="submit"
                                                    form="hapus-kategori-<?= e($category['id']) ?>"
                                                    onclick="return confirm('Hapus kategori ini?')">Hapus</button>
                                        </div>
                                    </form>
                                </div>
                            </details>

                            <!-- Form terpisah agar tombol Hapus di dalam panel edit tetap valid. -->
                            <form method="post" id="hapus-kategori-<?= e($category['id']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="category_action" value="delete">
                                <input type="hidden" name="id" value="<?= e($category['id']) ?>">
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'footer.php'; ?>
