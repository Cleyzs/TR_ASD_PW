<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'cart.php';

$flash = get_flash();
$cartCount = cart_count();
$userId = current_user_id();
$userName = $_SESSION['nama'] ?? null;
$katalogUrl = katalog_url();

$logoutUrl = 'logout.php';

// Menentukan tautan navigasi yang sedang aktif (hanya untuk tampilan).
$skripAktif = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$aktifKatalog = in_array($skripAktif, ['index.php', 'detail_product.php'], true);
$aktifKeranjang = in_array($skripAktif, ['cart.php', 'checkout.php'], true);
$aktifPesanan = in_array($skripAktif, ['orders.php', 'order_detail.php'], true);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Warung Rasa — katalog masakan rumahan dan camilan usaha lokal. Pesan online dan diantar hangat ke meja Anda.">
    <title><?= e($pageTitle ?? 'Warung Rasa') ?> - Warung Rasa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="site-body">
<a class="skip-link" href="#konten">Lewati ke konten utama</a>

<header class="site-header">
    <div class="container site-header__inner">
        <a class="site-brand" href="<?= e($katalogUrl) ?>">Warung <span>Rasa</span></a>

        <!-- Navigasi CSS murni: checkbox tersembunyi mengendalikan panel menu. -->
        <input class="nav-toggle__input visually-hidden" type="checkbox" id="nav-utama" aria-label="Buka menu navigasi">
        <label class="nav-toggle" for="nav-utama" aria-hidden="true">
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
            <span class="nav-toggle__bar"></span>
        </label>

        <nav class="site-nav" aria-label="Navigasi utama">
            <ul class="site-nav__list">
                <li>
                    <a class="site-nav__link<?= $aktifKatalog ? ' is-active' : '' ?>" href="<?= e($katalogUrl) ?>">Katalog</a>
                </li>
                <li>
                    <a class="site-nav__link<?= $aktifKeranjang ? ' is-active' : '' ?>" href="cart.php">
                        Keranjang
                        <span class="cart-badge"><?= e($cartCount) ?></span>
                    </a>
                </li>
                <?php if ($userId !== null): ?>
                    <li>
                        <a class="site-nav__link<?= $aktifPesanan ? ' is-active' : '' ?>" href="orders.php">Pesanan Saya</a>
                    </li>
                <?php endif; ?>
            </ul>
            <ul class="site-nav__list site-nav__list--user">
                <?php if ($userId !== null): ?>
                    <li>
                        <span class="site-nav__user">
                            <span>Masuk sebagai</span>
                            <strong><?= e(is_string($userName) && $userName !== '' ? $userName : 'Pengguna') ?></strong>
                        </span>
                    </li>
                    <?php if ($logoutUrl !== null): ?>
                        <li><a class="btn btn--outline btn--sm" href="<?= e($logoutUrl) ?>">Keluar</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a class="site-nav__link" href="<?= e(login_url()) ?>">Masuk</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main class="site-main" id="konten">
    <div class="container">
        <?php if ($flash !== null): ?>
            <div class="alert alert--<?= e($flash['type'] ?? 'info') ?>" role="alert">
                <?= e($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>
