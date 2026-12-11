<?php
/**
 * Menyimpan hak akses sebuah role: menggantikan seluruh baris role_permission role itu dalam satu transaksi.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('role.akses');
csrf_cek();

$id    = (int) ($_POST['id'] ?? 0);
$dipilih = array_values(array_unique(array_map('intval', (array) ($_POST['izin'] ?? []))));

$st = db()->prepare('SELECT kode FROM role WHERE id_role = ?');
$st->execute([$id]);
$kode = $st->fetchColumn();
if ($kode === false) {
    flash_set('danger', 'Role tidak ditemukan.');
    redirect('master/role/index.php');
}

try {
    dalam_transaksi(function (PDO $pdo) use ($id, $kode, $dipilih) {
        // Hanya id permission yang benar-benar ada yang diterima.
        $valid = $pdo->query('SELECT id_permission, kode FROM permission')->fetchAll(PDO::FETCH_KEY_PAIR);
        $dipilih = array_values(array_filter($dipilih, fn($p) => isset($valid[$p])));
        if ($kode === 'admin') { // Admin selalu mempertahankan akses ke pengelolaan RBAC.
            foreach ($valid as $pid => $kd) {
                if (in_array($kd, ['role.lihat', 'role.akses'], true) && !in_array($pid, $dipilih, true)) { $dipilih[] = $pid; }
            }
        }
        $pdo->prepare('DELETE FROM role_permission WHERE id_role = ?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO role_permission (id_role, id_permission) VALUES (?,?)');
        foreach ($dipilih as $pid) { $ins->execute([$id, $pid]); }
    });
    catat_log('role.akses', "Hak akses role $kode diubah (" . count($dipilih) . ' izin)');
    flash_set('success', 'Hak akses disimpan.');
} catch (Throwable $ex) {
    flash_set('danger', 'Hak akses gagal disimpan.');
}
redirect('master/role/akses.php?id=' . $id);
