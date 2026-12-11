<?php
/**
 * Pengelolaan Role: daftar role, jumlah pengguna dan hak akses, serta matriks hak akses seluruh role.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('role.lihat');

$judul = 'Role dan Hak Akses';
$menu  = 'role';

$roles = db()->query('SELECT r.*,
        (SELECT COUNT(*) FROM `user` u WHERE u.id_role = r.id_role) AS jml_user,
        (SELECT COUNT(*) FROM role_permission rp WHERE rp.id_role = r.id_role) AS jml_izin
    FROM role r ORDER BY r.id_role')->fetchAll();
$perm = db()->query('SELECT * FROM permission ORDER BY kelompok, id_permission')->fetchAll();
$matriks = [];
foreach (db()->query('SELECT id_role, id_permission FROM role_permission') as $m) {
    $matriks[$m['id_role']][$m['id_permission']] = true;
}

require __DIR__ . '/../../includes/header.php';
?>
<section class="panel">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Daftar role</h2>
        <?php if (bisa('role.tambah')): ?>
        <a class="btn btn-primary" href="form.php"><i class="bi bi-plus-lg"></i> Tambah role</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
    <table class="table align-middle">
        <thead><tr><th>Kode</th><th>Nama role</th><th>Deskripsi</th><th class="angka">Pengguna</th><th class="angka">Hak akses</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($roles as $r): ?>
            <tr>
                <td><code><?= e($r['kode']) ?></code><?= $r['bawaan'] ? ' <span class="badge text-bg-light border">bawaan</span>' : '' ?></td>
                <td><?= e($r['nama_role']) ?></td>
                <td><?= e($r['deskripsi']) ?></td>
                <td class="angka"><?= (int) $r['jml_user'] ?></td>
                <td class="angka"><?= (int) $r['jml_izin'] ?></td>
                <td class="text-end text-nowrap">
                    <?php if (bisa('role.akses')): ?><a class="btn btn-sm btn-primary" href="akses.php?id=<?= (int) $r['id_role'] ?>">Atur hak akses</a><?php endif; ?>
                    <?php if (bisa('role.ubah')): ?><a class="btn btn-sm btn-outline-secondary" href="form.php?id=<?= (int) $r['id_role'] ?>">Ubah</a><?php endif; ?>
                    <?php if (bisa('role.hapus') && !$r['bawaan']): ?>
                    <form class="d-inline" method="post" action="proses.php" onsubmit="return confirm('Hapus role <?= e(addslashes($r['nama_role'])) ?>?');">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id_role'] ?>">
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

<section class="panel">
    <h2>Matriks hak akses</h2>
    <div class="table-responsive">
    <table class="table table-sm align-middle matriks">
        <thead><tr><th>Hak akses</th><?php foreach ($roles as $r): ?><th class="text-center"><?= e($r['nama_role']) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php $grup = ''; foreach ($perm as $p):
            if ($p['kelompok'] !== $grup): $grup = $p['kelompok']; ?>
            <tr class="table-light"><th colspan="<?= count($roles) + 1 ?>"><?= e($grup) ?></th></tr>
            <?php endif; ?>
            <tr><td><?= e($p['nama']) ?> <small class="text-muted"><code><?= e($p['kode']) ?></code></small></td>
            <?php foreach ($roles as $r): ?>
                <td class="text-center"><?= !empty($matriks[$r['id_role']][$p['id_permission']])
                    ? '<i class="bi bi-check-circle-fill text-success" aria-label="Diizinkan"></i>'
                    : '<span class="text-muted" aria-label="Tidak">-</span>' ?></td>
            <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
