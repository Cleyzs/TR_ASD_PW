<?php
declare(strict_types=1);

$flash = get_flash();
$base = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin' ? '' : '../';
$cssBase = $base === '' ? '../' : '../../';
$namaAdmin = is_string($_SESSION['nama'] ?? null) ? $_SESSION['nama'] : '';

// Penanda menu aktif berdasarkan berkas yang sedang dibuka.
$skripAdmin = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$aktifDashboard = str_ends_with($skripAdmin, '/admin/index.php');
$aktifProduk = str_contains($skripAdmin, '/admin/products/');
$aktifPesanan = str_contains($skripAdmin, '/admin/orders.php')
    || str_contains($skripAdmin, '/admin/order_detail.php');
$aktifLaporan = str_ends_with($skripAdmin, '/admin/report.php');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Panel pengelola Warung Rasa untuk mengatur produk, pesanan, dan laporan penjualan.">
    <title><?= e($pageTitle ?? 'Admin') ?> - Warung Rasa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e($cssBase) ?>assets/css/style.css">
</head>
<body class="admin-body">
<a class="skip-link" href="#konten-admin">Lewati ke konten admin</a>

<header class="admin-header">
    <div class="container admin-header__inner">
        <a class="admin-brand" href="<?= e($base) ?>index.php">
            Warung <span>Rasa</span> <small class="admin-brand__tag">Admin</small>
        </a>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <a class="admin-nav__link<?= $aktifDashboard ? ' is-active' : '' ?>" href="<?= e($base) ?>index.php">Dashboard</a>
            <a class="admin-nav__link<?= $aktifProduk ? ' is-active' : '' ?>" href="<?= e($base) ?>products/index.php">Produk</a>
            <a class="admin-nav__link<?= $aktifPesanan ? ' is-active' : '' ?>" href="<?= e($base) ?>orders.php">Pesanan</a>
            <a class="admin-nav__link<?= $aktifLaporan ? ' is-active' : '' ?>" href="<?= e($base) ?>report.php">Laporan</a>
        </nav>

        <div class="admin-user">
            <span class="admin-user__name"><?= e($namaAdmin) ?></span>
            <a class="btn btn--outline btn--sm" href="<?= e($base) ?>../logout.php">Keluar</a>
        </div>
    </div>
</header>

<main class="admin-main" id="konten-admin">
    <?php if ($flash !== null): ?>
        <div class="alert alert--<?= e($flash['type'] ?? 'info') ?>" role="alert">
            <?= e($flash['message'] ?? '') ?>
        </div>
    <?php endif; ?>
