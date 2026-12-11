<?php
/**
 * Keluar: hapus session lalu kembali ke halaman login.
 */
require_once __DIR__ . '/../includes/init.php';

if (sudah_login()) {
    catat_log('logout', 'Logout');
}
$_SESSION = [];
session_destroy();
session_start();
flash_set('success', 'Anda sudah keluar.');
redirect('auth/login.php');
