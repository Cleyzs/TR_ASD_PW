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
    <meta name="description" content="Daftar akun Warung Rasa untuk memesan masakan rumahan dan camilan usaha lokal.">
    <title>Daftar - Warung Rasa</title>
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
        <h1 class="auth__title">Daftar akun</h1>
        <p class="auth__lead">Buat akun untuk memesan masakan rumahan favorit Anda.</p>

        <?php if ($errors): ?>
            <div class="alert alert--danger" role="alert">
                <p class="alert__title">Pendaftaran belum berhasil</p>
                <ul>
                    <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="auth__form" method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field">
                <label class="field__label" for="username">Username</label>
                <input class="input" id="username" name="username" maxlength="30"
                       autocomplete="username" value="<?= e($username) ?>" required>
            </div>
            <div class="field">
                <label class="field__label" for="nama">Nama</label>
                <input class="input" id="nama" name="nama"
                       autocomplete="name" value="<?= e($nama) ?>" required>
            </div>
            <div class="field">
                <label class="field__label" for="password">Password</label>
                <input class="input" type="password" id="password" name="password"
                       autocomplete="new-password" required>
                <span class="field__hint">Minimal 6 karakter.</span>
            </div>
            <div class="field">
                <label class="field__label" for="konfirmasi">Ulangi password</label>
                <input class="input" type="password" id="konfirmasi" name="konfirmasi"
                       autocomplete="new-password" required>
            </div>
            <button class="btn btn--primary btn--block btn--lg" type="submit">Daftar</button>
        </form>

        <p class="auth__switch">Sudah punya akun? <a href="login.php">Masuk</a></p>
    </div>

    <p class="auth__footnote">Warung Rasa &middot; Masakan rumahan dari usaha lokal.</p>
</main>
</body>
</html>
