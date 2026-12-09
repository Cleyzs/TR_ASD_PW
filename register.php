<?php

require_once __DIR__ . '/includes/app.php';

if (current_user_id() !== null) {
    redirect(katalog_url());
}

$errors = [];
$username = $nama = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim((string)($_POST['username'] ?? ''));
    $nama       = trim((string)($_POST['nama'] ?? ''));
    $password   = (string)($_POST['password'] ?? '');
    $konfirmasi = (string)($_POST['konfirmasi'] ?? '');

    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);
    } catch (InvalidArgumentException $ex) {
        $errors[] = $ex->getMessage();
    }

    if (!preg_match('/\A[a-zA-Z0-9_]{3,30}\z/', $username)) {
        $errors[] = 'Username wajib diisi (3-30 karakter, huruf/angka/underscore).';
    }
    if ($nama === '') {
        $errors[] = 'Nama wajib diisi.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $cek = db()->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $cek->execute(['username' => $username]);
        if ($cek->fetch()) {
            $errors[] = 'Username sudah terdaftar.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare(
            "INSERT INTO users (username, nama, password, role)
             VALUES (:username, :nama, :password, 'user')"
        );
        $stmt->execute([
            'username' => $username,
            'nama'     => $nama,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        set_flash('success', 'Pendaftaran berhasil. Silakan masuk.');
        redirect('login.php');
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - Warung Rasa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width:420px">
    <div class="card shadow-sm mt-5"><div class="card-body p-4">
        <h4 class="mb-3">Daftar akun</h4>
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0">
                <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3"><label class="form-label">Username</label>
                <input name="username" class="form-control" maxlength="30" value="<?= e($username) ?>" required></div>
            <div class="mb-3"><label class="form-label">Nama</label>
                <input name="nama" class="form-control" value="<?= e($nama) ?>" required></div>
            <div class="mb-3"><label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Ulangi password</label>
                <input type="password" name="konfirmasi" class="form-control" required></div>
            <button class="btn btn-primary w-100">Daftar</button>
        </form>
        <p class="mt-3 mb-0 text-center">Sudah punya akun? <a href="login.php">Masuk</a></p>
    </div></div>
</div>
</body>
</html>
