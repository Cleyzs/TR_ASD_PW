<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$omzet = (float) db()->query(
    "SELECT COALESCE(SUM(total_harga), 0) FROM pesanan WHERE status = 'selesai'"
)->fetchColumn();
$jmlSelesai = (int) db()->query(
    "SELECT COUNT(*) FROM pesanan WHERE status = 'selesai'"
)->fetchColumn();
$totalPesanan = (int) db()->query('SELECT COUNT(*) FROM pesanan')->fetchColumn();
$totalItem = (int) db()->query(
    'SELECT COALESCE(SUM(qty), 0) FROM detail_pesanan'
)->fetchColumn();
$rataRata = $jmlSelesai > 0 ? $omzet / $jmlSelesai : 0.0;

$perStatus = ['diproses' => ['jml' => 0, 'total' => 0.0], 'dikirim' => ['jml' => 0, 'total' => 0.0], 'selesai' => ['jml' => 0, 'total' => 0.0]];
foreach (db()->query(
    'SELECT status, COUNT(*) AS jml, COALESCE(SUM(total_harga), 0) AS total FROM pesanan GROUP BY status'
)->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $perStatus[$row['status']] = ['jml' => (int) $row['jml'], 'total' => (float) $row['total']];
}

$terlaris = db()->query(
    'SELECT nama_produk, SUM(qty) AS qty, SUM(subtotal) AS total
     FROM detail_pesanan
     GROUP BY nama_produk
     ORDER BY qty DESC, total DESC
     LIMIT 10'
)->fetchAll(PDO::FETCH_ASSOC);

$harian = db()->query(
    'SELECT DATE(created_at) AS tanggal, COUNT(*) AS pesanan, SUM(total_harga) AS total
     FROM pesanan
     GROUP BY DATE(created_at)
     ORDER BY tanggal DESC
     LIMIT 7'
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Laporan Penjualan';
require __DIR__ . '/header.php';
?>
<div class="admin-page-head">
    <div>
        <p class="eyebrow">Ringkasan usaha</p>
        <h1>Laporan Penjualan</h1>
    </div>
    <a class="btn btn--outline btn--sm" href="index.php">Dashboard</a>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <p class="stat-card__label">Omzet (selesai)</p>
        <p class="stat-card__value"><?= e(rupiah($omzet)) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label">Total pesanan</p>
        <p class="stat-card__value"><?= e($totalPesanan) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label">Item terjual</p>
        <p class="stat-card__value"><?= e($totalItem) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-card__label">Rata-rata pesanan selesai</p>
        <p class="stat-card__value"><?= e(rupiah($rataRata)) ?></p>
    </div>
</div>

<div class="detail-layout">
    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Rekap status pesanan</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Status</th><th class="u-center">Jumlah</th><th class="u-end">Nilai</th></tr>
                </thead>
                <tbody>
                <?php foreach ($perStatus as $status => $data): ?>
                    <tr>
                        <td><?= pesanan_status_badge($status) ?></td>
                        <td class="u-center"><?= e($data['jml']) ?></td>
                        <td class="u-end u-nowrap"><?= e(rupiah($data['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Produk terlaris</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Produk</th><th class="u-center">Terjual</th><th class="u-end">Total</th></tr>
                </thead>
                <tbody>
                <?php if ($terlaris === []): ?>
                    <tr><td colspan="3" class="table__empty">Belum ada penjualan.</td></tr>
                <?php endif; ?>
                <?php foreach ($terlaris as $item): ?>
                    <tr>
                        <td><?= e($item['nama_produk']) ?></td>
                        <td class="u-center"><?= e($item['qty']) ?></td>
                        <td class="u-end u-nowrap"><?= e(rupiah($item['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="panel section-block">
    <div class="panel__head">
        <h2 class="panel__title">Penjualan per hari (7 hari terakhir)</h2>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr><th>Tanggal</th><th class="u-center">Pesanan</th><th class="u-end">Total</th></tr>
            </thead>
            <tbody>
            <?php if ($harian === []): ?>
                <tr><td colspan="3" class="table__empty">Belum ada pesanan.</td></tr>
            <?php endif; ?>
            <?php foreach ($harian as $row): ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime((string) $row['tanggal']))) ?></td>
                    <td class="u-center"><?= e($row['pesanan']) ?></td>
                    <td class="u-end u-nowrap"><?= e(rupiah($row['total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
