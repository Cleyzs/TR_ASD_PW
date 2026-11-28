<?php
declare(strict_types=1);

/**
 * Bootstrap dasar: session, koneksi database, dan helper.
 * Tidak melakukan pengecekan role, sehingga bisa dipakai halaman User.
 *
 * Untuk halaman Admin gunakan includes/bootstrap.php yang menambahkan
 * require_admin().
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config'
    . DIRECTORY_SEPARATOR . 'database.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'helpers.php';
