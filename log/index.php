<?php
/**
 * Log aktivitas: siapa melakukan apa dan kapan (login, transaksi, perubahan RBAC, dan lainnya).
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('log.lihat');

$judul = 'Log Aktivitas';
$menu  = 'log';
$q   = trim($_GET['q'] ?? '');
$hal = max(1, (int) ($_GET['hal'] ?? 1));

$where = '';
$par = [];
if ($q !== '') {
    $where = 'WHERE l.aksi LIKE :a OR l.detail LIKE :d OR u.nama_lengkap LIKE :n';
    $par = [':a' => "%$q%", ':d' => "%$q%", ':n' => "%$q%"];
}
$st = db()->prepare("SELECT COUNT(*) FROM log_aktivitas l LEFT JOIN `user` u ON u.id_user = l.id_user $where");
$st->execute($par);
$total = (int) $st->fetchColumn();
$st = db()->prepare("SELECT l.*, u.nama_lengkap FROM log_aktivitas l LEFT JOIN `user` u ON u.id_user = l.id_user $where
                     ORDER BY l.id_log DESC LIMIT 25 OFFSET " . (($hal - 1) * 25));
$st->execute($par);
$baris = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <form class="d-flex gap-2 mb-3" method="get" style="max-width:420px">
        <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari aksi, detail, atau nama" aria-label="Cari log">
        <button class="btn btn-outline-secondary" type="submit">Cari</button>
    </form>
    <?php if (!$baris): ?><p class="text-muted mb-0">Belum ada aktivitas yang cocok.</p><?php else: ?>
    <div class="table-responsive"><table class="table table-sm align-middle">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead><tbody>
        <?php foreach ($baris as $r): ?>
            <tr><td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($r['waktu']))) ?></td><td><?= e($r['nama_lengkap'] ?? '-') ?></td>
                <td><code><?= e($r['aksi']) ?></code></td><td><?= e($r['detail']) ?></td><td><?= e($r['ip']) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <div class="d-flex justify-content-between align-items-center"><small class="text-muted"><?= $total ?> catatan</small>
        <?= paginasi($total, 25, $hal, $q !== '' ? 'q=' . urlencode($q) : '') ?></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
