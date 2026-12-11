<?php
/**
 * Form tambah / ubah pengguna. Saat ubah, password boleh dikosongkan (tidak diganti).
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
wajib_izin($id ? 'pengguna.ubah' : 'pengguna.tambah');

$row = [];
if ($id > 0) {
    $st = db()->prepare('SELECT * FROM `user` WHERE id_user = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash_set('danger', 'Pengguna tidak ditemukan.');
        redirect('master/user/index.php');
    }
}
$roles = db()->query('SELECT id_role, kode, nama_role FROM role ORDER BY id_role')->fetchAll();
// Anggota yang belum punya akun (atau yang sedang dipakai akun ini).
$st = db()->prepare('SELECT a.id_anggota, a.nama_lengkap FROM anggota a
    WHERE a.id_anggota NOT IN (SELECT id_anggota FROM `user` WHERE id_anggota IS NOT NULL AND id_user <> ?)
    ORDER BY a.nama_lengkap');
$st->execute([$id]);
$anggota = $st->fetchAll();
$saya = $id === user_aktif()['id'];

$judul = $id ? 'Ubah Pengguna' : 'Tambah Pengguna';
$menu  = 'user';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel" style="max-width:560px">
    <form method="post" action="proses.php" novalidate autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="mb-3">
            <label class="form-label label-form" for="nama_lengkap">Nama lengkap</label>
            <input class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100" required
                   value="<?= old('nama_lengkap', $row['nama_lengkap'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="username">Username</label>
            <input class="form-control" id="username" name="username" maxlength="50" required
                   value="<?= old('username', $row['username'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="password">Password</label>
            <input class="form-control" id="password" name="password" type="password" minlength="6" <?= $id ? '' : 'required' ?>>
            <div class="form-text"><?= $id ? 'Kosongkan bila tidak ingin mengganti password.' : 'Minimal 6 karakter.' ?></div>
        </div>
        <div class="row">
            <div class="col-sm-6 mb-3">
                <label class="form-label label-form" for="id_role">Role</label>
                <select class="form-select" id="id_role" name="id_role" required <?= $saya ? 'disabled' : '' ?>>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int) $r['id_role'] ?>" <?= (int) old('id_role', $row['id_role'] ?? 3) === (int) $r['id_role'] ? 'selected' : '' ?>>
                            <?= e($r['nama_role']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($saya): ?><div class="form-text">Role akun sendiri tidak bisa diubah.</div><input type="hidden" name="id_role" value="<?= (int) $row['id_role'] ?>"><?php endif; ?>
            </div>
            <div class="col-sm-6 mb-3">
                <label class="form-label label-form" for="id_anggota">Terkait anggota</label>
                <select class="form-select" id="id_anggota" name="id_anggota">
                    <option value="">Tidak ada</option>
                    <?php foreach ($anggota as $a): ?>
                        <option value="<?= (int) $a['id_anggota'] ?>" <?= (int) old('id_anggota', $row['id_anggota'] ?? 0) === (int) $a['id_anggota'] ? 'selected' : '' ?>>
                            <?= e($a['nama_lengkap']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Wajib diisi untuk role Anggota.</div>
            </div>
        </div>
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"
                   <?= (int) ($_SESSION['old']['aktif'] ?? $row['aktif'] ?? 1) ? 'checked' : '' ?> <?= $saya ? 'disabled' : '' ?>>
            <label class="form-check-label" for="aktif">Akun aktif</label>
            <?php if ($saya): ?><input type="hidden" name="aktif" value="1"><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-link" href="index.php">Batal</a>
    </form>
</section>
<?php old_bersihkan(); require __DIR__ . '/../../includes/footer.php'; ?>
