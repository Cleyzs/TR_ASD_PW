<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

if (sudahLogin()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$errors = [];
$nama = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    // Validasi sisi server
    if ($nama === '')                                   $errors[] = 'Nama wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))     $errors[] = 'Format email tidak valid.';
    if (strlen($password) < 6)                          $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $konfirmasi)                      $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        $stmt = mysqli_prepare($koneksi, 'SELECT id FROM users WHERE email = ?');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_get_result($stmt)->num_rows > 0) {
            $errors[] = 'Email sudah terdaftar.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT); // password disimpan dalam bentuk hash
        // Role selalu 'user'. Admin hanya dibuat lewat data awal SQL.
        $stmt = mysqli_prepare($koneksi, "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'user')");
        mysqli_stmt_bind_param($stmt, 'sss', $nama, $email, $hash);
        mysqli_stmt_execute($stmt);
        $_SESSION['flash'] = 'Pendaftaran berhasil. Silakan masuk.';
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width:420px">
    <div class="card shadow-sm mt-5">
        <div class="card-body p-4">
            <h4 class="mb-3">Daftar akun</h4>
            <?php if ($errors): ?>
                <div class="alert alert-danger mb-3"><ul class="mb-0">
                    <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
                </ul></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3"><label class="form-label">Nama</label>
                    <input name="nama" class="form-control" value="<?= e($nama) ?>" required></div>
                <div class="mb-3"><label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required></div>
                <div class="mb-3"><label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Ulangi password</label>
                    <input type="password" name="konfirmasi" class="form-control" required></div>
                <button class="btn btn-primary w-100">Daftar</button>
            </form>
            <p class="mt-3 mb-0 text-center">Sudah punya akun? <a href="login.php">Masuk</a></p>
        </div>
    </div>
</div>
</body>
</html>
