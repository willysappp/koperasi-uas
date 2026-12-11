<?php
/**
 * Memproses pengajuan pinjaman oleh anggota. id_anggota selalu diambil dari akun yang login,
 * bukan dari input form, supaya anggota tidak bisa mengajukan atas nama orang lain.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_izin('portal.ajukan');
csrf_cek();

$a = anggota_saya();
$in = ['id_produk' => (int) ($_POST['id_produk'] ?? 0), 'nominal_pinjaman' => $_POST['nominal_pinjaman'] ?? '', 'tenor_bulan' => $_POST['tenor_bulan'] ?? ''];

try {
    if (!$a)                                       { throw new GalatBisnis('Akun Anda belum dikaitkan dengan data anggota.'); }
    if (!is_numeric($in['nominal_pinjaman']))      { throw new GalatBisnis('Nominal harus berupa angka.'); }
    if (!ctype_digit((string) $in['tenor_bulan'])) { throw new GalatBisnis('Tenor harus berupa bilangan bulat.'); }
    $id = layanan_ajukan_pinjaman((int) $a['id_anggota'], user_aktif()['id'], $in['id_produk'], date('Y-m-d'),
        (float) $in['nominal_pinjaman'], (int) $in['tenor_bulan']);
    flash_set('success', 'Pengajuan terkirim. Status akan berubah setelah Manajer memutuskan.');
    redirect('portal/pinjaman.php?id=' . $id);
} catch (Throwable $ex) {
    old_simpan($in);
    flash_set('danger', pesan_galat($ex));
    redirect('portal/ajukan.php');
}
