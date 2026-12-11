<?php
/**
 * Form bayar angsuran. Hanya pinjaman berstatus Berjalan yang bisa dipilih.
 * Jumlah terisi otomatis sebesar angsuran per bulan (atau sisa tagihan bila lebih kecil).
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('angsuran.bayar');

$judul = 'Bayar Angsuran';
$menu  = 'angsuran';
$pinjaman = db()->query("SELECT p.id_pinjaman, p.sisa_tagihan, p.total_tagihan, p.tenor_bulan, a.nama_lengkap,
        (SELECT COALESCE(MAX(angsuran_ke),0) + 1 FROM angsuran g WHERE g.id_pinjaman = p.id_pinjaman) AS ke
    FROM pinjaman p JOIN anggota a ON a.id_anggota = p.id_anggota
    WHERE p.status = 'Berjalan' ORDER BY a.nama_lengkap, p.id_pinjaman")->fetchAll();
$pilih = (int) ($_GET['id_pinjaman'] ?? old('id_pinjaman', 0));

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel" style="max-width:560px">
<?php if (!$pinjaman): ?>
    <p class="mb-0">Tidak ada pinjaman berjalan, jadi belum ada angsuran yang perlu dibayar.</p>
<?php else: ?>
    <form method="post" action="proses.php" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label label-form" for="id_pinjaman">Pinjaman</label>
            <select class="form-select" id="id_pinjaman" name="id_pinjaman" required data-pilih-pinjaman>
                <option value="">Pilih pinjaman</option>
                <?php foreach ($pinjaman as $p): ?>
                    <option value="<?= (int) $p['id_pinjaman'] ?>"
                            data-sisa="<?= e((string) $p['sisa_tagihan']) ?>"
                            data-angsuran="<?= e((string) hitung_angsuran_bulanan((float) $p['total_tagihan'], (int) $p['tenor_bulan'])) ?>"
                            data-ke="<?= (int) $p['ke'] ?>"
                            <?= $pilih === (int) $p['id_pinjaman'] ? 'selected' : '' ?>>
                        <?= no_pinjaman($p['id_pinjaman']) ?> - <?= e($p['nama_lengkap']) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-text" id="info-pinjaman" role="status"></div>
        </div>
        <div class="row">
            <div class="col-sm-6 mb-3">
                <label class="form-label label-form" for="jumlah_bayar">Jumlah bayar (Rp)</label>
                <input class="form-control" type="number" id="jumlah_bayar" name="jumlah_bayar" min="1" step="0.01" required
                       value="<?= old('jumlah_bayar') ?>">
            </div>
            <div class="col-sm-6 mb-3">
                <label class="form-label label-form" for="tanggal_bayar">Tanggal bayar</label>
                <input class="form-control" type="date" id="tanggal_bayar" name="tanggal_bayar" required
                       value="<?= old('tanggal_bayar', date('Y-m-d')) ?>">
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Simpan pembayaran</button>
        <a class="btn btn-link" href="index.php">Batal</a>
    </form>
<?php endif; ?>
</section>
<?php old_bersihkan(); require __DIR__ . '/../../includes/footer.php'; ?>
