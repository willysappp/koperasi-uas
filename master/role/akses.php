<?php
/**
 * Mengatur hak akses sebuah role (centang per hak akses, dikelompokkan).
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('role.akses');

$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM role WHERE id_role = ?');
$st->execute([$id]);
$role = $st->fetch();
if (!$role) {
    flash_set('danger', 'Role tidak ditemukan.');
    redirect('master/role/index.php');
}
$perm = db()->query('SELECT * FROM permission ORDER BY kelompok, id_permission')->fetchAll();
$st = db()->prepare('SELECT id_permission FROM role_permission WHERE id_role = ?');
$st->execute([$id]);
$punya = array_flip($st->fetchAll(PDO::FETCH_COLUMN));
$terkunci = ['role.lihat', 'role.akses']; // untuk role admin, agar tidak terkunci dari pengelolaan RBAC

$judul = 'Hak Akses: ' . $role['nama_role'];
$menu  = 'role';
require __DIR__ . '/../../includes/header.php';
?>
<section class="panel" style="max-width:760px">
    <form method="post" action="proses_akses.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <p class="text-muted">Centang hak akses yang diberikan kepada role <strong><?= e($role['nama_role']) ?></strong>.
            Perubahan langsung berlaku untuk semua pengguna role ini pada halaman berikutnya.</p>
        <?php $grup = ''; foreach ($perm as $p):
            if ($p['kelompok'] !== $grup): if ($grup !== '') { echo '</div>'; } $grup = $p['kelompok']; ?>
            <h2 class="mt-3"><?= e($grup) ?></h2><div class="row g-1">
            <?php endif;
            $kunci = $role['kode'] === 'admin' && in_array($p['kode'], $terkunci, true); ?>
            <div class="col-md-6"><div class="form-check">
                <input class="form-check-input" type="checkbox" name="izin[]" value="<?= (int) $p['id_permission'] ?>" id="p<?= (int) $p['id_permission'] ?>"
                    <?= isset($punya[$p['id_permission']]) || $kunci ? 'checked' : '' ?> <?= $kunci ? 'disabled' : '' ?>>
                <label class="form-check-label" for="p<?= (int) $p['id_permission'] ?>"><?= e($p['nama']) ?></label>
                <?php if ($kunci): ?><input type="hidden" name="izin[]" value="<?= (int) $p['id_permission'] ?>"><?php endif; ?>
            </div></div>
        <?php endforeach; echo '</div>'; ?>
        <div class="mt-4">
            <button class="btn btn-primary" type="submit">Simpan hak akses</button>
            <a class="btn btn-link" href="index.php">Kembali</a>
        </div>
        <?php if ($role['kode'] === 'admin'): ?><p class="small text-muted mt-3 mb-0">Hak akses melihat dan mengatur role pada role Admin dikunci supaya Admin tidak terkunci dari pengelolaan RBAC.</p><?php endif; ?>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
