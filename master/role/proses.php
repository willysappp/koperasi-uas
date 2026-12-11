<?php
/**
 * Memproses simpan dan hapus role. Role bawaan dan role yang masih dipakai pengguna tidak bisa dihapus.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_login();
csrf_cek();

$aksi = $_POST['aksi'] ?? '';
$id   = (int) ($_POST['id'] ?? 0);
wajib_izin($aksi === 'hapus' ? 'role.hapus' : ($id > 0 ? 'role.ubah' : 'role.tambah'));

if ($aksi === 'hapus') {
    $st = db()->prepare('SELECT bawaan, (SELECT COUNT(*) FROM `user` WHERE id_role = role.id_role) AS jml FROM role WHERE id_role = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r)                       { flash_set('danger', 'Role tidak ditemukan.'); }
    elseif ((int) $r['bawaan'])    { flash_set('danger', 'Role bawaan sistem tidak boleh dihapus.'); }
    elseif ((int) $r['jml'] > 0)   { flash_set('danger', 'Role masih dipakai ' . (int) $r['jml'] . ' pengguna. Pindahkan penggunanya dulu.'); }
    else {
        db()->prepare('DELETE FROM role WHERE id_role = ?')->execute([$id]);
        catat_log('role.hapus', "Role #$id");
        flash_set('success', 'Role dihapus.');
    }
    redirect('master/role/index.php');
}
if ($aksi !== 'simpan') {
    redirect('master/role/index.php');
}

$kode = strtolower(trim($_POST['kode'] ?? ''));
$nama = trim($_POST['nama_role'] ?? '');
$desk = trim($_POST['deskripsi'] ?? '');
$balik = 'master/role/form.php' . ($id ? '?id=' . $id : '');

$galat = [];
if ($id === 0 && !preg_match('/^[a-z0-9_]{3,30}$/', $kode)) { $galat[] = 'Kode role 3-30 karakter: huruf kecil, angka, garis bawah.'; }
if ($nama === '')                                           { $galat[] = 'Nama role wajib diisi.'; }
if ($galat) {
    old_simpan(['kode' => $kode, 'nama_role' => $nama, 'deskripsi' => $desk]);
    flash_set('danger', implode(' ', $galat));
    redirect($balik);
}

try {
    if ($id > 0) {
        db()->prepare('UPDATE role SET nama_role = ?, deskripsi = ? WHERE id_role = ?')->execute([$nama, $desk, $id]);
        catat_log('role.ubah', "Role #$id $nama");
        flash_set('success', 'Role diperbarui.');
        redirect('master/role/index.php');
    }
    db()->prepare('INSERT INTO role (kode, nama_role, deskripsi) VALUES (?,?,?)')->execute([$kode, $nama, $desk]);
    $baru = (int) db()->lastInsertId();
    catat_log('role.tambah', "$kode ($nama)");
    flash_set('success', 'Role dibuat. Sekarang atur hak aksesnya.');
    redirect('master/role/akses.php?id=' . $baru);
} catch (PDOException $ex) {
    old_simpan(['kode' => $kode, 'nama_role' => $nama, 'deskripsi' => $desk]);
    flash_set('danger', $ex->getCode() === '23000' ? 'Kode role sudah dipakai.' : 'Role gagal disimpan.');
    redirect($balik);
}
