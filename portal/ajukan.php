<?php
/**
 * Anggota mengajukan pinjaman untuk dirinya sendiri. Statusnya Diajukan sampai Manajer memutuskan.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('portal.ajukan');

$judul = 'Ajukan Pinjaman';
$menu  = 'portal_ajukan';
$a = anggota_saya();
$produk = db()->query('SELECT * FROM produk_pinjaman WHERE aktif = 1 ORDER BY id_produk')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<section class="panel" style="max-width:600px">
<?php if (!$a): ?><p class="mb-0">Akun Anda belum dikaitkan dengan data anggota.</p>
<?php elseif (!$produk): ?><p class="mb-0">Belum ada produk pinjaman yang tersedia.</p>
<?php else: ?>
    <form method="post" action="proses.php" novalidate data-pratinjau-pinjaman>
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label label-form" for="id_produk">Produk pinjaman</label>
            <select class="form-select" id="id_produk" name="id_produk" required>
            <?php foreach ($produk as $p): ?>
                <option value="<?= (int) $p['id_produk'] ?>" data-bunga="<?= (float) $p['bunga_persen'] ?>" data-tenor="<?= (int) $p['tenor_maks'] ?>"
                        data-plafon="<?= (float) $p['plafon_maks'] ?>" <?= (int) old('id_produk', 0) === (int) $p['id_produk'] ? 'selected' : '' ?>>
                    <?= e($p['nama_produk']) ?> - <?= (float) $p['bunga_persen'] ?>%/thn, maks <?= (int) $p['tenor_maks'] ?> bln, plafon <?= rupiah($p['plafon_maks']) ?></option>
            <?php endforeach; ?></select></div>
        <div class="row">
            <div class="col-sm-7 mb-3"><label class="form-label label-form" for="nominal_pinjaman">Nominal (Rp)</label>
                <input class="form-control" type="number" id="nominal_pinjaman" name="nominal_pinjaman" min="1" step="0.01" required value="<?= old('nominal_pinjaman') ?>"></div>
            <div class="col-sm-5 mb-3"><label class="form-label label-form" for="tenor_bulan">Tenor (bulan)</label>
                <input class="form-control" type="number" id="tenor_bulan" name="tenor_bulan" min="1" max="120" required value="<?= old('tenor_bulan', '6') ?>"></div>
        </div>
        <p class="alert alert-light border" id="pratinjau" role="status"></p>
        <button class="btn btn-primary" type="submit">Kirim pengajuan</button>
        <a class="btn btn-link" href="pinjaman.php">Batal</a>
    </form>
<?php endif; ?>
</section>
<?php old_bersihkan(); require __DIR__ . '/../includes/footer.php'; ?>
