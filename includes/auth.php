<?php
/**
 * Autentikasi dan RBAC (Role Based Access Control).
 *
 * Setiap request, data pengguna dan hak aksesnya dibaca ulang dari basis data,
 * sehingga perubahan role atau hak akses oleh Admin langsung berlaku tanpa
 * menunggu pengguna login ulang.
 *
 * @package KoperasiUAS
 */

/**
 * Mengambil data pengguna yang sedang login beserta rolenya.
 *
 * Bila akun sudah dihapus atau dinonaktifkan, session dibersihkan dan null dikembalikan.
 *
 * @return array|null Baris pengguna (id_user, nama_lengkap, username, id_role, id_anggota, role_kode, nama_role) atau null.
 */
function pengguna_login(): ?array
{
    static $cache = false;

    if (empty($_SESSION['id_user'])) {
        return null;
    }
    if ($cache === false) {
        $st = db()->prepare('SELECT u.id_user, u.nama_lengkap, u.username, u.id_role, u.id_anggota, u.aktif,
                r.kode AS role_kode, r.nama_role
            FROM `user` u JOIN role r ON r.id_role = u.id_role WHERE u.id_user = ?');
        $st->execute([(int) $_SESSION['id_user']]);
        $row = $st->fetch();
        if (!$row || !(int) $row['aktif']) {
            unset($_SESSION['id_user'], $_SESSION['nama_lengkap'], $_SESSION['username']);
            $row = null;
        }
        $cache = $row ?: null;
    }
    return $cache;
}

/**
 * Memeriksa apakah ada pengguna yang login (dan akunnya masih aktif).
 *
 * @return bool True bila sudah login.
 */
function sudah_login(): bool
{
    return pengguna_login() !== null;
}

/**
 * Daftar kode hak akses milik role pengguna saat ini.
 *
 * @return array<string,int> Kode hak akses sebagai kunci (untuk pencarian cepat).
 */
function izin_saya(): array
{
    static $izin = null;

    if ($izin === null) {
        $izin = [];
        $u = pengguna_login();
        if ($u) {
            $st = db()->prepare('SELECT p.kode FROM role_permission rp
                JOIN permission p ON p.id_permission = rp.id_permission WHERE rp.id_role = ?');
            $st->execute([(int) $u['id_role']]);
            $izin = array_flip($st->fetchAll(PDO::FETCH_COLUMN));
        }
    }
    return $izin;
}

/**
 * Memeriksa apakah pengguna punya hak akses tertentu.
 *
 * @param string $kode Kode hak akses, contoh "simpanan.tambah".
 * @return bool True bila diizinkan.
 */
function bisa(string $kode): bool
{
    return isset(izin_saya()[$kode]);
}

/**
 * Memproteksi halaman: wajib login.
 *
 * @return void
 */
function wajib_login(): void
{
    if (!sudah_login()) {
        redirect('auth/login.php');
    }
}

/**
 * Memproteksi halaman dengan hak akses. Tanpa login diarahkan ke login;
 * login tetapi tanpa izin mendapat halaman 403.
 *
 * @param string $kode Kode hak akses yang dibutuhkan.
 * @return void
 */
function wajib_izin(string $kode): void
{
    wajib_login();
    if (!bisa($kode)) {
        tolak_akses();
    }
}

/**
 * Menampilkan halaman 403 (akses ditolak) lalu menghentikan skrip.
 *
 * @return void
 */
function tolak_akses(): void
{
    http_response_code(403);
    $judul = 'Akses ditolak';
    $menu  = '';
    require __DIR__ . '/header.php';
    echo '<section class="panel" style="max-width:560px"><h2>Anda tidak punya hak akses ke halaman ini</h2>'
        . '<p class="mb-3">Role Anda (' . e(pengguna_login()['nama_role'] ?? '-') . ') tidak diizinkan membuka atau melakukan aksi ini. '
        . 'Hubungi Admin bila Anda merasa seharusnya bisa.</p>'
        . '<a class="btn btn-primary" href="' . BASE_URL . '/' . halaman_awal() . '">Kembali ke beranda</a></section>';
    require __DIR__ . '/footer.php';
    exit;
}

/**
 * Halaman awal setelah login, sesuai hak akses.
 *
 * @return string Path relatif terhadap BASE_URL.
 */
function halaman_awal(): string
{
    if (bisa('dashboard.lihat')) { return 'dashboard/index.php'; }
    if (bisa('portal.lihat'))    { return 'portal/index.php'; }
    return 'profil/password.php';
}

/**
 * Data ringkas pengguna yang login (dipakai di sidebar).
 *
 * @return array{id:int,nama:string,username:string,role:string,id_anggota:?int}
 */
function user_aktif(): array
{
    $u = pengguna_login();
    return [
        'id'         => (int) ($u['id_user'] ?? 0),
        'nama'       => (string) ($u['nama_lengkap'] ?? ''),
        'username'   => (string) ($u['username'] ?? ''),
        'role'       => (string) ($u['nama_role'] ?? ''),
        'id_anggota' => isset($u['id_anggota']) ? (int) $u['id_anggota'] : null,
    ];
}
