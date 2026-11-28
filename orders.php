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
require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Pesanan Saya</h1>
    <a class="btn btn-outline-secondary" href="<?= e(katalog_url()) ?>">Lanjut Belanja</a>
</div>

<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table align-middle mb-0">
        <thead>
        <tr>
            <th>Kode Pesanan</th>
            <th>Tanggal</th>
            <th class="text-center">Item</th>
            <th class="text-end">Total</th>
            <th class="text-center">Status</th>
            <th class="text-center">Aksi</th>
        </tr>
        </thead>
        <tbody>
        <?php if ($orders === []): ?>
            <tr><td colspan="6" class="text-center py-4">Belum ada pesanan.</td></tr>
        <?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td class="fw-semibold"><?= e($order['kode_pesanan']) ?></td>
                <td><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></td>
                <td class="text-center"><?= e($order['total_qty']) ?></td>
                <td class="text-end"><?= e(rupiah($order['total_harga'])) ?></td>
                <td class="text-center"><?= pesanan_status_badge((string) $order['status']) ?></td>
                <td class="text-center">
                    <a class="btn btn-sm btn-outline-primary"
                       href="order_detail.php?id=<?= e($order['id']) ?>">Detail</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'user_footer.php'; ?>
