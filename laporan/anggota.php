<?php
/**
 * Laporan data anggota beserta total saldo simpanan. Tambah ?cetak=1 untuk tampilan cetak.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('laporan.lihat');

$judul = 'Laporan Anggota';
$menu  = 'lap_anggota';
$cetak = isset($_GET['cetak']);

$baris = db()->query('SELECT * FROM anggota ORDER BY nama_lengkap')->fetchAll();
$total = array_sum(array_column($baris, 'total_saldo'));

require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <?php if (!$cetak): ?>
    <div class="d-flex justify-content-end mb-3 tanpa-cetak">
        <a class="btn btn-outline-secondary" href="?cetak=1" target="_blank"><i class="bi bi-printer"></i> Cetak</a>
    </div>
    <?php endif; ?>
    <?php if (!$baris): ?>
        <p class="text-muted mb-0">Belum ada data anggota.</p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead><tr><th>No.</th><th>Nama</th><th>NIK</th><th>Telepon</th><th>Terdaftar</th><th class="angka">Total saldo</th></tr></thead>
        <tbody>
        <?php foreach ($baris as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($r['nama_lengkap']) ?></td><td><?= e($r['NIK']) ?></td>
                <td><?= e($r['nomor_tlp']) ?></td><td><?= tanggal($r['tgl_daftar']) ?></td>
                <td class="angka"><?= rupiah($r['total_saldo']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="5">Jumlah <?= count($baris) ?> anggota</th><th class="angka"><?= rupiah($total) ?></th></tr></tfoot>
    </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
