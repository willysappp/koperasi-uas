<?php
/**
 * Form pengajuan pinjaman oleh petugas. Bunga mengikuti produk yang dipilih; nominal dan tenor
 * dibatasi plafon dan tenor maksimal produk. Pinjaman baru berstatus Diajukan (menunggu Manajer).
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('pinjaman.ajukan');

$judul = 'Ajukan Pinjaman';
$menu  = 'pinjaman';
$anggota = db()->query('SELECT id_anggota, nama_lengkap, NIK FROM anggota ORDER BY nama_lengkap')->fetchAll();
$produk  = db()->query('SELECT * FROM produk_pinjaman WHERE aktif = 1 ORDER BY id_produk')->fetchAll();
$pilih   = (int) ($_GET['id_anggota'] ?? old('id_anggota', 0));

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel" style="max-width:600px">
<?php if (!$anggota || !$produk): ?>
    <p class="mb-0">Butuh minimal satu anggota dan satu produk pinjaman aktif sebelum bisa mengajukan pinjaman.</p>
<?php else: ?>
    <form method="post" action="proses.php" novalidate data-pratinjau-pinjaman>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label label-form" for="id_anggota">Anggota</label>
            <select class="form-select" id="id_anggota" name="id_anggota" required>
                <option value="">Pilih anggota</option>
                <?php foreach ($anggota as $a): ?>
                    <option value="<?= (int) $a['id_anggota'] ?>" <?= $pilih === (int) $a['id_anggota'] ? 'selected' : '' ?>><?= e($a['nama_lengkap']) ?> (<?= e($a['NIK']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="id_produk">Produk pinjaman</label>
            <select class="form-select" id="id_produk" name="id_produk" required>
                <?php foreach ($produk as $p): ?>
                    <option value="<?= (int) $p['id_produk'] ?>" data-bunga="<?= (float) $p['bunga_persen'] ?>"
                            data-tenor="<?= (int) $p['tenor_maks'] ?>" data-plafon="<?= (float) $p['plafon_maks'] ?>"
                            <?= (int) old('id_produk', 0) === (int) $p['id_produk'] ? 'selected' : '' ?>>
                        <?= e($p['nama_produk']) ?> - <?= (float) $p['bunga_persen'] ?>%/thn, maks <?= (int) $p['tenor_maks'] ?> bln, plafon <?= rupiah($p['plafon_maks']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row">
            <div class="col-sm-5 mb-3"><label class="form-label label-form" for="nominal_pinjaman">Nominal (Rp)</label>
                <input class="form-control" type="number" id="nominal_pinjaman" name="nominal_pinjaman" min="1" step="0.01" required value="<?= old('nominal_pinjaman') ?>"></div>
            <div class="col-sm-3 mb-3"><label class="form-label label-form" for="tenor_bulan">Tenor (bulan)</label>
                <input class="form-control" type="number" id="tenor_bulan" name="tenor_bulan" min="1" max="120" required value="<?= old('tenor_bulan', '6') ?>"></div>
            <div class="col-sm-4 mb-3"><label class="form-label label-form" for="tgl_pinjaman">Tanggal</label>
                <input class="form-control" type="date" id="tgl_pinjaman" name="tgl_pinjaman" required value="<?= old('tgl_pinjaman', date('Y-m-d')) ?>"></div>
        </div>
        <p class="alert alert-light border" id="pratinjau" role="status"></p>
        <button class="btn btn-primary" type="submit">Ajukan pinjaman</button>
        <a class="btn btn-link" href="index.php">Batal</a>
    </form>
<?php endif; ?>
</section>
<?php old_bersihkan(); require __DIR__ . '/../../includes/footer.php'; ?>
