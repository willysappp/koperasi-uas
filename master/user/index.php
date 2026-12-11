<?php
/**
 * Data master Pengguna (akun login): daftar akun beserta role dan status.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('pengguna.lihat');

$judul = 'Data Pengguna';
$menu  = 'user';
$baris = db()->query('SELECT u.id_user, u.nama_lengkap, u.username, u.aktif, u.terkunci_sampai, r.nama_role, a.nama_lengkap AS anggota
    FROM `user` u JOIN role r ON r.id_role = u.id_role LEFT JOIN anggota a ON a.id_anggota = u.id_anggota
    ORDER BY r.id_role, u.id_user')->fetchAll();

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <?php if (bisa('pengguna.tambah')): ?>
    <div class="d-flex justify-content-end mb-3">
        <a class="btn btn-primary" href="form.php"><i class="bi bi-plus-lg"></i> Tambah pengguna</a>
    </div>
    <?php endif; ?>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>Nama lengkap</th><th>Username</th><th>Role</th><th>Anggota terkait</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($baris as $r): $saya = (int) $r['id_user'] === user_aktif()['id']; ?>
            <tr>
                <td><?= e($r['nama_lengkap']) ?><?= $saya ? ' <span class="badge text-bg-light border">Anda</span>' : '' ?></td>
                <td><?= e($r['username']) ?></td>
                <td><span class="badge text-bg-secondary"><?= e($r['nama_role']) ?></span></td>
                <td><?= e($r['anggota'] ?? '-') ?></td>
                <td><?php if (!(int) $r['aktif']): ?><span class="badge text-bg-danger">Nonaktif</span>
                    <?php elseif ($r['terkunci_sampai'] && strtotime($r['terkunci_sampai']) > time()): ?><span class="badge text-bg-warning">Terkunci</span>
                    <?php else: ?><span class="badge text-bg-success">Aktif</span><?php endif; ?></td>
                <td class="text-end text-nowrap">
                    <?php if (bisa('pengguna.ubah')): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int) $r['id_user'] ?>">Ubah</a>
                    <?php endif; ?>
                    <?php if (bisa('pengguna.hapus') && !$saya): ?>
                    <form class="d-inline" method="post" action="proses.php"
                          onsubmit="return confirm('Hapus pengguna <?= e(addslashes($r['nama_lengkap'])) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $r['id_user'] ?>">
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
