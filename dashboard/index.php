<?php
/**
 * Dashboard: ringkasan angka penting, grafik 6 bulan, dan transaksi terbaru.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('dashboard.lihat');

$judul = 'Dashboard';
$menu  = 'dashboard';
$pdo   = db();

$jml_anggota = (int) $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
$tot_saldo   = (float) $pdo->query('SELECT COALESCE(SUM(total_saldo),0) FROM anggota')->fetchColumn();
$pj          = $pdo->query("SELECT COUNT(*) AS jml, COALESCE(SUM(sisa_tagihan),0) AS sisa
                            FROM pinjaman WHERE status = 'Berjalan'")->fetch();
$angs_bulan  = (float) $pdo->query("SELECT COALESCE(SUM(jumlah_bayar),0) FROM angsuran
                            WHERE DATE_FORMAT(tanggal_bayar,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')")->fetchColumn();

// Data grafik: simpanan dan angsuran per bulan selama 6 bulan terakhir.
$bulan_label = [];
$peta = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("first day of -$i month"));
    $bulan_label[] = $ym;
    $peta[$ym] = ['simpanan' => 0, 'angsuran' => 0];
}
foreach ($pdo->query("SELECT DATE_FORMAT(tgl_simpanan,'%Y-%m') ym, SUM(nominal_simpanan) t FROM simpanan
                      WHERE tgl_simpanan >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH),'%Y-%m-01')
                      GROUP BY ym") as $r) {
    if (isset($peta[$r['ym']])) { $peta[$r['ym']]['simpanan'] = (float) $r['t']; }
}
foreach ($pdo->query("SELECT DATE_FORMAT(tanggal_bayar,'%Y-%m') ym, SUM(jumlah_bayar) t FROM angsuran
                      WHERE tanggal_bayar >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH),'%Y-%m-01')
                      GROUP BY ym") as $r) {
    if (isset($peta[$r['ym']])) { $peta[$r['ym']]['angsuran'] = (float) $r['t']; }
}
$grafik = [
    'label'    => array_map(fn($ym) => date('M Y', strtotime($ym . '-01')), $bulan_label),
    'simpanan' => array_column($peta, 'simpanan'),
    'angsuran' => array_column($peta, 'angsuran'),
];

// Transaksi terbaru dari tiga tabel.
$terbaru = $pdo->query("
    (SELECT 'Simpanan' AS jenis, a.nama_lengkap, s.nominal_simpanan AS nominal, s.tgl_simpanan AS tgl, s.id_simpanan AS id
       FROM simpanan s JOIN anggota a ON a.id_anggota = s.id_anggota)
    UNION ALL
    (SELECT 'Pinjaman', a.nama_lengkap, p.nominal_pinjaman, p.tgl_pinjaman, p.id_pinjaman
       FROM pinjaman p JOIN anggota a ON a.id_anggota = p.id_anggota)
    UNION ALL
    (SELECT 'Angsuran', a.nama_lengkap, g.jumlah_bayar, g.tanggal_bayar, g.id_angsuran
       FROM angsuran g JOIN pinjaman p ON p.id_pinjaman = g.id_pinjaman JOIN anggota a ON a.id_anggota = p.id_anggota)
    ORDER BY tgl DESC, id DESC LIMIT 8")->fetchAll();

$skrip_tambahan = '<script src="' . BASE_URL . '/assets/vendor/chart/chart.umd.min.js"></script>'
    . '<script>new Chart(document.getElementById("grafik"), {type:"bar", data:{labels:'
    . json_encode($grafik['label']) . ', datasets:[{label:"Simpanan", backgroundColor:"#17604f", data:'
    . json_encode($grafik['simpanan']) . '},{label:"Angsuran", backgroundColor:"#c9a45c", data:'
    . json_encode($grafik['angsuran']) . '}]}, options:{maintainAspectRatio:false, plugins:{legend:{position:"bottom"}},'
    . 'scales:{y:{ticks:{callback:function(v){return "Rp "+v.toLocaleString("id-ID");}}}}}});</script>';

$menunggu = bisa('pinjaman.setujui') ? (int) $pdo->query("SELECT COUNT(*) FROM pinjaman WHERE status = 'Diajukan'")->fetchColumn() : 0;

require __DIR__ . '/../includes/header.php';
?>
<?php if ($menunggu > 0): ?>
<div class="alert alert-warning d-flex justify-content-between align-items-center" role="alert">
    <span><strong><?= $menunggu ?> pinjaman</strong> menunggu persetujuan Anda.</span>
    <a class="btn btn-sm btn-warning" href="<?= BASE_URL ?>/transaksi/pinjaman/index.php?status=Diajukan">Tinjau</a>
</div>
<?php endif; ?>
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="ringkas utama">
        <div class="nilai"><?= $jml_anggota ?></div><div class="ket">Anggota terdaftar</div></div></div>
    <div class="col-6 col-xl-3"><div class="ringkas">
        <div class="nilai"><?= rupiah($tot_saldo) ?></div><div class="ket">Total saldo simpanan</div></div></div>
    <div class="col-6 col-xl-3"><div class="ringkas">
        <div class="nilai"><?= (int) $pj['jml'] ?> <small class="fs-6 text-muted">pinjaman</small></div>
        <div class="ket">Berjalan, sisa tagihan <?= rupiah($pj['sisa']) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="ringkas">
        <div class="nilai"><?= rupiah($angs_bulan) ?></div><div class="ket">Angsuran masuk bulan ini</div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-7"><section class="panel h-100">
        <h2>Simpanan dan angsuran, 6 bulan terakhir</h2>
        <div style="height:280px"><canvas id="grafik" aria-label="Grafik simpanan dan angsuran per bulan" role="img"></canvas></div>
    </section></div>
    <div class="col-lg-5"><section class="panel h-100">
        <h2>Transaksi terbaru</h2>
        <?php if (!$terbaru): ?>
            <p class="text-muted mb-0">Belum ada transaksi. Mulai dari menu Simpanan atau Pinjaman.</p>
        <?php else: ?>
        <table class="table table-sm align-middle mb-0">
            <tbody>
            <?php foreach ($terbaru as $t): ?>
                <tr>
                    <td><span class="fw-medium"><?= e($t['nama_lengkap']) ?></span><br>
                        <small class="text-muted"><?= e($t['jenis']) ?>, <?= tanggal($t['tgl']) ?></small></td>
                    <td class="angka"><?= rupiah($t['nominal']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </section></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
