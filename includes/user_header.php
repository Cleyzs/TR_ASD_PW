<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'cart.php';

$flash = get_flash();
$cartCount = cart_count();
$userId = current_user_id();
$userName = $_SESSION['nama'] ?? null;
$katalogUrl = katalog_url();

if (is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logout.php')) {
    $logoutUrl = 'logout.php';
} elseif (is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'dev_session.php')) {
    $logoutUrl = 'dev_session.php?logout=1';
} else {
    $logoutUrl = null;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Toko Online') ?> - Toko Online UMKM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .product-thumb { width: 64px; height: 48px; object-fit: cover; }
        .status-dot { width: .75rem; height: .75rem; border-radius: 50%; display: inline-block; }
    </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= e($katalogUrl) ?>">Toko Online UMKM</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                aria-controls="navUtama" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navUtama">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= e($katalogUrl) ?>">Katalog</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="cart.php">
                        Keranjang
                        <?php if ($cartCount > 0): ?>
                            <span class="badge text-bg-warning"><?= e($cartCount) ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php if ($userId !== null): ?>
                    <li class="nav-item"><a class="nav-link" href="orders.php">Pesanan Saya</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if ($userId !== null): ?>
                    <li class="nav-item">
                        <span class="navbar-text me-2">
                            <?= e(is_string($userName) && $userName !== '' ? $userName : 'Pengguna') ?>
                        </span>
                    </li>
                    <?php if ($logoutUrl !== null): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e($logoutUrl) ?>">Logout</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(login_url()) ?>">Masuk</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4 flex-grow-1">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message'] ?? '') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
