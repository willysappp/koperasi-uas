<?php
/**
 * Ganti password sendiri (semua role yang sudah login).
 */
require_once __DIR__ . '/../includes/init.php';
wajib_login();

$judul = 'Ganti Password';
$menu  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $lama = (string) ($_POST['lama'] ?? '');
    $baru = (string) ($_POST['baru'] ?? '');
    $ulang = (string) ($_POST['ulang'] ?? '');
    $id = user_aktif()['id'];

    $st = db()->prepare('SELECT password FROM `user` WHERE id_user = ?');
    $st->execute([$id]);
    $hash = (string) $st->fetchColumn();

    if (!password_verify($lama, $hash))      { flash_set('danger', 'Password lama salah.'); }
    elseif (strlen($baru) < 6)               { flash_set('danger', 'Password baru minimal 6 karakter.'); }
    elseif ($baru !== $ulang)                { flash_set('danger', 'Konfirmasi password tidak sama.'); }
    else {
        db()->prepare('UPDATE `user` SET password = ? WHERE id_user = ?')
            ->execute([password_hash($baru, PASSWORD_BCRYPT), $id]);
        catat_log('password.ubah', 'Mengganti password sendiri');
        flash_set('success', 'Password berhasil diganti.');
    }
    redirect('profil/password.php');
}

require __DIR__ . '/../includes/header.php';
?>
<section class="panel" style="max-width:480px">
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label label-form" for="lama">Password lama</label>
            <input class="form-control" type="password" id="lama" name="lama" required></div>
        <div class="mb-3"><label class="form-label label-form" for="baru">Password baru</label>
            <input class="form-control" type="password" id="baru" name="baru" minlength="6" required></div>
        <div class="mb-3"><label class="form-label label-form" for="ulang">Ulangi password baru</label>
            <input class="form-control" type="password" id="ulang" name="ulang" minlength="6" required></div>
        <button class="btn btn-primary" type="submit">Simpan password</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
