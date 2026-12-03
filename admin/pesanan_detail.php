<?php
// Detail Pesanan Admin (Anggota 5)
require_once __DIR__ . '/../includes/bootstrap.php'; // memuat app.php + require_admin()

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    http_response_code(400);
    exit('ID pesanan tidak valid.');
}

$stmt = db()->prepare(
    'SELECT p.*, u.nama AS nama_user, u.email
     FROM pesanan p JOIN users u ON u.id = p.user_id WHERE p.id = :id'
);
$stmt->execute(['id' => $id]);
$pesanan = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pesanan) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan. <a href="pesanan.php">Kembali</a>');
}

$stmt = db()->prepare(
    'SELECT nama_produk, harga_satuan, qty, subtotal
     FROM detail_pesanan WHERE pesanan_id = :id ORDER BY id'
);
$stmt->execute(['id' => $id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusValid = ['diproses', 'dikirim', 'selesai'];
$pageTitle = 'Detail Pesanan';
require __DIR__ . '/_header.php';
?>
<a href="pesanan.php" class="btn btn-secondary btn-sm mb-3">&larr; Kembali</a>
<h4 class="mb-3">Detail Pesanan <?= e($pesanan['kode_pesanan']) ?></h4>

<div class="row g-3 mb-3">
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <h6>Akun pemesan</h6>
        <div><?= e($pesanan['nama_user']) ?> (<?= e($pesanan['email']) ?>)</div>
        <div>Tanggal: <?= e(date('d/m/Y H:i', strtotime((string)$pesanan['created_at']))) ?></div>
        <div>Status: <?= pesanan_status_badge((string)$pesanan['status']) ?></div>
    </div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <h6>Data pengiriman</h6>
        <div>Penerima: <?= e($pesanan['nama_penerima']) ?></div>
        <div>Telepon: <?= e($pesanan['telepon']) ?></div>
        <div>Alamat: <?= e($pesanan['alamat']) ?></div>
        <div>Catatan: <?= $pesanan['catatan'] === '' ? '-' : e($pesanan['catatan']) ?></div>
    </div></div></div>
</div>

<div class="table-responsive">
<table class="table table-bordered bg-white">
    <thead><tr><th>Produk</th><th class="text-end">Harga</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
        <tr>
            <td><?= e($it['nama_produk']) ?></td>
            <td class="text-end"><?= e(rupiah($it['harga_satuan'])) ?></td>
            <td class="text-center"><?= e($it['qty']) ?></td>
            <td class="text-end"><?= e(rupiah($it['subtotal'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end"><?= e(rupiah($pesanan['total_harga'])) ?></th></tr></tfoot>
</table>
</div>

<form method="post" action="pesanan.php" class="d-flex gap-2" style="max-width:360px">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= e($pesanan['id']) ?>">
    <select name="status" class="form-select">
        <?php foreach ($statusValid as $s): ?>
            <option value="<?= e($s) ?>" <?= $pesanan['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary">Ubah status</button>
</form>
<?php require __DIR__ . '/_footer.php'; ?>
