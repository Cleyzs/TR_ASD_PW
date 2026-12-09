<?php

require_once __DIR__ . '/../includes/auth.php'; 

$statusValid = ['diproses', 'dikirim', 'selesai'];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verify_csrf_token($_POST['csrf_token'] ?? null);
        $id     = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $status = (string)($_POST['status'] ?? '');

        if ($id !== false && $id !== null && $id > 0 && in_array($status, $statusValid, true)) {
            $stmt = db()->prepare('UPDATE pesanan SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $status, 'id' => $id]);
            set_flash('success', "Status pesanan #$id diubah menjadi $status.");
        } else {
            set_flash('danger', 'Data tidak valid.');
        }
    } catch (InvalidArgumentException $ex) {
        set_flash('danger', $ex->getMessage());
    }
    header('Location: orders.php');
    exit;
}


$filter = (string)($_GET['status'] ?? '');
$sql = 'SELECT p.id, p.kode_pesanan, p.total_harga, p.status, p.created_at, u.nama
        FROM pesanan p JOIN users u ON u.id = p.user_id';
$params = [];
if (in_array($filter, $statusValid, true)) {
    $sql .= ' WHERE p.status = :status';
    $params['status'] = $filter;
} else {
    $filter = '';
}
$stmt = db()->prepare($sql . ' ORDER BY p.id DESC');
$stmt->execute($params);
$daftar = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Kelola Pesanan';
require __DIR__ . '/header.php';
?>
<h4 class="mb-3">Kelola Pesanan</h4>

<div class="mb-3">
    <a href="orders.php" class="btn btn-sm <?= $filter === '' ? 'btn-dark' : 'btn-outline-dark' ?>">Semua</a>
    <?php foreach ($statusValid as $s): ?>
        <a href="orders.php?status=<?= e($s) ?>" class="btn btn-sm <?= $filter === $s ? 'btn-dark' : 'btn-outline-dark' ?>"><?= e(ucfirst($s)) ?></a>
    <?php endforeach; ?>
</div>

<div class="table-responsive">
<table class="table table-bordered align-middle bg-white">
    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Ubah status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if ($daftar === []): ?>
        <tr><td colspan="7" class="text-center text-muted">Tidak ada pesanan.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $p): ?>
        <tr>
            <td><?= e($p['kode_pesanan']) ?></td>
            <td><?= e($p['nama']) ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime((string)$p['created_at']))) ?></td>
            <td><?= e(rupiah($p['total_harga'])) ?></td>
            <td><?= pesanan_status_badge((string)$p['status']) ?></td>
            <td>
                <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= e($p['id']) ?>">
                    <select name="status" class="form-select form-select-sm">
                        <?php foreach ($statusValid as $s): ?>
                            <option value="<?= e($s) ?>" <?= $p['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary btn-sm">Simpan</button>
                </form>
            </td>
            <td><a class="btn btn-outline-secondary btn-sm" href="order_detail.php?id=<?= e($p['id']) ?>">Detail</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/footer.php'; ?>
