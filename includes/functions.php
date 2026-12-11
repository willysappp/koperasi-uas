<?php
/**
 * Fungsi bantu umum: format, pesan, keamanan form, dan paginasi.
 *
 * @package KoperasiUAS
 */

/**
 * Meng-escape teks agar aman ditampilkan di HTML (mencegah XSS).
 *
 * @param string|null $teks Teks mentah.
 * @return string Teks yang sudah di-escape.
 */
function e(?string $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

/**
 * Memformat angka menjadi rupiah, contoh 1500000 menjadi "Rp 1.500.000".
 *
 * @param float|int|string $angka Nilai uang.
 * @return string Teks rupiah.
 */
function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Memformat tanggal Y-m-d menjadi "5 Januari 2026".
 *
 * @param string|null $tgl Tanggal format Y-m-d (atau null).
 * @return string Tanggal dalam bahasa Indonesia, atau "-" bila kosong.
 */
function tanggal(?string $tgl): string
{
    if (!$tgl) {
        return '-';
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/**
 * Mengalihkan ke halaman lain di dalam aplikasi lalu menghentikan skrip.
 *
 * @param string $path Path relatif terhadap BASE_URL, contoh "dashboard/index.php".
 * @return void
 */
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/**
 * Menyimpan pesan sekali-tampil (flash) di session.
 *
 * @param string $tipe  success, danger, warning, atau info.
 * @param string $pesan Isi pesan.
 * @return void
 */
function flash_set(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/**
 * Menampilkan pesan flash (bila ada) lalu menghapusnya.
 *
 * @return void
 */
function flash_tampil(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['tipe']) . ' alert-dismissible fade show" role="alert">'
            . e($f['pesan'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
}

/**
 * Membuat (atau mengambil) token CSRF untuk session ini.
 *
 * @return string Token acak.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/**
 * Menghasilkan input hidden berisi token CSRF untuk dipasang di form.
 *
 * @return string Tag input HTML.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Memvalidasi token CSRF pada request POST. Bila tidak cocok, hentikan skrip.
 *
 * @return void
 */
function csrf_cek(): void
{
    $kirim = $_POST['csrf'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string) $kirim)) {
        http_response_code(400);
        exit('Permintaan tidak valid (token keamanan salah). Muat ulang halaman lalu coba lagi.');
    }
}

/**
 * Menyimpan input form ke session agar bisa ditampilkan lagi saat validasi gagal.
 *
 * @param array $data Data input (biasanya $_POST).
 * @return void
 */
function old_simpan(array $data): void
{
    $_SESSION['old'] = $data;
}

/**
 * Mengambil nilai input lama (bila ada), jika tidak pakai nilai bawaan.
 *
 * @param string $kunci   Nama field.
 * @param mixed  $default Nilai bawaan.
 * @return string Nilai yang sudah di-escape.
 */
function old(string $kunci, $default = ''): string
{
    return e((string) ($_SESSION['old'][$kunci] ?? $default));
}

/**
 * Menghapus input lama dari session (panggil setelah form selesai dirender).
 *
 * @return void
 */
function old_bersihkan(): void
{
    unset($_SESSION['old']);
}

/**
 * Mengambil pesan yang ramah dari exception basis data.
 *
 * Pesan dari SIGNAL pada stored procedure (kode 1644) dikembalikan apa adanya,
 * kesalahan lain diganti pesan umum agar detail teknis tidak bocor.
 *
 * @param Throwable $ex Exception yang tertangkap.
 * @return string Pesan untuk pengguna.
 */
function pesan_db(Throwable $ex): string
{
    if (preg_match('/1644\s+(.+)$/s', $ex->getMessage(), $m)) {
        return trim($m[1]);
    }
    return 'Terjadi kesalahan pada basis data. Data tidak disimpan.';
}

/**
 * Membuat navigasi halaman (paginasi) Bootstrap.
 *
 * @param int    $total  Jumlah seluruh baris.
 * @param int    $perHal Baris per halaman.
 * @param int    $hal    Halaman aktif (mulai 1).
 * @param string $params Query string tambahan tanpa "hal", contoh "q=budi&jenis=Wajib".
 * @return string HTML navigasi, kosong bila hanya satu halaman.
 */
function paginasi(int $total, int $perHal, int $hal, string $params = ''): string
{
    $jumlah = (int) ceil($total / max(1, $perHal));
    if ($jumlah <= 1) {
        return '';
    }
    $out = '<nav aria-label="Halaman"><ul class="pagination pagination-sm mb-0">';
    for ($i = 1; $i <= $jumlah; $i++) {
        $url = '?' . ($params !== '' ? $params . '&' : '') . 'hal=' . $i;
        $out .= '<li class="page-item' . ($i === $hal ? ' active' : '') . '"><a class="page-link" href="'
            . e($url) . '">' . $i . '</a></li>';
    }
    return $out . '</ul></nav>';
}

/**
 * Memeriksa string tanggal berformat Y-m-d yang valid.
 *
 * @param string $tgl Teks tanggal.
 * @return bool True bila valid.
 */
function tanggal_valid(string $tgl): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d !== false && $d->format('Y-m-d') === $tgl;
}

/**
 * Kesalahan aturan bisnis yang pesannya aman ditampilkan ke pengguna
 * (contoh: "Jumlah bayar melebihi sisa tagihan").
 */
class GalatBisnis extends Exception
{
}

/**
 * Mengambil pesan untuk pengguna dari exception apa pun.
 *
 * GalatBisnis ditampilkan apa adanya; exception lain diganti pesan umum
 * supaya detail teknis tidak bocor.
 *
 * @param Throwable $ex Exception yang tertangkap.
 * @return string Pesan untuk pengguna.
 */
function pesan_galat(Throwable $ex): string
{
    return $ex instanceof GalatBisnis ? $ex->getMessage() : 'Terjadi kesalahan pada sistem. Data tidak disimpan.';
}

/**
 * Mencatat aktivitas ke tabel log_aktivitas.
 *
 * Kegagalan mencatat log tidak boleh menggagalkan proses utama, jadi error diabaikan.
 *
 * @param string   $aksi   Kode aksi, contoh "simpanan.tambah".
 * @param string   $detail Keterangan singkat.
 * @param int|null $idUser Id pengguna; bila null dipakai pengguna yang sedang login.
 * @return void
 */
function catat_log(string $aksi, string $detail = '', ?int $idUser = null): void
{
    try {
        $idUser = $idUser ?? (int) ($_SESSION['id_user'] ?? 0) ?: null;
        $st = db()->prepare('INSERT INTO log_aktivitas (id_user, aksi, detail, ip, waktu) VALUES (?,?,?,?,?)');
        $st->execute([$idUser, $aksi, potong_teks($detail, 255), $_SERVER['REMOTE_ADDR'] ?? '', date('Y-m-d H:i:s')]);
    } catch (Throwable $e) {
        // sengaja diabaikan
    }
}

/**
 * Membuat label status pinjaman berwarna.
 *
 * @param string $status Diajukan, Ditolak, Berjalan, atau Lunas.
 * @return string HTML badge.
 */
function badge_status(string $status): string
{
    $warna = ['Diajukan' => 'text-bg-info', 'Ditolak' => 'text-bg-danger',
        'Berjalan' => 'text-bg-warning', 'Lunas' => 'text-bg-success'];
    return '<span class="badge ' . ($warna[$status] ?? 'text-bg-secondary') . '">' . e($status) . '</span>';
}

/**
 * Format nomor pinjaman, contoh 7 menjadi "P0007".
 *
 * @param int|string $id Id pinjaman.
 * @return string Nomor pinjaman.
 */
function no_pinjaman($id): string
{
    return 'P' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

/**
 * Memotong teks sampai panjang tertentu (aman untuk UTF-8, tidak bergantung ekstensi mbstring).
 *
 * @param string $teks  Teks asal.
 * @param int    $maks  Jumlah karakter maksimal.
 * @return string Teks yang sudah dipotong.
 */
function potong_teks(string $teks, int $maks): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($teks, 0, $maks);
    }
    return preg_match('/^.{0,' . $maks . '}/su', $teks, $m) ? $m[0] : substr($teks, 0, $maks);
}
