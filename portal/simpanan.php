<?php
/**
 * Riwayat simpanan milik anggota yang login (hanya data sendiri).
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('portal.lihat');

$judul = 'Simpanan Saya';
$menu  = 'portal_simpanan';
$a = anggota_saya();
$hal = max(1, (int) ($_GET['hal'] ?? 1));
$total = 0; $baris = [];
if ($a) {
    $st = db()->prepare('SELECT COUNT(*) FROM simpanan WHERE id_anggota = ?');
    $st->execute([$a['id_anggota']]);
    $total = (int) $st->fetchColumn();
    $st = db()->prepare('SELECT * FROM simpanan WHERE id_anggota = ? ORDER BY tgl_simpanan DESC, id_simpanan DESC LIMIT ' . PER_HALAMAN . ' OFFSET ' . (($hal - 1) * PER_HALAMAN));
    $st->execute([$a['id_anggota']]);
    $baris = $st->fetchAll();
}
require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
<?php if (!$a): ?><p class="mb-0">Akun Anda belum dikaitkan dengan data anggota.</p>
<?php elseif (!$baris): ?><p class="text-muted mb-0">Belum ada simpanan.</p>
<?php else: ?>
    <p>Total saldo <strong><?= rupiah($a['total_saldo']) ?></strong></p>
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Tanggal</th><th>Jenis</th><th class="angka">Nominal</th><th>Keterangan</th></tr></thead><tbody>
        <?php foreach ($baris as $r): ?>
            <tr><td><?= tanggal($r['tgl_simpanan']) ?></td><td><?= e($r['jenis_simpanan']) ?></td><td class="angka"><?= rupiah($r['nominal_simpanan']) ?></td><td><?= e($r['keterangan']) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?= paginasi($total, PER_HALAMAN, $hal) ?>
<?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
