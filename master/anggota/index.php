<?php
/**
 * Data master Anggota: daftar, pencarian, dan tautan ubah/hapus.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('anggota.lihat');

$judul = 'Data Anggota';
$menu  = 'anggota';

$q   = trim($_GET['q'] ?? '');
$hal = max(1, (int) ($_GET['hal'] ?? 1));

$where = '';
$param = [];
if ($q !== '') {
    $where = 'WHERE nama_lengkap LIKE :q1 OR NIK LIKE :q2';
    $param = [':q1' => "%$q%", ':q2' => "%$q%"];
}

$st = db()->prepare("SELECT COUNT(*) FROM anggota $where");
$st->execute($param);
$total = (int) $st->fetchColumn();

$st = db()->prepare('SELECT * FROM anggota ' . $where . ' ORDER BY id_anggota DESC LIMIT '
    . PER_HALAMAN . ' OFFSET ' . (($hal - 1) * PER_HALAMAN));
$st->execute($param);
$baris = $st->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
        <form class="d-flex gap-2" method="get">
            <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau NIK" aria-label="Cari anggota">
            <button class="btn btn-outline-secondary" type="submit">Cari</button>
        </form>
        <?php if (bisa('anggota.tambah')): ?><a class="btn btn-primary" href="form.php"><i class="bi bi-plus-lg"></i> Tambah anggota</a><?php endif; ?>
    </div>

    <?php if (!$baris): ?>
        <p class="text-muted mb-0">Belum ada anggota<?= $q !== '' ? ' yang cocok dengan pencarian' : '' ?>.</p>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>No. anggota</th><th>Nama</th><th>NIK</th><th>Telepon</th><th class="angka">Total saldo</th><th>Daftar</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr>
                <td>A<?= str_pad((string) $r['id_anggota'], 4, '0', STR_PAD_LEFT) ?></td>
                <td><?= e($r['nama_lengkap']) ?></td>
                <td><?= e($r['NIK']) ?></td>
                <td><?= e($r['nomor_tlp']) ?></td>
                <td class="angka"><?= rupiah($r['total_saldo']) ?></td>
                <td><?= tanggal($r['tgl_daftar']) ?></td>
                <td class="text-end text-nowrap">
                    <?php if (bisa('anggota.ubah')): ?><a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int) $r['id_anggota'] ?>">Ubah</a><?php endif; ?>
                    <?php if (bisa('anggota.hapus')): ?><form class="d-inline" method="post" action="proses.php"
                          onsubmit="return confirm('Hapus anggota <?= e(addslashes($r['nama_lengkap'])) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $r['id_anggota'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                    </form><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= $total ?> anggota</small>
        <?= paginasi($total, PER_HALAMAN, $hal, $q !== '' ? 'q=' . urlencode($q) : '') ?>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
