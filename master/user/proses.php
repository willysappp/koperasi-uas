<?php
/**
 * Memproses simpan dan hapus pengguna. Password disimpan sebagai hash (password_hash).
 * Pengaman: akun sendiri tidak bisa dihapus/dinonaktifkan/diganti rolenya, dan
 * minimal satu Admin aktif harus selalu ada.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_login();
csrf_cek();

$aksi = $_POST['aksi'] ?? '';
$id   = (int) ($_POST['id'] ?? 0);
wajib_izin($aksi === 'hapus' ? 'pengguna.hapus' : ($id > 0 ? 'pengguna.ubah' : 'pengguna.tambah'));

/**
 * Menghitung Admin aktif selain pengguna tertentu.
 *
 * @param int $kecuali Id pengguna yang dikecualikan.
 * @return int Jumlah Admin aktif lainnya.
 */
function admin_aktif_lain(int $kecuali): int
{
    $st = db()->prepare("SELECT COUNT(*) FROM `user` u JOIN role r ON r.id_role = u.id_role
                         WHERE r.kode = 'admin' AND u.aktif = 1 AND u.id_user <> ?");
    $st->execute([$kecuali]);
    return (int) $st->fetchColumn();
}

if ($aksi === 'hapus') {
    $st = db()->prepare('SELECT r.kode FROM `user` u JOIN role r ON r.id_role = u.id_role WHERE u.id_user = ?');
    $st->execute([$id]);
    $kode = $st->fetchColumn();
    if ($id === user_aktif()['id']) {
        flash_set('danger', 'Anda tidak bisa menghapus akun yang sedang dipakai.');
    } elseif ($kode === 'admin' && admin_aktif_lain($id) < 1) {
        flash_set('danger', 'Admin terakhir tidak boleh dihapus.');
    } else {
        try {
            db()->prepare('DELETE FROM `user` WHERE id_user = ?')->execute([$id]);
            catat_log('pengguna.hapus', "Pengguna #$id");
            flash_set('success', 'Pengguna dihapus.');
        } catch (PDOException $ex) {
            flash_set('danger', $ex->getCode() === '23000'
                ? 'Pengguna tidak bisa dihapus karena sudah tercatat pada transaksi. Nonaktifkan saja.'
                : 'Pengguna gagal dihapus.');
        }
    }
    redirect('master/user/index.php');
}

if ($aksi !== 'simpan') {
    redirect('master/user/index.php');
}

$nama      = trim($_POST['nama_lengkap'] ?? '');
$username  = trim($_POST['username'] ?? '');
$password  = (string) ($_POST['password'] ?? '');
$idRole    = (int) ($_POST['id_role'] ?? 0);
$idAnggota = (int) ($_POST['id_anggota'] ?? 0) ?: null;
$aktif     = !empty($_POST['aktif']) ? 1 : 0;
$balik     = 'master/user/form.php' . ($id ? '?id=' . $id : '');
$old       = ['nama_lengkap' => $nama, 'username' => $username, 'id_role' => $idRole, 'id_anggota' => $idAnggota, 'aktif' => $aktif];

$st = db()->prepare('SELECT kode FROM role WHERE id_role = ?');
$st->execute([$idRole]);
$kodeRole = $st->fetchColumn();

$galat = [];
if ($nama === '')                                       { $galat[] = 'Nama lengkap wajib diisi.'; }
if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username))  { $galat[] = 'Username 3-50 karakter: huruf, angka, titik, atau garis bawah.'; }
if ($id === 0 && strlen($password) < 6)                 { $galat[] = 'Password minimal 6 karakter.'; }
if ($id > 0 && $password !== '' && strlen($password) < 6) { $galat[] = 'Password baru minimal 6 karakter.'; }
if ($kodeRole === false)                                { $galat[] = 'Role tidak valid.'; }
if ($kodeRole === 'anggota' && !$idAnggota)             { $galat[] = 'Role Anggota harus dikaitkan dengan data anggota.'; }
if ($kodeRole !== 'anggota')                            { $idAnggota = null; }

if ($id > 0 && !$galat) {
    $st = db()->prepare('SELECT r.kode FROM `user` u JOIN role r ON r.id_role = u.id_role WHERE u.id_user = ?');
    $st->execute([$id]);
    $kodeLama = $st->fetchColumn();
    if ($id === user_aktif()['id'] && (!$aktif)) { $galat[] = 'Akun sendiri tidak bisa dinonaktifkan.'; }
    if ($kodeLama === 'admin' && ($kodeRole !== 'admin' || !$aktif) && admin_aktif_lain($id) < 1) {
        $galat[] = 'Admin terakhir tidak boleh diubah rolenya atau dinonaktifkan.';
    }
}

if ($galat) {
    old_simpan($old);
    flash_set('danger', implode(' ', $galat));
    redirect($balik);
}

try {
    if ($id > 0) {
        $sql = 'UPDATE `user` SET nama_lengkap=?, username=?, id_role=?, id_anggota=?, aktif=?';
        $par = [$nama, $username, $idRole, $idAnggota, $aktif];
        if ($password !== '') { $sql .= ', password=?'; $par[] = password_hash($password, PASSWORD_BCRYPT); }
        if ($aktif) { $sql .= ', gagal_login=0, terkunci_sampai=NULL'; }
        $par[] = $id;
        db()->prepare($sql . ' WHERE id_user=?')->execute($par);
        catat_log('pengguna.ubah', "Pengguna #$id $username");
        flash_set('success', 'Data pengguna diperbarui.');
    } else {
        db()->prepare('INSERT INTO `user` (id_role, id_anggota, nama_lengkap, username, password, aktif) VALUES (?,?,?,?,?,?)')
            ->execute([$idRole, $idAnggota, $nama, $username, password_hash($password, PASSWORD_BCRYPT), $aktif]);
        catat_log('pengguna.tambah', $username);
        flash_set('success', 'Pengguna baru ditambahkan.');
    }
} catch (PDOException $ex) {
    old_simpan($old);
    flash_set('danger', $ex->getCode() === '23000' ? 'Username sudah dipakai, atau anggota itu sudah punya akun.' : 'Data gagal disimpan.');
    redirect($balik);
}
redirect('master/user/index.php');
