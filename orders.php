<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'app.php';

$userId = require_user();

$statement = db()->prepare(
    'SELECT p.id, p.kode_pesanan, p.total_harga, p.status, p.created_at,
            COUNT(d.id) AS jumlah_item,
            COALESCE(SUM(d.qty), 0) AS total_qty
     FROM pesanan p
     LEFT JOIN detail_pesanan d ON d.pesanan_id = p.id
     WHERE p.user_id = :user_id
     GROUP BY p.id, p.kode_pesanan, p.total_harga, p.status, p.created_at
     ORDER BY p.id DESC'
);
$statement->execute(['user_id' => $userId]);
$orders = $statement->fetchAll();

$pageTitle = 'Pesanan Saya';
require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'header.php';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Riwayat transaksi</p>
        <h1>Pesanan Saya</h1>
    </div>
    <a class="btn btn--outline" href="<?= e(katalog_url()) ?>">Lanjut Belanja</a>
</div>

<?php if ($orders === []): ?>
    <div class="empty-state">
        <span class="empty-state__mark" aria-hidden="true"></span>
        <h2>Belum ada pesanan</h2>
        <p>Pesanan yang kamu buat akan tampil di sini beserta status pengirimannya.</p>
        <a class="btn btn--primary" href="<?= e(katalog_url()) ?>">Mulai Belanja</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Kode Pesanan</th>
                <th>Tanggal</th>
                <th class="u-center">Item</th>
                <th class="u-end">Total</th>
                <th class="u-center">Status</th>
                <th class="u-center">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td class="u-strong"><?= e($order['kode_pesanan']) ?></td>
                    <td class="u-nowrap"><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></td>
                    <td class="u-center"><?= e($order['total_qty']) ?></td>
                    <td class="u-end u-nowrap"><?= e(rupiah($order['total_harga'])) ?></td>
                    <td class="u-center"><?= pesanan_status_badge((string) $order['status']) ?></td>
                    <td class="u-center">
                        <a class="btn btn--sm btn--outline"
                           href="order_detail.php?id=<?= e($order['id']) ?>">Detail</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'footer.php'; ?>
