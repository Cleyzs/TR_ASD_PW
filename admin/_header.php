<?php
declare(strict_types=1);

// Layout admin bersama (Anggota 3 + Anggota 5).
// Dipakai halaman di admin/ (dashboard, pesanan) dan di admin/products/, admin/categories/.
// $base = awalan link supaya menu benar dari folder mana pun.
$flash = get_flash();
$base = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin' ? '' : '../';
$namaAdmin = is_string($_SESSION['nama'] ?? null) ? $_SESSION['nama'] : '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Admin') ?> - Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= e($base) ?>index.php">Panel Admin</a>
        <div class="navbar-nav me-auto">
            <a class="nav-link" href="<?= e($base) ?>index.php">Dashboard</a>
            <a class="nav-link" href="<?= e($base) ?>products/index.php">Produk</a>
            <a class="nav-link" href="<?= e($base) ?>categories/index.php">Kategori</a>
            <a class="nav-link" href="<?= e($base) ?>pesanan.php">Pesanan</a>
        </div>
        <span class="navbar-text me-3"><?= e($namaAdmin) ?></span>
        <a class="btn btn-outline-light btn-sm" href="<?= e($base) ?>../logout.php">Keluar</a>
    </div>
</nav>
<main class="container py-4">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" role="alert">
            <?= e($flash['message'] ?? '') ?>
        </div>
    <?php endif; ?>
