<?php

require_once __DIR__ . '/includes/app.php';

function tujuan_setelah_login() {
    return (($_SESSION['role'] ?? '') === 'admin') ? 'admin/index.php' : katalog_url();
}

if (current_user_id() !== null) {
    redirect(tujuan_setelah_login());
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    }

    if ($error === '' && ($username === '' || $password === '')) {
        $error = 'Username dan password wajib diisi.';
    }

    if ($error === '') {
        $stmt = db()->prepare(
            'SELECT id, nama, password, role FROM users WHERE username = :username LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];
            redirect(tujuan_setelah_login());
        }
        $error = 'Username atau password salah.';
    }
}
$flash = get_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Warung Rasa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width:420px">
    <div class="card shadow-sm mt-5"><div class="card-body p-4">
        <h4 class="mb-3">Masuk</h4>
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>"><?= e($flash['message'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3"><label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" value="<?= e($username) ?>" required></div>
            <div class="mb-3"><label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required></div>
            <button class="btn btn-primary w-100">Masuk</button>
        </form>
        <p class="mt-3 mb-0 text-center">Belum punya akun? <a href="register.php">Daftar</a></p>
    </div></div>
</div>
</body>
</html>
