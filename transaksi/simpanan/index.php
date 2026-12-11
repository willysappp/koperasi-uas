<?php
/**
 * Daftar transaksi simpanan dengan filter nama, jenis, dan rentang tanggal.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('simpanan.lihat');

$judul = 'Transaksi Simpanan';
$menu  = 'simpanan';

$q      = trim($_GET['q'] ?? '');
$jenis  = $_GET['jenis'] ?? '';
$dari   = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
$hal    = max(1, (int) ($_GET['hal'] ?? 1));

$w = [];
$p = [];
if ($q !== '')                          { $w[] = 'a.nama_lengkap LIKE :q';  $p[':q'] = "%$q%"; }
if (in_array($jenis, ['Pokok', 'Wajib', 'Sukarela'], true)) { $w[] = 's.jenis_simpanan = :j'; $p[':j'] = $jenis; }
if (tanggal_valid($dari))               { $w[] = 's.tgl_simpanan >= :d';    $p[':d'] = $dari; }
if (tanggal_valid($sampai))             { $w[] = 's.tgl_simpanan <= :s';    $p[':s'] = $sampai; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';

$dasar = "FROM simpanan s JOIN anggota a ON a.id_anggota = s.id_anggota JOIN `user` u ON u.id_user = s.id_user $where";
$st = db()->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(s.nominal_simpanan),0) AS jumlah $dasar");
$st->execute($p);
$ring = $st->fetch();

$st = db()->prepare("SELECT s.*, a.nama_lengkap, u.nama_lengkap AS petugas $dasar
                     ORDER BY s.tgl_simpanan DESC, s.id_simpanan DESC LIMIT " . PER_HALAMAN . ' OFFSET ' . (($hal - 1) * PER_HALAMAN));
$st->execute($p);
$baris = $st->fetchAll();
$params = http_build_query(array_filter(['q' => $q, 'jenis' => $jenis, 'dari' => $dari, 'sampai' => $sampai]));

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <form class="row g-2" method="get">
            <div class="col-auto"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Nama anggota" aria-label="Nama anggota"></div>
            <div class="col-auto"><select class="form-select" name="jenis" aria-label="Jenis simpanan">
                <option value="">Semua jenis</option>
                <?php foreach (['Pokok', 'Wajib', 'Sukarela'] as $j): ?>
                    <option <?= $jenis === $j ? 'selected' : '' ?>><?= $j ?></option>
                <?php endforeach; ?></select></div>
            <div class="col-auto"><input class="form-control" type="date" name="dari" value="<?= e($dari) ?>" aria-label="Dari tanggal"></div>
            <div class="col-auto"><input class="form-control" type="date" name="sampai" value="<?= e($sampai) ?>" aria-label="Sampai tanggal"></div>
            <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Filter</button></div>
        </form>
        <?php if (bisa('simpanan.tambah')): ?><a class="btn btn-primary" href="tambah.php"><i class="bi bi-plus-lg"></i> Catat simpanan</a><?php endif; ?>
    </div>

    <?php if (!$baris): ?>
        <p class="text-muted mb-0">Belum ada simpanan yang cocok. Klik "Catat simpanan" untuk menambah.</p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>Tanggal</th><th>Anggota</th><th>Jenis</th><th class="angka">Nominal</th><th>Keterangan</th><th>Petugas</th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr>
                <td><?= tanggal($r['tgl_simpanan']) ?></td>
                <td><?= e($r['nama_lengkap']) ?></td>
                <td><?= e($r['jenis_simpanan']) ?></td>
                <td class="angka"><?= rupiah($r['nominal_simpanan']) ?></td>
                <td><?= e($r['keterangan']) ?></td>
                <td><?= e($r['petugas']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= (int) $ring['n'] ?> transaksi, total <strong><?= rupiah($ring['jumlah']) ?></strong></small>
        <?= paginasi((int) $ring['n'], PER_HALAMAN, $hal, $params) ?>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
