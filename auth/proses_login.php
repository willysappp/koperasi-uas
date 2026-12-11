<?php
/**
 * Memproses login: cek username dan password (password_verify), batasi percobaan gagal,
 * lalu buat session dan arahkan ke halaman awal sesuai role.
 */
require_once __DIR__ . '/../includes/init.php';
csrf_cek();

$username = trim($_POST['username'] ?? '');
$password = (string) ($_POST['password'] ?? '');

/** Kembali ke form login dengan pesan. */
$gagal = function (string $pesan) use ($username): void {
    old_simpan(['username' => $username]);
    flash_set('danger', $pesan);
    redirect('auth/login.php');
};

if ($username === '' || $password === '') {
    $gagal('Username dan password wajib diisi.');
}

$st = db()->prepare('SELECT id_user, nama_lengkap, username, password, aktif, gagal_login, terkunci_sampai
                     FROM `user` WHERE username = ?');
$st->execute([$username]);
$u = $st->fetch();

if ($u && $u['terkunci_sampai'] && strtotime($u['terkunci_sampai']) > time()) {
    $gagal('Terlalu banyak percobaan gagal. Coba lagi setelah ' . date('H:i', strtotime($u['terkunci_sampai'])) . '.');
}

if (!$u || !password_verify($password, $u['password'])) {
    if ($u) {
        $n = (int) $u['gagal_login'] + 1;
        if ($n >= LOGIN_MAKS_GAGAL) {
            // Waktu kunci dihitung di PHP (bukan NOW() MySQL) supaya zona waktu server aplikasi dan database tidak bertabrakan.
            db()->prepare('UPDATE `user` SET gagal_login = 0, terkunci_sampai = ? WHERE id_user = ?')
                ->execute([date('Y-m-d H:i:s', time() + LOGIN_KUNCI_MENIT * 60), $u['id_user']]);
            catat_log('login.dikunci', 'Akun ' . $username . ' dikunci sementara', (int) $u['id_user']);
        } else {
            db()->prepare('UPDATE `user` SET gagal_login = ? WHERE id_user = ?')->execute([$n, $u['id_user']]);
        }
    }
    // Pesan sama untuk username salah, password salah, maupun akun tidak ada.
    $gagal('Username atau password salah.');
}

if (!(int) $u['aktif']) {
    $gagal('Akun ini dinonaktifkan. Hubungi Admin.');
}

db()->prepare('UPDATE `user` SET gagal_login = 0, terkunci_sampai = NULL WHERE id_user = ?')->execute([$u['id_user']]);

session_regenerate_id(true);
$_SESSION['id_user']      = (int) $u['id_user'];
$_SESSION['nama_lengkap'] = $u['nama_lengkap'];
$_SESSION['username']     = $u['username'];
catat_log('login', 'Login berhasil', (int) $u['id_user']);

redirect(halaman_awal());
