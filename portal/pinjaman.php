<?php
/**
 * Daftar pinjaman milik anggota yang login; dengan ?id= menampilkan detail dan jadwal.
 * Semua query dibatasi id_anggota milik sendiri, sehingga anggota tidak bisa melihat data orang lain.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('portal.lihat');

$a = anggota_saya();
$id = (int) ($_GET['id'] ?? 0);
$menu = 'portal_pinjaman';

if ($a && $id > 0) {
    $st = db()->prepare('SELECT p.*, pr.nama_produk FROM pinjaman p LEFT JOIN produk_pinjaman pr ON pr.id_produk = p.id_produk
                         WHERE p.id_pinjaman = ? AND p.id_anggota = ?');
    $st->execute([$id, $a['id_anggota']]);
    $p = $st->fetch();
    if (!$p) {
        flash_set('danger', 'Pinjaman tidak ditemukan.');
        redirect('portal/pinjaman.php');
    }
    $st = db()->prepare('SELECT * FROM angsuran WHERE id_pinjaman = ? ORDER BY angsuran_ke');
    $st->execute([$id]);
    $bayar = array_column($st->fetchAll(), null, 'angsuran_ke');
    $jadwal = buat_jadwal_angsuran((float) $p['total_tagihan'], (int) $p['tenor_bulan'], $p['tgl_pinjaman']);
    $judul = 'Pinjaman ' . no_pinjaman($p['id_pinjaman']);
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="row g-3">
        <div class="col-lg-5"><section class="panel h-100"><h2>Ringkasan</h2>
            <dl class="row mb-0">
                <dt class="col-5 fw-normal text-muted">Produk</dt><dd class="col-7"><?= e($p['nama_produk'] ?? '-') ?></dd>
                <dt class="col-5 fw-normal text-muted">Tanggal</dt><dd class="col-7"><?= tanggal($p['tgl_pinjaman']) ?></dd>
                <dt class="col-5 fw-normal text-muted">Pinjaman</dt><dd class="col-7"><?= rupiah($p['nominal_pinjaman']) ?></dd>
                <dt class="col-5 fw-normal text-muted">Bunga</dt><dd class="col-7"><?= (float) $p['bunga_persen'] ?>% / tahun</dd>
                <dt class="col-5 fw-normal text-muted">Tenor</dt><dd class="col-7"><?= (int) $p['tenor_bulan'] ?> bulan</dd>
                <dt class="col-5 fw-normal text-muted">Total tagihan</dt><dd class="col-7"><?= rupiah($p['total_tagihan']) ?></dd>
                <dt class="col-5 fw-normal text-muted">Sisa tagihan</dt><dd class="col-7 fw-semibold"><?= rupiah($p['sisa_tagihan']) ?></dd>
                <dt class="col-5 fw-normal text-muted">Status</dt><dd class="col-7"><?= badge_status($p['status']) ?></dd>
                <?php if ($p['catatan_keputusan']): ?><dt class="col-5 fw-normal text-muted">Catatan</dt><dd class="col-7"><?= e($p['catatan_keputusan']) ?></dd><?php endif; ?>
            </dl>
            <a class="btn btn-link px-0 mt-2" href="pinjaman.php">Kembali ke daftar</a>
        </section></div>
        <div class="col-lg-7"><section class="panel h-100"><h2>Jadwal angsuran</h2>
            <table class="table table-sm align-middle mb-0"><thead><tr><th>Ke</th><th>Jatuh tempo</th><th class="angka">Jadwal</th><th>Dibayar</th></tr></thead><tbody>
            <?php foreach ($jadwal as $j): $b = $bayar[$j['ke']] ?? null; ?>
                <tr><td><?= $j['ke'] ?></td><td><?= tanggal($j['jatuh_tempo']) ?></td><td class="angka"><?= rupiah($j['jumlah']) ?></td>
                    <td><?= $b ? rupiah($b['jumlah_bayar']) . ' <small class="text-muted">(' . tanggal($b['tanggal_bayar']) . ')</small>' : '<span class="text-muted">Belum</span>' ?></td></tr>
            <?php endforeach; ?></tbody></table>
        </section></div>
    </div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$judul = 'Pinjaman Saya';
$baris = [];
if ($a) {
    $st = db()->prepare('SELECT * FROM pinjaman WHERE id_anggota = ? ORDER BY id_pinjaman DESC');
    $st->execute([$a['id_anggota']]);
    $baris = $st->fetchAll();
}
require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <?php if (bisa('portal.ajukan')): ?><div class="d-flex justify-content-end mb-3"><a class="btn btn-primary" href="ajukan.php"><i class="bi bi-send"></i> Ajukan pinjaman</a></div><?php endif; ?>
    <?php if (!$a): ?><p class="mb-0">Akun Anda belum dikaitkan dengan data anggota.</p>
    <?php elseif (!$baris): ?><p class="text-muted mb-0">Belum ada pinjaman.</p>
    <?php else: ?>
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>No.</th><th>Tanggal</th><th class="angka">Pinjaman</th><th>Tenor</th><th class="angka">Sisa tagihan</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($baris as $r): ?>
            <tr><td><?= no_pinjaman($r['id_pinjaman']) ?></td><td><?= tanggal($r['tgl_pinjaman']) ?></td><td class="angka"><?= rupiah($r['nominal_pinjaman']) ?></td>
                <td><?= (int) $r['tenor_bulan'] ?> bln</td><td class="angka"><?= rupiah($r['sisa_tagihan']) ?></td><td><?= badge_status($r['status']) ?></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="?id=<?= (int) $r['id_pinjaman'] ?>">Detail</a></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
