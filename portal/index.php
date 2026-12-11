<?php
/**
 * Beranda portal anggota: saldo, pinjaman, dan riwayat terbaru milik anggota yang login.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('portal.lihat');

$judul = 'Beranda Anggota';
$menu  = 'portal';
$a = anggota_saya();

if ($a) {
    $st = db()->prepare("SELECT COUNT(*) AS jml, COALESCE(SUM(sisa_tagihan),0) AS sisa FROM pinjaman WHERE id_anggota = ? AND status = 'Berjalan'");
    $st->execute([$a['id_anggota']]);
    $pj = $st->fetch();
    $st = db()->prepare('SELECT * FROM simpanan WHERE id_anggota = ? ORDER BY tgl_simpanan DESC, id_simpanan DESC LIMIT 5');
    $st->execute([$a['id_anggota']]);
    $simpanan = $st->fetchAll();
    $st = db()->prepare('SELECT * FROM pinjaman WHERE id_anggota = ? ORDER BY id_pinjaman DESC LIMIT 5');
    $st->execute([$a['id_anggota']]);
    $pinjaman = $st->fetchAll();
}

require __DIR__ . '/../includes/header.php';
?>
<?php if (!$a): ?>
<section class="panel"><p class="mb-0">Akun Anda belum dikaitkan dengan data anggota. Hubungi petugas koperasi.</p></section>
<?php else: ?>
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="ringkas utama"><div class="nilai"><?= rupiah($a['total_saldo']) ?></div><div class="ket">Total saldo simpanan</div></div></div>
    <div class="col-md-4"><div class="ringkas"><div class="nilai"><?= (int) $pj['jml'] ?> <small class="fs-6 text-muted">pinjaman berjalan</small></div><div class="ket">Sisa tagihan <?= rupiah($pj['sisa']) ?></div></div></div>
    <div class="col-md-4"><div class="ringkas"><div class="nilai fs-5"><?= e($a['nama_lengkap']) ?></div><div class="ket">Anggota sejak <?= tanggal($a['tgl_daftar']) ?></div></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-6"><section class="panel h-100">
        <h2>Simpanan terakhir</h2>
        <?php if (!$simpanan): ?><p class="text-muted mb-0">Belum ada simpanan.</p><?php else: ?>
        <table class="table table-sm align-middle mb-2"><tbody>
        <?php foreach ($simpanan as $s): ?>
            <tr><td><?= tanggal($s['tgl_simpanan']) ?><br><small class="text-muted"><?= e($s['jenis_simpanan']) ?></small></td><td class="angka"><?= rupiah($s['nominal_simpanan']) ?></td></tr>
        <?php endforeach; ?></tbody></table>
        <a href="simpanan.php">Lihat semua simpanan</a><?php endif; ?>
    </section></div>
    <div class="col-lg-6"><section class="panel h-100">
        <h2>Pinjaman saya</h2>
        <?php if (!$pinjaman): ?><p class="text-muted mb-2">Belum ada pinjaman.</p><?php else: ?>
        <table class="table table-sm align-middle mb-2"><tbody>
        <?php foreach ($pinjaman as $p): ?>
            <tr><td><a href="pinjaman.php?id=<?= (int) $p['id_pinjaman'] ?>"><?= no_pinjaman($p['id_pinjaman']) ?></a><br><small class="text-muted"><?= tanggal($p['tgl_pinjaman']) ?></small></td>
                <td class="angka"><?= rupiah($p['nominal_pinjaman']) ?></td><td><?= badge_status($p['status']) ?></td></tr>
        <?php endforeach; ?></tbody></table><?php endif; ?>
        <?php if (bisa('portal.ajukan')): ?><a class="btn btn-primary btn-sm" href="ajukan.php">Ajukan pinjaman</a><?php endif; ?>
    </section></div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
