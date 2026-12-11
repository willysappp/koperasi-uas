<?php
/**
 * Halaman login. Menampilkan juga daftar akun demo (hanya untuk tugas kuliah).
 */
require_once __DIR__ . '/../includes/init.php';

if (sudah_login()) {
    redirect(halaman_awal());
}
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | <?= e(APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="halaman-login">
    <section class="login-brand">
        <i class="bi bi-piggy-bank"></i>
        <h1>Koperasi Simpan Pinjam<br>Sejahtera Mandiri</h1>
        <p class="mb-0 text-white-50">Pencatatan simpanan, pinjaman, dan angsuran anggota.</p>
    </section>
    <section class="login-form">
        <form method="post" action="proses_login.php" autocomplete="off">
            <h2 class="h4 mb-3">Masuk</h2>
            <?php flash_tampil(); ?>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label label-form" for="username">Username</label>
                <input class="form-control" id="username" name="username" required autofocus value="<?= old('username') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label label-form" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Masuk</button>
            </details>
        </form>
    </section>
</div>
</body>
</html>
<?php old_bersihkan(); ?>
