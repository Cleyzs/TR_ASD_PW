<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes'
    . DIRECTORY_SEPARATOR . 'bootstrap.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$isEdit = $id !== false && $id !== null && $id > 0;
if (isset($_GET['id']) && !$isEdit) {
    http_response_code(400);
    exit('ID kategori tidak valid.');
}

$category = ['name' => '', 'description' => ''];
if ($isEdit) {
    $statement = db()->prepare('SELECT * FROM categories WHERE id = :id');
    $statement->execute(['id' => $id]);
    $storedCategory = $statement->fetch();
    if ($storedCategory === false) {
        http_response_code(404);
        exit('Kategori tidak ditemukan.');
    }
    $category = $storedCategory;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category['name'] = trim((string) ($_POST['name'] ?? ''));
    $category['description'] = trim((string) ($_POST['description'] ?? ''));

    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);

        if ($category['name'] === '' || mb_strlen($category['name']) > 100) {
            $errors[] = 'Nama kategori wajib diisi dan maksimal 100 karakter.';
        }
        if (mb_strlen($category['description']) > 500) {
            $errors[] = 'Deskripsi kategori maksimal 500 karakter.';
        }

        if ($errors === []) {
            if ($isEdit) {
                $statement = db()->prepare(
                    'UPDATE categories SET name = :name, description = :description WHERE id = :id'
                );
                $statement->execute([
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'id' => $id,
                ]);
            } else {
                $statement = db()->prepare(
                    'INSERT INTO categories (name, description) VALUES (:name, :description)'
                );
                $statement->execute([
                    'name' => $category['name'],
                    'description' => $category['description'],
                ]);
            }

            set_flash('success', $isEdit ? 'Kategori berhasil diperbarui.' : 'Kategori berhasil ditambahkan.');
            redirect('index.php');
        }
    } catch (InvalidArgumentException $exception) {
        $errors[] = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $errors[] = $exception->getCode() === '23000'
            ? 'Nama kategori sudah digunakan.'
            : 'Kategori gagal disimpan. Periksa kembali koneksi database.';
    }
}

$pageTitle = $isEdit ? 'Edit Kategori' : 'Tambah Kategori';
require dirname(__DIR__) . DIRECTORY_SEPARATOR . '_header.php';
?>
<h1 class="h3 mb-3"><?= e($pageTitle) ?></h1>
<?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endforeach; ?>
<form method="post" class="bg-white p-4 rounded shadow-sm">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="mb-3">
        <label class="form-label" for="name">Nama kategori</label>
        <input class="form-control" id="name" name="name" maxlength="100" required value="<?= e($category['name']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label" for="description">Deskripsi</label>
        <textarea class="form-control" id="description" name="description" maxlength="500"
                  rows="4"><?= e($category['description']) ?></textarea>
    </div>
    <button class="btn btn-primary" type="submit">Simpan</button>
    <a class="btn btn-outline-secondary" href="index.php">Batal</a>
</form>
<?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . '_footer.php'; ?>
