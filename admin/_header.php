<?php
declare(strict_types=1);

$flash = get_flash();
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
        <a class="navbar-brand" href="../products/index.php">Panel Admin</a>
        <div class="navbar-nav">
            <a class="nav-link" href="../products/index.php">Produk</a>
            <a class="nav-link" href="../categories/index.php">Kategori</a>
        </div>
    </div>
</nav>
<main class="container py-4">
    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" role="alert">
            <?= e($flash['message'] ?? '') ?>
        </div>
    <?php endif; ?>
