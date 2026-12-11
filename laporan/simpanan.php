<?php
/**
 * Laporan simpanan per periode, dengan rekap dan peringkat anggota.
 * Peringkat memakai urutkan_data() (insertion sort) pada hasil rekap.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('laporan.lihat');

$judul = 'Laporan Simpanan';
$menu  = 'lap_simpanan';
$cetak = isset($_GET['cetak']);

$dari   = tanggal_valid($_GET['dari'] ?? '') ? $_GET['dari'] : date('Y-m-01');
$sampai = tanggal_valid($_GET['sampai'] ?? '') ? $_GET['sampai'] : date('Y-m-d');
$jenis  = in_array($_GET['jenis'] ?? '', ['Pokok', 'Wajib', 'Sukarela'], true) ? $_GET['jenis'] : '';

$sql = 'SELECT s.*, a.nama_lengkap FROM simpanan s JOIN anggota a ON a.id_anggota = s.id_anggota
        WHERE s.tgl_simpanan BETWEEN ? AND ?';
$par = [$dari, $sampai];
if ($jenis !== '') { $sql .= ' AND s.jenis_simpanan = ?'; $par[] = $jenis; }
$st = db()->prepare($sql . ' ORDER BY s.tgl_simpanan, s.id_simpanan');
$st->execute($par);
$baris = $st->fetchAll();

// Rekap per anggota, lalu diurutkan dari simpanan terbesar.
$rekap = [];
foreach ($baris as $r) {
    $rekap[$r['id_anggota']] = $rekap[$r['id_anggota']] ?? ['nama' => $r['nama_lengkap'], 'jumlah' => 0.0, 'kali' => 0];
    $rekap[$r['id_anggota']]['jumlah'] += (float) $r['nominal_simpanan'];
    $rekap[$r['id_anggota']]['kali']++;
}
$peringkat = urutkan_data($rekap, 'jumlah', true);
$total = array_sum(array_column($baris, 'nominal_simpanan'));
$qs = http_build_query(['dari' => $dari, 'sampai' => $sampai, 'jenis' => $jenis]);

require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <?php if (!$cetak): ?>
    <form class="row g-2 mb-3 tanpa-cetak" method="get">
        <div class="col-auto"><input class="form-control" type="date" name="dari" value="<?= e($dari) ?>" aria-label="Dari tanggal"></div>
        <div class="col-auto"><input class="form-control" type="date" name="sampai" value="<?= e($sampai) ?>" aria-label="Sampai tanggal"></div>
        <div class="col-auto"><select class="form-select" name="jenis" aria-label="Jenis">
            <option value="">Semua jenis</option>
            <?php foreach (['Pokok', 'Wajib', 'Sukarela'] as $j): ?><option <?= $jenis === $j ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="?<?= e($qs) ?>&cetak=1" target="_blank"><i class="bi bi-printer"></i> Cetak</a></div>
    </form>
    <?php endif; ?>
    <p>Periode <strong><?= tanggal($dari) ?></strong> sampai <strong><?= tanggal($sampai) ?></strong><?= $jenis ? ', jenis ' . e($jenis) : '' ?>.</p>

    <?php if (!$baris): ?>
        <p class="text-muted mb-0">Tidak ada simpanan pada periode ini.</p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead><tr><th>Tanggal</th><th>Anggota</th><th>Jenis</th><th>Keterangan</th><th class="angka">Nominal</th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr><td><?= tanggal($r['tgl_simpanan']) ?></td><td><?= e($r['nama_lengkap']) ?></td><td><?= e($r['jenis_simpanan']) ?></td>
                <td><?= e($r['keterangan']) ?></td><td class="angka"><?= rupiah($r['nominal_simpanan']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4">Total <?= count($baris) ?> transaksi</th><th class="angka"><?= rupiah($total) ?></th></tr></tfoot>
    </table>
    </div>
    <h2 class="mt-4">Peringkat anggota pada periode ini</h2>
    <table class="table table-sm align-middle" style="max-width:520px">
        <thead><tr><th>#</th><th>Anggota</th><th>Setoran</th><th class="angka">Jumlah</th></tr></thead>
        <tbody>
        <?php foreach ($peringkat as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($r['nama']) ?></td><td><?= $r['kali'] ?>x</td><td class="angka"><?= rupiah($r['jumlah']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
