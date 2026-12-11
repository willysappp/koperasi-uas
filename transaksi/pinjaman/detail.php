<?php
/**
 * Detail pinjaman: ringkasan, keputusan Manajer, jadwal angsuran, dan riwayat pembayaran.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('pinjaman.lihat');

$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare('SELECT p.*, a.nama_lengkap, a.NIK, u.nama_lengkap AS petugas, k.nama_lengkap AS penyetuju, pr.nama_produk
                     FROM pinjaman p JOIN anggota a ON a.id_anggota = p.id_anggota
                     JOIN `user` u ON u.id_user = p.id_user
                     LEFT JOIN `user` k ON k.id_user = p.id_penyetuju
                     LEFT JOIN produk_pinjaman pr ON pr.id_produk = p.id_produk WHERE p.id_pinjaman = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    flash_set('danger', 'Pinjaman tidak ditemukan.');
    redirect('transaksi/pinjaman/index.php');
}

$st = db()->prepare('SELECT g.*, u.nama_lengkap AS petugas FROM angsuran g JOIN `user` u ON u.id_user = g.id_user
                     WHERE g.id_pinjaman = ? ORDER BY g.angsuran_ke');
$st->execute([$id]);
$riwayat = $st->fetchAll();

$jadwal  = buat_jadwal_angsuran((float) $p['total_tagihan'], (int) $p['tenor_bulan'], $p['tgl_pinjaman']);
$dibayar = (float) $p['total_tagihan'] - (float) $p['sisa_tagihan'];
$persen  = $p['total_tagihan'] > 0 ? (int) round($dibayar / $p['total_tagihan'] * 100) : 0;

$judul = 'Detail Pinjaman ' . no_pinjaman($p['id_pinjaman']);
$menu  = 'pinjaman';
require __DIR__ . '/../../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-5"><section class="panel h-100">
        <h2>Ringkasan</h2>
        <dl class="row mb-3">
            <dt class="col-5 fw-normal text-muted">Anggota</dt><dd class="col-7"><?= e($p['nama_lengkap']) ?></dd>
            <dt class="col-5 fw-normal text-muted">Produk</dt><dd class="col-7"><?= e($p['nama_produk'] ?? '-') ?></dd>
            <dt class="col-5 fw-normal text-muted">Tanggal</dt><dd class="col-7"><?= tanggal($p['tgl_pinjaman']) ?></dd>
            <dt class="col-5 fw-normal text-muted">Pinjaman</dt><dd class="col-7"><?= rupiah($p['nominal_pinjaman']) ?></dd>
            <dt class="col-5 fw-normal text-muted">Bunga</dt><dd class="col-7"><?= (float) $p['bunga_persen'] ?>% per tahun, tetap</dd>
            <dt class="col-5 fw-normal text-muted">Tenor</dt><dd class="col-7"><?= (int) $p['tenor_bulan'] ?> bulan</dd>
            <dt class="col-5 fw-normal text-muted">Total tagihan</dt><dd class="col-7"><?= rupiah($p['total_tagihan']) ?></dd>
            <dt class="col-5 fw-normal text-muted">Sisa tagihan</dt><dd class="col-7 fw-semibold"><?= rupiah($p['sisa_tagihan']) ?></dd>
            <dt class="col-5 fw-normal text-muted">Status</dt><dd class="col-7"><?= badge_status($p['status']) ?></dd>
            <dt class="col-5 fw-normal text-muted">Diinput oleh</dt><dd class="col-7"><?= e($p['petugas']) ?></dd>
            <?php if ($p['penyetuju']): ?>
            <dt class="col-5 fw-normal text-muted">Keputusan</dt>
            <dd class="col-7"><?= e($p['penyetuju']) ?>, <?= tanggal(substr((string) $p['tgl_keputusan'], 0, 10)) ?><br><small class="text-muted"><?= e($p['catatan_keputusan']) ?></small></dd>
            <?php endif; ?>
        </dl>
        <?php if (in_array($p['status'], ['Berjalan', 'Lunas'], true)): ?>
        <div class="progress mb-1" role="progressbar" aria-label="Pembayaran" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar bg-success" style="width: <?= $persen ?>%"></div></div>
        <small class="text-muted"><?= $persen ?>% terbayar</small>
        <?php endif; ?>

        <?php if ($p['status'] === 'Diajukan' && bisa('pinjaman.setujui')): ?>
        <form method="post" action="keputusan.php" class="mt-3 border-top pt-3">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id_pinjaman'] ?>">
            <label class="form-label label-form" for="catatan">Catatan keputusan</label>
            <input class="form-control mb-2" id="catatan" name="catatan" maxlength="255" placeholder="Wajib diisi bila menolak">
            <button class="btn btn-success" name="keputusan" value="setuju" type="submit"><i class="bi bi-check-lg"></i> Setujui</button>
            <button class="btn btn-outline-danger" name="keputusan" value="tolak" type="submit"><i class="bi bi-x-lg"></i> Tolak</button>
        </form>
        <?php elseif ($p['status'] === 'Diajukan'): ?>
        <p class="alert alert-info mt-3 mb-0">Menunggu persetujuan Manajer.</p>
        <?php endif; ?>
        <?php if ($p['status'] === 'Berjalan' && bisa('angsuran.bayar')): ?>
        <div class="mt-3"><a class="btn btn-primary" href="../angsuran/bayar.php?id_pinjaman=<?= (int) $p['id_pinjaman'] ?>">Bayar angsuran</a></div>
        <?php endif; ?>
    </section></div>

    <div class="col-lg-7"><section class="panel h-100">
        <h2><?= in_array($p['status'], ['Diajukan', 'Ditolak'], true) ? 'Perkiraan jadwal angsuran' : 'Jadwal dan pembayaran angsuran' ?></h2>
        <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Ke</th><th>Jatuh tempo</th><th class="angka">Jadwal</th><th>Dibayar</th></tr></thead>
            <tbody>
            <?php $bayar_per_ke = array_column($riwayat, null, 'angsuran_ke');
            foreach ($jadwal as $j): $b = $bayar_per_ke[$j['ke']] ?? null; ?>
                <tr><td><?= $j['ke'] ?></td><td><?= tanggal($j['jatuh_tempo']) ?></td><td class="angka"><?= rupiah($j['jumlah']) ?></td>
                    <td><?= $b ? rupiah($b['jumlah_bayar']) . ' <small class="text-muted">(' . tanggal($b['tanggal_bayar']) . ')</small>' : '<span class="text-muted">Belum</span>' ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
