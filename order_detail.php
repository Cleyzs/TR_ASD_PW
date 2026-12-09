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
        <a class="btn btn--primary" href="orders.php">Kembali ke riwayat pesanan</a>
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
<div class="page-head">
    <div>
        <p class="eyebrow">Pesanan <?= e($order['kode_pesanan']) ?></p>
        <h1>Detail Pesanan</h1>
    </div>
    <a class="btn btn--outline" href="orders.php">Kembali ke Riwayat</a>
</div>

<div class="panel">
    <div class="panel__body">
        <div class="meta-grid">
            <div class="meta-item">
                <p class="meta-item__label">Kode Pesanan</p>
                <p class="meta-item__value"><?= e($order['kode_pesanan']) ?></p>
            </div>
            <div class="meta-item">
                <p class="meta-item__label">Tanggal</p>
                <p class="meta-item__value"><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></p>
            </div>
            <div class="meta-item">
                <p class="meta-item__label">Status</p>
                <p><?= pesanan_status_badge($status) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="detail-layout section-block">
    <div class="stack">
        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Status Pesanan</h2>
            </div>
            <div class="panel__body">
                <ol class="status-timeline">
                    <?php foreach ($steps as $key => $description): ?>
                        <?php $index = array_search($key, $stepKeys, true); ?>
                        <li class="status-timeline__step<?= $index !== false && $index <= $currentIndex ? ' is-done' : '' ?>">
                            <span class="status-timeline__marker" aria-hidden="true"></span>
                            <div>
                                <p class="status-timeline__title"><?= e(ucfirst($key)) ?></p>
                                <p class="status-timeline__desc"><?= e($description) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>

        <section class="panel">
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
                    <?php foreach ($details as $detail): ?>
                        <tr>
                            <td><?= e($detail['nama_produk']) ?></td>
                            <td class="u-end u-nowrap"><?= e(rupiah($detail['harga_satuan'])) ?></td>
                            <td class="u-center"><?= e($detail['qty']) ?></td>
                            <td class="u-end u-nowrap"><?= e(rupiah($detail['subtotal'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                    <tr>
                        <th colspan="3" class="u-end">Total</th>
                        <th class="u-end u-nowrap"><?= e(rupiah($order['total_harga'])) ?></th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>

    <aside class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Data Pengiriman</h2>
        </div>
        <div class="panel__body">
            <div class="meta-grid">
                <div class="meta-item">
                    <p class="meta-item__label">Nama penerima</p>
                    <p class="meta-item__value"><?= e($order['nama_penerima']) ?></p>
                </div>
                <div class="meta-item">
                    <p class="meta-item__label">Telepon</p>
                    <p class="meta-item__value"><?= e($order['telepon']) ?></p>
                </div>
                <div class="meta-item">
                    <p class="meta-item__label">Alamat</p>
                    <p class="meta-item__value"><?= e($order['alamat']) ?></p>
                </div>
                <div class="meta-item">
                    <p class="meta-item__label">Catatan</p>
                    <p class="meta-item__value">
                        <?= $order['catatan'] === '' ? '<span class="u-muted">-</span>' : e($order['catatan']) ?>
                    </p>
                </div>
            </div>
        </div>
    </aside>
</div>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
