<?php
/**
 * Data master Produk Pinjaman: bunga, tenor maksimal, plafon maksimal.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('produk.lihat');

$judul = 'Produk Pinjaman';
$menu  = 'produk';
$baris = db()->query('SELECT p.*, (SELECT COUNT(*) FROM pinjaman j WHERE j.id_produk = p.id_produk) AS dipakai
                      FROM produk_pinjaman p ORDER BY p.id_produk')->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <?php if (bisa('produk.tambah')): ?>
    <div class="d-flex justify-content-end mb-3"><a class="btn btn-primary" href="form.php"><i class="bi bi-plus-lg"></i> Tambah produk</a></div>
    <?php endif; ?>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>Nama produk</th><th>Bunga tetap</th><th>Tenor maks</th><th class="angka">Plafon maks</th><th>Status</th><th class="angka">Dipakai</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): ?>
            <tr>
                <td><?= e($r['nama_produk']) ?></td>
                <td><?= (float) $r['bunga_persen'] ?>% / tahun</td>
                <td><?= (int) $r['tenor_maks'] ?> bulan</td>
                <td class="angka"><?= rupiah($r['plafon_maks']) ?></td>
                <td><?= $r['aktif'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></td>
                <td class="angka"><?= (int) $r['dipakai'] ?></td>
                <td class="text-end text-nowrap">
                    <?php if (bisa('produk.ubah')): ?><a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int) $r['id_produk'] ?>">Ubah</a><?php endif; ?>
                    <?php if (bisa('produk.hapus')): ?>
                    <form class="d-inline" method="post" action="proses.php" onsubmit="return confirm('Hapus produk <?= e(addslashes($r['nama_produk'])) ?>?');">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id_produk'] ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
