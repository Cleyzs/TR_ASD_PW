<?php

require_once __DIR__ . '/../includes/auth.php'; 

$pageTitle = 'Detail Pesanan';


$tampilkanError = static function (int $code, string $judul, string $pesan) use ($pageTitle): never {
    http_response_code($code);
    require __DIR__ . DIRECTORY_SEPARATOR . 'header.php';
    ?>
    <div class="alert alert-danger">
        <h4 class="alert-heading"><?= e($judul) ?></h4>
        <p class="mb-2"><?= e($pesan) ?></p>
        <a class="alert-link" href="orders.php">Kembali ke kelola pesanan</a>
    </div>
    <?php
    require __DIR__ . DIRECTORY_SEPARATOR . 'footer.php';
    exit;
};

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    $tampilkanError(400, 'ID pesanan tidak valid', 'Tautan pesanan yang diminta tidak valid.');
}

$stmt = db()->prepare(
    'SELECT p.*, u.nama AS nama_user
     FROM pesanan p JOIN users u ON u.id = p.user_id WHERE p.id = :id'
);
$stmt->execute(['id' => $id]);
$pesanan = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pesanan) {
    $tampilkanError(404, 'Pesanan tidak ditemukan', 'Data pesanan mungkin sudah dihapus.');
}

$stmt = db()->prepare(
    'SELECT nama_produk, harga_satuan, qty, subtotal
     FROM detail_pesanan WHERE pesanan_id = :id ORDER BY id'
);
$stmt->execute(['id' => $id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusValid = ['diproses', 'dikirim', 'selesai'];
require __DIR__ . '/header.php';
?>
<a href="orders.php" class="btn btn-secondary btn-sm mb-3">&larr; Kembali</a>
<h4 class="mb-3">Detail Pesanan <?= e($pesanan['kode_pesanan']) ?></h4>

<div class="row g-3 mb-3">
    <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <h6>Akun pemesan</h6>
        <div><?= e($pesanan['nama_user']) ?></div>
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

<form method="post" action="orders.php" class="d-flex gap-2" style="max-width:360px">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= e($pesanan['id']) ?>">
    <select name="status" class="form-select">
        <?php foreach ($statusValid as $s): ?>
            <option value="<?= e($s) ?>" <?= $pesanan['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary">Ubah status</button>
</form>
<?php require __DIR__ . '/footer.php'; ?>
