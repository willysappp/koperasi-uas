<?php
/**
 * Daftar pembayaran angsuran dengan filter nama dan rentang tanggal.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('angsuran.lihat');

$judul = 'Transaksi Angsuran';
$menu  = 'angsuran';

$q      = trim($_GET['q'] ?? '');
$dari   = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
$hal    = max(1, (int) ($_GET['hal'] ?? 1));

$w = [];
$p = [];
if ($q !== '')              { $w[] = 'a.nama_lengkap LIKE :q'; $p[':q'] = "%$q%"; }
if (tanggal_valid($dari))   { $w[] = 'g.tanggal_bayar >= :d';  $p[':d'] = $dari; }
if (tanggal_valid($sampai)) { $w[] = 'g.tanggal_bayar <= :s';  $p[':s'] = $sampai; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

$dasar = "FROM angsuran g JOIN pinjaman p ON p.id_pinjaman = g.id_pinjaman JOIN anggota a ON a.id_anggota = p.id_anggota
          JOIN `user` u ON u.id_user = g.id_user $where";
$st = db()->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(g.jumlah_bayar),0) AS jumlah $dasar");
$st->execute($p);
$ring = $st->fetch();

$st = db()->prepare("SELECT g.*, a.nama_lengkap, p.status, u.nama_lengkap AS petugas $dasar
                     ORDER BY g.tanggal_bayar DESC, g.id_angsuran DESC LIMIT " . PER_HALAMAN . ' OFFSET ' . (($hal - 1) * PER_HALAMAN));
$st->execute($p);
$baris = $st->fetchAll();
$params = http_build_query(array_filter(['q' => $q, 'dari' => $dari, 'sampai' => $sampai]));

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <form class="row g-2" method="get">
            <div class="col-auto"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Nama anggota" aria-label="Nama anggota"></div>
            <div class="col-auto"><input class="form-control" type="date" name="dari" value="<?= e($dari) ?>" aria-label="Dari tanggal"></div>
            <div class="col-auto"><input class="form-control" type="date" name="sampai" value="<?= e($sampai) ?>" aria-label="Sampai tanggal"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Filter</button></div>
        </form>
        <?php if (bisa('angsuran.bayar')): ?><a class="btn btn-primary" href="bayar.php"><i class="bi bi-plus-lg"></i> Bayar angsuran</a><?php endif; ?>
    </div>

    <?php if (!$baris): ?>
        <p class="text-muted mb-0">Belum ada pembayaran angsuran yang cocok.</p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>Tanggal</th><th>Anggota</th><th>Pinjaman</th><th>Angsuran ke</th><th class="angka">Jumlah</th><th>Status pinjaman</th><th>Petugas</th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr>
                <td><?= tanggal($r['tanggal_bayar']) ?></td>
                <td><?= e($r['nama_lengkap']) ?></td>
                <td><a href="../pinjaman/detail.php?id=<?= (int) $r['id_pinjaman'] ?>"><?= no_pinjaman($r['id_pinjaman']) ?></a></td>
                <td><?= (int) $r['angsuran_ke'] ?></td>
                <td class="angka"><?= rupiah($r['jumlah_bayar']) ?></td>
                <td><span class="badge <?= $r['status'] === 'Lunas' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= e($r['status']) ?></span></td>
                <td><?= e($r['petugas']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= (int) $ring['n'] ?> pembayaran, total <strong><?= rupiah($ring['jumlah']) ?></strong></small>
        <?= paginasi((int) $ring['n'], PER_HALAMAN, $hal, $params) ?>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
