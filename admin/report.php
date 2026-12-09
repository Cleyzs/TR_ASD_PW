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
<h4 class="mb-3">Laporan Penjualan</h4>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card"><div class="card-body">
        <div class="text-muted">Omzet (selesai)</div><div class="fs-5"><?= e(rupiah($omzet)) ?></div>
    </div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body">
        <div class="text-muted">Total pesanan</div><div class="fs-3"><?= e($totalPesanan) ?></div>
    </div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body">
        <div class="text-muted">Item terjual</div><div class="fs-3"><?= e($totalItem) ?></div>
    </div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body">
        <div class="text-muted">Rata-rata pesanan selesai</div><div class="fs-5"><?= e(rupiah($rataRata)) ?></div>
    </div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Rekap status pesanan</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Status</th><th class="text-center">Jumlah</th><th class="text-end">Nilai</th></tr></thead>
                    <tbody>
                    <?php foreach ($perStatus as $status => $data): ?>
                        <tr>
                            <td><?= pesanan_status_badge($status) ?></td>
                            <td class="text-center"><?= e($data['jml']) ?></td>
                            <td class="text-end"><?= e(rupiah($data['total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Produk terlaris</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr><th>Produk</th><th class="text-center">Terjual</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php if ($terlaris === []): ?>
                        <tr><td colspan="3" class="text-center text-muted">Belum ada penjualan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($terlaris as $item): ?>
                        <tr>
                            <td><?= e($item['nama_produk']) ?></td>
                            <td class="text-center"><?= e($item['qty']) ?></td>
                            <td class="text-end"><?= e(rupiah($item['total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header">Penjualan per hari (7 hari terakhir)</div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Tanggal</th><th class="text-center">Pesanan</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php if ($harian === []): ?>
                <tr><td colspan="3" class="text-center text-muted">Belum ada pesanan.</td></tr>
            <?php endif; ?>
            <?php foreach ($harian as $row): ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime((string) $row['tanggal']))) ?></td>
                    <td class="text-center"><?= e($row['pesanan']) ?></td>
                    <td class="text-end"><?= e(rupiah($row['total'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
