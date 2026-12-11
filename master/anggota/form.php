<?php
/**
 * Form tambah / ubah anggota. Bila ada ?id= maka mode ubah.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_login();

$id  = (int) ($_GET['id'] ?? 0);
wajib_izin($id ? 'anggota.ubah' : 'anggota.tambah');
$row = [];
if ($id > 0) {
    $st = db()->prepare('SELECT * FROM anggota WHERE id_anggota = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash_set('danger', 'Anggota tidak ditemukan.');
        redirect('master/anggota/index.php');
    }
}

$judul = $id ? 'Ubah Anggota' : 'Tambah Anggota';
$menu  = 'anggota';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel" style="max-width:640px">
    <form method="post" action="proses.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="mb-3">
            <label class="form-label label-form" for="nama_lengkap">Nama lengkap</label>
            <input class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100" required
                   value="<?= old('nama_lengkap', $row['nama_lengkap'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="NIK">NIK (16 digit)</label>
            <input class="form-control" id="NIK" name="NIK" maxlength="16" inputmode="numeric" required
                   value="<?= old('NIK', $row['NIK'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="alamat">Alamat</label>
            <textarea class="form-control" id="alamat" name="alamat" rows="2"><?= old('alamat', $row['alamat'] ?? '') ?></textarea>
        </div>
        <div class="row">
            <div class="col-sm-6 mb-3">
                <label class="form-label label-form" for="nomor_tlp">Nomor telepon</label>
                <input class="form-control" id="nomor_tlp" name="nomor_tlp" maxlength="15" inputmode="tel"
                       value="<?= old('nomor_tlp', $row['nomor_tlp'] ?? '') ?>">
            </div>
            <div class="col-sm-6 mb-3">
                <label class="form-label label-form" for="tgl_daftar">Tanggal daftar</label>
                <input class="form-control" id="tgl_daftar" name="tgl_daftar" type="date" required
                       value="<?= old('tgl_daftar', $row['tgl_daftar'] ?? date('Y-m-d')) ?>">
            </div>
        </div>
        <?php if ($id): ?>
        <p class="text-muted small">Total saldo <strong><?= rupiah($row['total_saldo']) ?></strong> berubah otomatis
            dari transaksi simpanan, jadi tidak bisa diubah di sini.</p>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-link" href="index.php">Batal</a>
    </form>
</section>
<?php old_bersihkan(); require __DIR__ . '/../../includes/footer.php'; ?>
