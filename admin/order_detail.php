<?php

require_once __DIR__ . '/../includes/auth.php'; 

$pageTitle = 'Detail Pesanan';


$tampilkanError = static function (int $code, string $judul, string $pesan) use ($pageTitle): never {
    http_response_code($code);
    require __DIR__ . DIRECTORY_SEPARATOR . 'header.php';
    ?>
    <div class="alert alert--danger">
        <h2 class="alert__title"><?= e($judul) ?></h2>
        <p><?= e($pesan) ?></p>
        <a href="orders.php">Kembali ke kelola pesanan</a>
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
<div class="admin-page-head">
    <div>
        <p class="eyebrow">Pesanan <?= e($pesanan['kode_pesanan']) ?></p>
        <h1>Detail Pesanan</h1>
    </div>
    <a href="orders.php" class="btn btn--outline btn--sm">&larr; Kembali</a>
</div>

<div class="meta-grid">
    <div class="meta-item">
        <p class="meta-item__label">Akun pemesan</p>
        <p class="meta-item__value"><?= e($pesanan['nama_user']) ?></p>
        <p class="u-small u-muted"><?= e(date('d/m/Y H:i', strtotime((string)$pesanan['created_at']))) ?></p>
        <p class="u-muted"><?= pesanan_status_badge((string)$pesanan['status']) ?></p>
    </div>
    <div class="meta-item">
        <p class="meta-item__label">Data pengiriman</p>
        <p class="meta-item__value"><?= e($pesanan['nama_penerima']) ?></p>
        <p class="u-small u-muted"><?= e($pesanan['telepon']) ?></p>
        <p class="u-small u-muted"><?= e($pesanan['alamat']) ?></p>
        <p class="u-small u-muted">Catatan: <?= $pesanan['catatan'] === '' ? '-' : e($pesanan['catatan']) ?></p>
    </div>
</div>

<section class="panel section-block">
    <div class="panel__head">
        <h2 class="panel__title">Rincian Produk</h2>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Produk</th>
                <th class="u-end">Harga</th>
                <th class="u-center">Qty</th>
                <th class="u-end">Subtotal</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td><?= e($it['nama_produk']) ?></td>
                    <td class="u-end u-nowrap"><?= e(rupiah($it['harga_satuan'])) ?></td>
                    <td class="u-center"><?= e($it['qty']) ?></td>
                    <td class="u-end u-nowrap"><?= e(rupiah($it['subtotal'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <th colspan="3" class="u-end">Total</th>
                <th class="u-end u-nowrap"><?= e(rupiah($pesanan['total_harga'])) ?></th>
            </tr>
            </tfoot>
        </table>
    </div>
</section>

<section class="panel section-block">
    <div class="panel__head">
        <h2 class="panel__title">Ubah Status Pesanan</h2>
    </div>
    <div class="panel__body">
        <form method="post" action="orders.php" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= e($pesanan['id']) ?>">
            <select name="status" class="select">
                <?php foreach ($statusValid as $s): ?>
                    <option value="<?= e($s) ?>" <?= $pesanan['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn--primary">Ubah status</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
