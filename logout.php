<?php
// Logout (Anggota 5). includes/user_header.php otomatis menampilkan link ini bila file ada.
require_once __DIR__ . '/includes/app.php';

$_SESSION = [];
session_destroy();
redirect('login.php');
