<?php
/**
 * Titik masuk aplikasi: arahkan sesuai status login dan role.
 */
require_once __DIR__ . '/includes/init.php';
redirect(sudah_login() ? halaman_awal() : 'auth/login.php');
