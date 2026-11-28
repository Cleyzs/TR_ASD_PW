<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes'
    . DIRECTORY_SEPARATOR . 'bootstrap.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$isEdit = $id !== false && $id !== null && $id > 0;
if (isset($_GET['id']) && !$isEdit) {
    http_response_code(400);
    exit('ID produk tidak valid.');
}

$product = [
    'name' => '',
    'category_id' => '',
    'description' => '',
    'price' => '',
    'stock' => '',
    'image_path' => null,
];

if ($isEdit) {
    $statement = db()->prepare('SELECT * FROM products WHERE id = :id');
    $statement->execute(['id' => $id]);
    $storedProduct = $statement->fetch();
    if ($storedProduct === false) {
        http_response_code(404);
        exit('Produk tidak ditemukan.');
    }
    $product = $storedProduct;
}

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product['name'] = trim((string) ($_POST['name'] ?? ''));
    $product['category_id'] = (string) ($_POST['category_id'] ?? '');
    $product['description'] = trim((string) ($_POST['description'] ?? ''));
    $product['price'] = trim((string) ($_POST['price'] ?? ''));
    $product['stock'] = trim((string) ($_POST['stock'] ?? ''));

    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);

        if ($product['name'] === '' || mb_strlen($product['name']) > 150) {
            $errors[] = 'Nama produk wajib diisi dan maksimal 150 karakter.';
        }
        if (strlen($product['description']) > 65535) {
            $errors[] = 'Deskripsi produk terlalu panjang.';
        }

        $categoryId = filter_var($product['category_id'], FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId === null || $categoryId < 1) {
            $errors[] = 'Pilih kategori yang valid.';
        } else {
            $categoryCheck = db()->prepare('SELECT id FROM categories WHERE id = :id');
            $categoryCheck->execute(['id' => $categoryId]);
            if ($categoryCheck->fetch() === false) {
                $errors[] = 'Kategori yang dipilih tidak ditemukan.';
            }
        }

        if (!preg_match('/\A\d{1,10}(?:\.\d{1,2})?\z/', $product['price'])) {
            $errors[] = 'Harga harus berupa angka positif dengan maksimal 2 angka desimal.';
        }

        $stock = filter_var($product['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock === null || $stock < 0 || $stock > 4294967295) {
            $errors[] = 'Stok harus berupa bilangan bulat antara 0 dan 4.294.967.295.';
        }

        if (count($errors) === 0) {
            $newImage = store_product_image($_FILES['image'] ?? null);
            $removeImage = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';
            $imagePath = $newImage ?? ($removeImage ? null : $product['image_path']);

            try {
                if ($isEdit) {
                    $statement = db()->prepare(
                        'UPDATE products
                         SET category_id = :category_id, name = :name, description = :description,
                             price = :price, stock = :stock, image_path = :image_path
                         WHERE id = :id'
                    );
                    $statement->execute([
                        'category_id' => $categoryId,
                        'name' => $product['name'],
                        'description' => $product['description'],
                        'price' => $product['price'],
                        'stock' => $stock,
                        'image_path' => $imagePath,
                        'id' => $id,
                    ]);
                } else {
                    $statement = db()->prepare(
                        'INSERT INTO products (category_id, name, description, price, stock, image_path)
                         VALUES (:category_id, :name, :description, :price, :stock, :image_path)'
                    );
                    $statement->execute([
                        'category_id' => $categoryId,
                        'name' => $product['name'],
                        'description' => $product['description'],
                        'price' => $product['price'],
                        'stock' => $stock,
                        'image_path' => $imagePath,
                    ]);
                }
            } catch (PDOException $exception) {
                if ($newImage !== null) {
                    delete_product_image($newImage);
                }
                throw $exception;
            }

            if ($isEdit && $product['image_path'] !== $imagePath) {
                try {
                    delete_product_image($product['image_path']);
                } catch (RuntimeException $exception) {
                    error_log($exception->getMessage());
                    set_flash('warning', 'Produk tersimpan, tetapi gambar lama gagal dihapus dari server.');
                    redirect('index.php');
                }
            }

            set_flash('success', $isEdit ? 'Produk berhasil diperbarui.' : 'Produk berhasil ditambahkan.');
            redirect('index.php');
        }
    } catch (InvalidArgumentException $exception) {
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        // PDOException extends RuntimeException, jadi harus ditangkap lebih dulu
        // agar pesan SQL mentah tidak tampil ke pengguna.
        error_log($exception->getMessage());
        $errors[] = 'Data produk gagal disimpan. Periksa kembali koneksi dan struktur database.';
    } catch (RuntimeException $exception) {
        $errors[] = $exception->getMessage();
    }
}

$pageTitle = $isEdit ? 'Edit Produk' : 'Tambah Produk';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . '_header.php';
?>
<h1 class="h3 mb-3"><?= e($pageTitle) ?></h1>
<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>
<?php if ($categories === []): ?>
    <div class="alert alert-warning">
        Tambahkan kategori terlebih dahulu sebelum membuat produk.
        <a href="../categories/index.php">Kelola kategori</a>
    </div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data" class="bg-white p-4 rounded shadow-sm">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
    <div class="mb-3">
        <label class="form-label" for="name">Nama produk</label>
        <input class="form-control" id="name" name="name" maxlength="150" required value="<?= e($product['name']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="category_id">Kategori</label>
        <select class="form-select" id="category_id" name="category_id" required>
            <option value="">Pilih kategori</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= e($category['id']) ?>"
                    <?= (string) $product['category_id'] === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label" for="description">Deskripsi</label>
        <textarea class="form-control" id="description" name="description" rows="4"><?= e($product['description']) ?></textarea>
    </div>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label" for="price">Harga (Rp)</label>
            <input class="form-control" id="price" name="price" type="number" min="0" step="0.01"
                   required value="<?= e($product['price']) ?>">
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label" for="stock">Stok</label>
            <input class="form-control" id="stock" name="stock" type="number" min="0" step="1"
                   required value="<?= e($product['stock']) ?>">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label" for="image">Gambar (JPG, PNG, WebP; maks. 2 MB)</label>
        <input class="form-control" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp">
        <?php if ($isEdit && $product['image_path'] !== null): ?>
            <div class="form-check mt-2">
                <input class="form-check-input" id="remove_image" name="remove_image" type="checkbox" value="1">
                <label class="form-check-label" for="remove_image">Hapus gambar saat ini jika tidak mengganti gambar</label>
            </div>
        <?php endif; ?>
    </div>
    <button class="btn btn-primary" type="submit" <?= $categories === [] ? 'disabled' : '' ?>>Simpan</button>
    <a class="btn btn-outline-secondary" href="index.php">Batal</a>
</form>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . '_footer.php'; ?>
