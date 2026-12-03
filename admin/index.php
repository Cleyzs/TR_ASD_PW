<?php
// Dashboard Admin (Anggota 5)
require_once __DIR__ . '/../includes/bootstrap.php'; // memuat app.php + require_admin()

function hitung($sql) {
    return db()->query($sql)->fetchColumn();
}

$jmlProduk  = (int)hitung('SELECT COUNT(*) FROM products');
$jmlPesanan = (int)hitung('SELECT COUNT(*) FROM pesanan');
$jmlUser    = (int)hitung("SELECT COUNT(*) FROM users WHERE role = 'user'");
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
require __DIR__ . '/_header.php';
?>
<h4 class="mb-3">Dashboard</h4>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card"><div class="card-body">
        <div class="text-muted">Jumlah produk</div><div class="fs-3"><?= e($jmlProduk) ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body">
        <div class="text-muted">Jumlah pesanan</div><div class="fs-3"><?= e($jmlPesanan) ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body">
        <div class="text-muted">Jumlah pengguna</div><div class="fs-3"><?= e($jmlUser) ?></div></div></div></div>
    <div class="col-md-3"><div class="card"><div class="card-body">
        <div class="text-muted">Pendapatan (pesanan selesai)</div><div class="fs-5"><?= e(rupiah($pendapatan)) ?></div></div></div></div>
</div>

<div class="mb-4">
    <?php foreach ($perStatus as $s => $jml): ?>
        <a href="pesanan.php?status=<?= e($s) ?>" class="text-decoration-none me-3">
            <?= pesanan_status_badge($s) ?> <?= e($jml) ?> pesanan
        </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span>Pesanan terbaru</span><a href="pesanan.php">Lihat semua</a>
    </div>
    <div class="table-responsive">
    <table class="table mb-0">
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php if ($terbaru === []): ?>
            <tr><td colspan="5" class="text-center text-muted">Belum ada pesanan.</td></tr>
        <?php endif; ?>
        <?php foreach ($terbaru as $p): ?>
            <tr>
                <td><a href="pesanan_detail.php?id=<?= e($p['id']) ?>"><?= e($p['kode_pesanan']) ?></a></td>
                <td><?= e($p['nama']) ?></td>
                <td><?= e(date('d/m/Y H:i', strtotime((string)$p['created_at']))) ?></td>
                <td><?= e(rupiah($p['total_harga'])) ?></td>
                <td><?= pesanan_status_badge((string)$p['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/_footer.php'; ?>
