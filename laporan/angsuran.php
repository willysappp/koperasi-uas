<?php
/**
 * Laporan pembayaran angsuran per periode.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('laporan.lihat');

$judul = 'Laporan Angsuran';
$menu  = 'lap_angsuran';
$cetak = isset($_GET['cetak']);

$dari   = tanggal_valid($_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01');
$sampai = tanggal_valid($_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');

$st = db()->prepare('SELECT g.*, a.nama_lengkap, p.status FROM angsuran g
        JOIN pinjaman p ON p.id_pinjaman = g.id_pinjaman JOIN anggota a ON a.id_anggota = p.id_anggota
        WHERE g.tanggal_bayar BETWEEN ? AND ? ORDER BY g.tanggal_bayar, g.id_angsuran');
$st->execute([$dari, $sampai]);
$baris = $st->fetchAll();
$total = array_sum(array_column($baris, 'jumlah_bayar'));
$qs = http_build_query(['dari' => $dari, 'sampai' => $sampai]);

require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <?php if (!$cetak): ?>
    <form class="row g-2 mb-3 tanpa-cetak" method="get">
        <div class="col-auto"><input class="form-control" type="date" name="dari" value="<?= e($dari) ?>" aria-label="Dari tanggal"></div>
        <div class="col-auto"><input class="form-control" type="date" name="sampai" value="<?= e($sampai) ?>" aria-label="Sampai tanggal"></div>
        <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="?<?= e($qs) ?>&cetak=1" target="_blank"><i class="bi bi-printer"></i> Cetak</a></div>
    </form>
    <?php endif; ?>
    <p>Periode <strong><?= tanggal($dari) ?></strong> sampai <strong><?= tanggal($sampai) ?></strong>.</p>

    <?php if (!$baris): ?>
        <p class="text-muted mb-0">Tidak ada pembayaran angsuran pada periode ini.</p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead><tr><th>Tanggal</th><th>Anggota</th><th>Pinjaman</th><th>Angsuran ke</th><th class="angka">Jumlah</th><th>Status pinjaman</th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr><td><?= tanggal($r['tanggal_bayar']) ?></td><td><?= e($r['nama_lengkap']) ?></td>
                <td><?= no_pinjaman($r['id_pinjaman']) ?></td><td><?= (int) $r['angsuran_ke'] ?></td>
                <td class="angka"><?= rupiah($r['jumlah_bayar']) ?></td><td><?= e($r['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4">Total <?= count($baris) ?> pembayaran</th><th class="angka"><?= rupiah($total) ?></th><th></th></tr></tfoot>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
