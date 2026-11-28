<?php
declare(strict_types=1);

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function require_admin(): void
{
    if (($_SESSION['role'] ?? null) === 'admin') {
        return;
    }

    http_response_code(403);
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Akses ditolak</title>';
    echo '<h1>Akses ditolak</h1><p>Halaman ini hanya dapat diakses oleh Admin.</p></html>';
    exit;
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token(mixed $submittedToken): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? null;

    if (
        !is_string($submittedToken)
        || !is_string($sessionToken)
        || !hash_equals($sessionToken, $submittedToken)
    ) {
        throw new InvalidArgumentException('Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function product_upload_directory(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
        . DIRECTORY_SEPARATOR . 'products';
}

function store_product_image(mixed $file): ?string
{
    if ($file === null) {
        return null;
    }

    if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
        throw new InvalidArgumentException('Data file gambar tidak valid.');
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK || !isset($file['tmp_name'], $file['size'])) {
        throw new InvalidArgumentException('Gambar gagal diunggah. Silakan pilih ulang file gambar.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('File yang dikirim bukan unggahan yang valid.');
    }

    if ($file['size'] < 1 || $file['size'] > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('Ukuran gambar harus lebih dari 0 dan maksimal 2 MB.');
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
        throw new InvalidArgumentException('Format gambar harus JPG, PNG, atau WebP.');
    }

    $directory = product_upload_directory();
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder penyimpanan gambar tidak dapat dibuat.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Gambar tidak dapat disimpan ke server.');
    }

    return $filename;
}

function rupiah(int|float|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Badge status pesanan (diproses -> dikirim -> selesai).
 */
function pesanan_status_badge(string $status): string
{
    $map = [
        'diproses' => ['warning', 'Diproses'],
        'dikirim' => ['info', 'Dikirim'],
        'selesai' => ['success', 'Selesai'],
    ];

    [$color, $label] = $map[$status] ?? ['secondary', ucfirst($status)];

    return '<span class="badge text-bg-' . $color . '">' . e($label) . '</span>';
}

/**
 * ID user yang sedang login (di-set oleh modul autentikasi anggota 5).
 */
function current_user_id(): ?int
{
    $id = $_SESSION['user_id'] ?? null;

    if (is_int($id)) {
        return $id > 0 ? $id : null;
    }

    if (is_string($id) && ctype_digit($id)) {
        $id = (int) $id;

        return $id > 0 ? $id : null;
    }

    return null;
}

/**
 * Halaman login. Selama modul autentikasi anggota 5 belum ada,
 * arahkan ke dev_session.php (file bantu lokal) bila tersedia.
 */
function login_url(): string
{
    $root = dirname(__DIR__);

    if (is_file($root . DIRECTORY_SEPARATOR . 'login.php')) {
        return 'login.php';
    }

    if (is_file($root . DIRECTORY_SEPARATOR . 'dev_session.php')) {
        return 'dev_session.php';
    }

    return 'login.php';
}

function require_user(): int
{
    $id = current_user_id();

    if ($id !== null) {
        return $id;
    }

    set_flash('warning', 'Silakan login terlebih dahulu untuk melanjutkan.');
    redirect(login_url());
}

/**
 * Halaman katalog. Selama katalog anggota 1 belum ada, pakai halaman demo.
 */
function katalog_url(): string
{
    $root = dirname(__DIR__);

    if (is_file($root . DIRECTORY_SEPARATOR . 'index.php')) {
        return 'index.php';
    }

    if (is_file($root . DIRECTORY_SEPARATOR . 'demo_produk.php')) {
        return 'demo_produk.php';
    }

    return 'index.php';
}

function delete_product_image(?string $filename): void
{
    if ($filename === null || $filename === '') {
        return;
    }

    if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)) {
        throw new RuntimeException('Nama file gambar di database tidak valid.');
    }

    $path = product_upload_directory() . DIRECTORY_SEPARATOR . $filename;
    if (is_file($path) && !unlink($path)) {
        throw new RuntimeException('File gambar lama tidak dapat dihapus dari server.');
    }
}
