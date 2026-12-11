<?php
/**
 * Daftar pinjaman dengan filter nama dan status.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('pinjaman.lihat');

$judul = 'Transaksi Pinjaman';
$menu  = 'pinjaman';

$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$hal    = max(1, (int) ($_GET['hal'] ?? 1));

$w = [];
$p = [];
if ($q !== '')                                   { $w[] = 'a.nama_lengkap LIKE :q'; $p[':q'] = "%$q%"; }
if (in_array($status, ['Diajukan', 'Ditolak', 'Berjalan', 'Lunas'], true)) { $w[] = 'p.status = :st';       $p[':st'] = $status; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

$st = db()->prepare("SELECT COUNT(*) FROM pinjaman p JOIN anggota a ON a.id_anggota = p.id_anggota $where");
$st->execute($p);
$total = (int) $st->fetchColumn();

$st = db()->prepare("SELECT p.*, a.nama_lengkap FROM pinjaman p JOIN anggota a ON a.id_anggota = p.id_anggota $where
                     ORDER BY p.id_pinjaman DESC LIMIT " . PER_HALAMAN . ' OFFSET ' . (($hal - 1) * PER_HALAMAN));
$st->execute($p);
$baris = $st->fetchAll();
$params = http_build_query(array_filter(['q' => $q, 'status' => $status]));

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <form class="row g-2" method="get">
            <div class="col-auto"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Nama anggota" aria-label="Nama anggota"></div>
            <div class="col-auto"><select class="form-select" name="status" aria-label="Status">
                <option value="">Semua status</option>
                <?php foreach (['Diajukan', 'Ditolak', 'Berjalan', 'Lunas'] as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
            </select></div>
            <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Filter</button></div>
        </form>
        <?php if (bisa('pinjaman.ajukan')): ?><a class="btn btn-primary" href="tambah.php"><i class="bi bi-plus-lg"></i> Ajukan pinjaman</a><?php endif; ?>
    </div>

    <?php if (!$baris): ?>
        <p class="text-muted mb-0">Belum ada pinjaman yang cocok.</p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>No.</th><th>Anggota</th><th>Tanggal</th><th class="angka">Pinjaman</th><th>Bunga</th><th>Tenor</th>
            <th class="angka">Sisa tagihan</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr>
                <td><?= no_pinjaman($r['id_pinjaman']) ?></td>
                <td><?= e($r['nama_lengkap']) ?></td>
                <td><?= tanggal($r['tgl_pinjaman']) ?></td>
                <td class="angka"><?= rupiah($r['nominal_pinjaman']) ?></td>
                <td><?= rtrim(rtrim(number_format((float) $r['bunga_persen'], 2), '0'), '.') ?>%/thn</td>
                <td><?= (int) $r['tenor_bulan'] ?> bln</td>
                <td class="angka"><?= rupiah($r['sisa_tagihan']) ?></td>
                <td><?= badge_status($r['status']) ?></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="detail.php?id=<?= (int) $r['id_pinjaman'] ?>">Detail</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= $total ?> pinjaman</small>
        <?= paginasi($total, PER_HALAMAN, $hal, $params) ?>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
