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
    <meta name="description" content="Masuk ke akun Warung Rasa untuk memesan masakan rumahan dan camilan usaha lokal.">
    <title>Masuk - Warung Rasa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<main class="auth">
    <a class="auth__brand" href="index.php">Warung <span>Rasa</span></a>

    <div class="auth__card">
        <h1 class="auth__title">Masuk</h1>
        <p class="auth__lead">Silakan masuk untuk melihat katalog dan melanjutkan pesanan Anda.</p>

        <?php if ($flash !== null): ?>
            <div class="alert alert--<?= e($flash['type'] ?? 'info') ?>" role="alert">
                <?= e($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert--danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="auth__form" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field">
                <label class="field__label" for="username">Username</label>
                <input class="input" type="text" id="username" name="username"
                       autocomplete="username" value="<?= e($username) ?>" required>
            </div>
            <div class="field">
                <label class="field__label" for="password">Password</label>
                <input class="input" type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </div>
            <button class="btn btn--primary btn--block btn--lg" type="submit">Masuk</button>
        </form>

        <p class="auth__switch">Belum punya akun? <a href="register.php">Daftar</a></p>
    </div>

    <p class="auth__footnote">Warung Rasa &middot; Masakan rumahan dari usaha lokal.</p>
</main>
</body>
</html>
