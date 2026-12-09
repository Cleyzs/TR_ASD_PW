<?php

require_once __DIR__ . '/../includes/auth.php'; 

function hitung($sql) {
    return db()->query($sql)->fetchColumn();
}

$jmlProduk  = (int)hitung('SELECT COUNT(*) FROM products');
$jmlPesanan = (int)hitung('SELECT COUNT(*) FROM pesanan');
$jmlUser    = (int)hitung('SELECT COUNT(*) FROM users');
$pendapatan = hitung("SELECT COALESCE(SUM(total_harga), 0) FROM pesanan WHERE status = 'selesai'");

$perStatus = ['diproses' => 0, 'dikirim' => 0, 'selesai' => 0];
foreach (db()->query('SELECT status, COUNT(*) AS jml FROM pesanan GROUP BY status')->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $perStatus[$r['status']] = (int)$r['jml'];
}

$terbaru = db()->query(
    'SELECT p.id, p.kode_pesanan, p.total_harga, p.status, p.created_at, u.nama
     FROM pesanan p JOIN users u ON u.id = p.user_id
     ORDER BY p.id DESC LIMIT 5'
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Dashboard';
require __DIR__ . '/header.php';
?>
<div class="admin-page-head">
    <div>
        <p class="eyebrow">Panel pengelola</p>
        <h1>Dashboard</h1>
    </div>
    <a class="btn btn--outline btn--sm" href="report.php">Lihat laporan</a>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <p class="stat-card__label">Jumlah produk</p>
        <p class="stat-card__value"><?= e($jmlProduk) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label">Jumlah pesanan</p>
        <p class="stat-card__value"><?= e($jmlPesanan) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label">Jumlah pengguna</p>
        <p class="stat-card__value"><?= e($jmlUser) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label">Pendapatan selesai</p>
        <p class="stat-card__value"><?= e(rupiah($pendapatan)) ?></p>
    </div>
</div>

<div class="filter-bar">
    <?php foreach ($perStatus as $s => $jml): ?>
        <a class="filter-chip" href="orders.php?status=<?= e($s) ?>">
            <?= pesanan_status_badge($s) ?>
            <span class="u-small"><?= e($jml) ?> pesanan</span>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel">
    <div class="panel__head">
        <h2 class="panel__title">Pesanan terbaru</h2>
        <a class="link-arrow" href="orders.php">Lihat semua</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Tanggal</th>
                <th class="u-end">Total</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($terbaru === []): ?>
                <tr><td colspan="5" class="table__empty">Belum ada pesanan.</td></tr>
            <?php endif; ?>
            <?php foreach ($terbaru as $p): ?>
                <tr>
                    <td><a href="order_detail.php?id=<?= e($p['id']) ?>"><?= e($p['kode_pesanan']) ?></a></td>
                    <td><?= e($p['nama']) ?></td>
                    <td class="u-nowrap"><?= e(date('d/m/Y H:i', strtotime((string)$p['created_at']))) ?></td>
                    <td class="u-end u-nowrap"><?= e(rupiah($p['total_harga'])) ?></td>
                    <td><?= pesanan_status_badge((string)$p['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
