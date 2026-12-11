<?php
/**
 * Laporan pinjaman per periode dan status.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('laporan.lihat');

$judul = 'Laporan Pinjaman';
$menu  = 'lap_pinjaman';
$cetak = isset($_GET['cetak']);

$dari   = tanggal_valid($_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-01-01');
$sampai = tanggal_valid($_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');
$status = in_array($_GET['status'] ?? '', ['Diajukan', 'Ditolak', 'Berjalan', 'Lunas'], true) ? $_GET['status'] : '';

$sql = 'SELECT p.*, a.nama_lengkap FROM pinjaman p JOIN anggota a ON a.id_anggota = p.id_anggota
        WHERE p.tgl_pinjaman BETWEEN ? AND ?';
$par = [$dari, $sampai];
if ($status !== '') { $sql .= ' AND p.status = ?'; $par[] = $status; }
$st = db()->prepare($sql . ' ORDER BY p.tgl_pinjaman, p.id_pinjaman');
$st->execute($par);
$baris = $st->fetchAll();

$t_pinjam = array_sum(array_column($baris, 'nominal_pinjaman'));
$t_tagih  = array_sum(array_column($baris, 'total_tagihan'));
$t_sisa   = array_sum(array_column($baris, 'sisa_tagihan'));
$qs = http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $status]);

require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <?php if (!$cetak): ?>
    <form class="row g-2 mb-3 tanpa-cetak" method="get">
        <div class="col-auto"><input class="form-control" type="date" name="dari" value="<?= e($dari) ?>" aria-label="Dari tanggal"></div>
        <div class="col-auto"><input class="form-control" type="date" name="sampai" value="<?= e($sampai) ?>" aria-label="Sampai tanggal"></div>
        <div class="col-auto"><select class="form-select" name="status" aria-label="Status">
            <option value="">Semua status</option>
            <?php foreach (['Diajukan', 'Ditolak', 'Berjalan', 'Lunas'] as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="?<?= e($qs) ?>&cetak=1" target="_blank"><i class="bi bi-printer"></i> Cetak</a></div>
    </form>
    <?php endif; ?>
    <p>Periode <strong><?= tanggal($dari) ?></strong> sampai <strong><?= tanggal($sampai) ?></strong><?= $status ? ', status ' . e($status) : '' ?>.</p>

    <?php if (!$baris): ?>
        <p class="text-muted mb-0">Tidak ada pinjaman pada periode ini.</p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead><tr><th>No.</th><th>Tanggal</th><th>Anggota</th><th class="angka">Pinjaman</th><th>Bunga</th><th>Tenor</th>
            <th class="angka">Total tagihan</th><th class="angka">Sisa</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr><td><?= no_pinjaman($r['id_pinjaman']) ?></td><td><?= tanggal($r['tgl_pinjaman']) ?></td>
                <td><?= e($r['nama_lengkap']) ?></td><td class="angka"><?= rupiah($r['nominal_pinjaman']) ?></td>
                <td><?= (float) $r['bunga_persen'] ?>%</td><td><?= (int) $r['tenor_bulan'] ?> bln</td>
                <td class="angka"><?= rupiah($r['total_tagihan']) ?></td><td class="angka"><?= rupiah($r['sisa_tagihan']) ?></td>
                <td><?= e($r['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="3">Total <?= count($baris) ?> pinjaman</th><th class="angka"><?= rupiah($t_pinjam) ?></th><th colspan="2"></th>
            <th class="angka"><?= rupiah($t_tagih) ?></th><th class="angka"><?= rupiah($t_sisa) ?></th><th></th></tr></tfoot>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
