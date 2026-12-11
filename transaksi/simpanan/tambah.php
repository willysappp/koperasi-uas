<?php
/**
 * Form catat simpanan (Pokok, Wajib, atau Sukarela).
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('simpanan.tambah');

$judul = 'Catat Simpanan';
$menu  = 'simpanan';
$anggota = db()->query('SELECT id_anggota, nama_lengkap, NIK FROM anggota ORDER BY nama_lengkap')->fetchAll();
$pilih   = (int) ($_GET['id_anggota'] ?? old('id_anggota', 0));

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel" style="max-width:560px">
<?php if (!$anggota): ?>
    <p class="mb-2">Belum ada anggota. Daftarkan anggota dulu sebelum mencatat simpanan.</p>
    <a class="btn btn-primary" href="../../master/anggota/form.php">Tambah anggota</a>
<?php else: ?>
    <form method="post" action="proses.php" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label label-form" for="id_anggota">Anggota</label>
            <select class="form-select" id="id_anggota" name="id_anggota" required>
                <option value="">Pilih anggota</option>
                <?php foreach ($anggota as $a): ?>
                    <option value="<?= (int) $a['id_anggota'] ?>" <?= $pilih === (int) $a['id_anggota'] ? 'selected' : '' ?>>
                        <?= e($a['nama_lengkap']) ?> (<?= e($a['NIK']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row">
            <div class="col-sm-6 mb-3">
                <label class="form-label label-form" for="jenis_simpanan">Jenis simpanan</label>
                <select class="form-select" id="jenis_simpanan" name="jenis_simpanan">
                    <?php foreach (['Pokok', 'Wajib', 'Sukarela'] as $j): ?>
                        <option <?= old('jenis_simpanan', 'Wajib') === $j ? 'selected' : '' ?>><?= $j ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 mb-3">
                <label class="form-label label-form" for="tgl_simpanan">Tanggal</label>
                <input class="form-control" type="date" id="tgl_simpanan" name="tgl_simpanan" required
                       value="<?= old('tgl_simpanan', date('Y-m-d')) ?>">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="nominal_simpanan">Nominal (Rp)</label>
            <input class="form-control" type="number" id="nominal_simpanan" name="nominal_simpanan" min="1" step="0.01" required
                   value="<?= old('nominal_simpanan') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label label-form" for="keterangan">Keterangan</label>
            <input class="form-control" id="keterangan" name="keterangan" maxlength="255" value="<?= old('keterangan') ?>">
        </div>
        <button class="btn btn-primary" type="submit">Simpan transaksi</button>
        <a class="btn btn-link" href="index.php">Batal</a>
    </form>
<?php endif; ?>
</section>
<?php old_bersihkan(); require __DIR__ . '/../../includes/footer.php'; ?>
