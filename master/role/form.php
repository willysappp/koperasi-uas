<?php
/**
 * Form tambah / ubah role. Kode role hanya bisa diisi saat membuat role baru.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
wajib_izin($id ? 'role.ubah' : 'role.tambah');

$row = [];
if ($id > 0) {
    $st = db()->prepare('SELECT * FROM role WHERE id_role = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash_set('danger', 'Role tidak ditemukan.');
        redirect('master/role/index.php');
    }
}
$judul = $id ? 'Ubah Role' : 'Tambah Role';
$menu  = 'role';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel" style="max-width:520px">
    <form method="post" action="proses.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="mb-3">
            <label class="form-label label-form" for="kode">Kode role</label>
            <input class="form-control" id="kode" name="kode" maxlength="30" required <?= $id ? 'readonly' : '' ?>
                   value="<?= old('kode', $row['kode'] ?? '') ?>">
            <div class="form-text">Huruf kecil, angka, garis bawah. Tidak bisa diubah setelah dibuat.</div>
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="nama_role">Nama role</label>
            <input class="form-control" id="nama_role" name="nama_role" maxlength="60" required value="<?= old('nama_role', $row['nama_role'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="deskripsi">Deskripsi</label>
            <input class="form-control" id="deskripsi" name="deskripsi" maxlength="255" value="<?= old('deskripsi', $row['deskripsi'] ?? '') ?>">
        </div>
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-link" href="index.php">Batal</a>
    </form>
</section>
<?php old_bersihkan(); require __DIR__ . '/../../includes/footer.php'; ?>
