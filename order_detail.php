<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'app.php';

$userId = require_user();

$pageTitle = 'Detail Pesanan';


$tampilkanError = static function (int $code, string $judul, string $pesan) use ($pageTitle): never {
    http_response_code($code);
    require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
    ?>
    <section class="detail-message">
        <p class="eyebrow">Pesanan Saya</p>
        <h1><?= e($judul) ?></h1>
        <p><?= e($pesan) ?></p>
        <a class="btn btn-earth" href="orders.php">Kembali ke riwayat pesanan</a>
    </section>
    <?php
    require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php';
    exit;
};

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    $tampilkanError(400, 'ID pesanan tidak valid', 'Tautan pesanan yang diminta tidak valid.');
}

$statement = db()->prepare('SELECT * FROM pesanan WHERE id = :id AND user_id = :user_id');
$statement->execute(['id' => $id, 'user_id' => $userId]);
$order = $statement->fetch();

if ($order === false) {
    $tampilkanError(404, 'Pesanan tidak ditemukan', 'Pesanan ini tidak ada atau bukan milik akun kamu.');
}

$detailStatement = db()->prepare(
    'SELECT product_id, nama_produk, harga_satuan, qty, subtotal
     FROM detail_pesanan
     WHERE pesanan_id = :pesanan_id
     ORDER BY id'
);
$detailStatement->execute(['pesanan_id' => $id]);
$details = $detailStatement->fetchAll();

$status = (string) $order['status'];
$steps = [
    'diproses' => 'Pesanan diterima dan sedang diproses admin.',
    'dikirim' => 'Pesanan sedang dalam pengiriman.',
    'selesai' => 'Pesanan sudah diterima.',
];
$stepKeys = array_keys($steps);
$currentIndex = array_search($status, $stepKeys, true);
$currentIndex = $currentIndex === false ? 0 : (int) $currentIndex;

require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Detail Pesanan</h1>
    <a class="btn btn-outline-secondary" href="orders.php">Kembali ke Riwayat</a>
</div>

<div class="bg-white rounded shadow-sm p-4 mb-4">
    <div class="row gy-3">
        <div class="col-md-4">
            <div class="text-muted small">Kode Pesanan</div>
            <div class="fw-semibold"><?= e($order['kode_pesanan']) ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Tanggal</div>
            <div class="fw-semibold"><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Status</div>
            <div><?= pesanan_status_badge($status) ?></div>
        </div>
    </div>
</div>

<div class="bg-white rounded shadow-sm p-4 mb-4">
    <h2 class="h5 mb-3">Status Pesanan</h2>
    <ol class="list-group list-group-numbered">
        <?php foreach ($steps as $key => $description): ?>
            <?php $index = array_search($key, $stepKeys, true); ?>
            <li class="list-group-item d-flex justify-content-between align-items-start
                <?= $index !== false && $index <= $currentIndex ? 'list-group-item-success' : '' ?>">
                <div class="ms-2 me-auto">
                    <div class="fw-semibold"><?= e(ucfirst($key)) ?></div>
                    <div class="text-muted small"><?= e($description) ?></div>
                </div>
                <?php if ($index !== false && $index <= $currentIndex): ?>
                    <span class="badge text-bg-success rounded-pill">&#10003;</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="bg-white rounded shadow-sm">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Produk</th>
                    <th class="text-end">Harga</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Subtotal</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($details as $detail): ?>
                    <tr>
                        <td><?= e($detail['nama_produk']) ?></td>
                        <td class="text-end"><?= e(rupiah($detail['harga_satuan'])) ?></td>
                        <td class="text-center"><?= e($detail['qty']) ?></td>
                        <td class="text-end"><?= e(rupiah($detail['subtotal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr class="table-light">
                    <th colspan="3" class="text-end">Total</th>
                    <th class="text-end fs-5"><?= e(rupiah($order['total_harga'])) ?></th>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="bg-white rounded shadow-sm p-4">
            <h2 class="h5 mb-3">Data Pengiriman</h2>
            <dl class="row mb-0">
                <dt class="col-5">Nama penerima</dt>
                <dd class="col-7"><?= e($order['nama_penerima']) ?></dd>
                <dt class="col-5">Telepon</dt>
                <dd class="col-7"><?= e($order['telepon']) ?></dd>
                <dt class="col-5">Alamat</dt>
                <dd class="col-7"><?= e($order['alamat']) ?></dd>
                <dt class="col-5">Catatan</dt>
                <dd class="col-7 mb-0">
                    <?= $order['catatan'] === '' ? '<span class="text-muted">-</span>' : e($order['catatan']) ?>
                </dd>
            </dl>
        </div>
    </div>
</div>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
