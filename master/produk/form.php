<?php
/**
 * Form tambah / ubah produk pinjaman.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
wajib_izin($id ? 'produk.ubah' : 'produk.tambah');
$row = [];
if ($id > 0) {
    $st = db()->prepare('SELECT * FROM produk_pinjaman WHERE id_produk = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash_set('danger', 'Produk tidak ditemukan.');
        redirect('master/produk/index.php');
    }
}
$judul = $id ? 'Ubah Produk Pinjaman' : 'Tambah Produk Pinjaman';
$menu  = 'produk';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel" style="max-width:560px">
    <form method="post" action="proses.php" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="mb-3"><label class="form-label label-form" for="nama_produk">Nama produk</label>
            <input class="form-control" id="nama_produk" name="nama_produk" maxlength="80" required value="<?= old('nama_produk', $row['nama_produk'] ?? '') ?>"></div>
        <div class="row">
            <div class="col-sm-4 mb-3"><label class="form-label label-form" for="bunga_persen">Bunga (%/tahun)</label>
                <input class="form-control" type="number" id="bunga_persen" name="bunga_persen" min="0" max="100" step="0.01" required value="<?= old('bunga_persen', $row['bunga_persen'] ?? '12') ?>"></div>
            <div class="col-sm-4 mb-3"><label class="form-label label-form" for="tenor_maks">Tenor maks (bulan)</label>
                <input class="form-control" type="number" id="tenor_maks" name="tenor_maks" min="1" max="120" required value="<?= old('tenor_maks', $row['tenor_maks'] ?? '12') ?>"></div>
            <div class="col-sm-4 mb-3"><label class="form-label label-form" for="plafon_maks">Plafon maks (Rp)</label>
                <input class="form-control" type="number" id="plafon_maks" name="plafon_maks" min="1" step="1" required value="<?= old('plafon_maks', $row['plafon_maks'] ?? '10000000') ?>"></div>
        </div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1"
            <?= (int) ($_SESSION['old']['aktif'] ?? $row['aktif'] ?? 1) ? 'checked' : '' ?>><label class="form-check-label" for="aktif">Produk aktif (bisa dipilih saat mengajukan pinjaman)</label></div>
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-link" href="index.php">Batal</a>
    </form>
</section>
<?php old_bersihkan(); require __DIR__ . '/../../includes/footer.php'; ?>
