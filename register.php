<?php
// Register (Anggota 5). Role pendaftar selalu 'user'.
require_once __DIR__ . '/includes/app.php';

if (current_user_id() !== null) {
    redirect(katalog_url());
}

$errors = [];
$nama = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim((string)($_POST['nama'] ?? ''));
    $email      = trim((string)($_POST['email'] ?? ''));
    $password   = (string)($_POST['password'] ?? '');
    $konfirmasi = (string)($_POST['konfirmasi'] ?? '');

    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);
    } catch (InvalidArgumentException $ex) {
        $errors[] = $ex->getMessage();
    }

    // Validasi sisi server
    if ($nama === '')                               $errors[] = 'Nama wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (strlen($password) < 6)                      $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $konfirmasi)                  $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        $cek = db()->prepare('SELECT id FROM users WHERE email = :email');
        $cek->execute(['email' => $email]);
        if ($cek->fetch()) {
            $errors[] = 'Email sudah terdaftar.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare("INSERT INTO users (nama, email, password, role) VALUES (:nama, :email, :password, 'user')");
        $stmt->execute([
            'nama'     => $nama,
            'email'    => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT), // disimpan sebagai hash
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
    <title>Daftar - Toko Online UMKM</title>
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
    </div></div>
</div>
</body>
</html>
