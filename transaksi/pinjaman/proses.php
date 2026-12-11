<?php
/**
 * Memproses pengajuan pinjaman oleh petugas lewat layanan_ajukan_pinjaman().
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('pinjaman.ajukan');
csrf_cek();

$in = [
    'id_anggota'       => (int) ($_POST['id_anggota'] ?? 0),
    'id_produk'        => (int) ($_POST['id_produk'] ?? 0),
    'nominal_pinjaman' => $_POST['nominal_pinjaman'] ?? '',
    'tenor_bulan'      => $_POST['tenor_bulan'] ?? '',
    'tgl_pinjaman'     => $_POST['tgl_pinjaman'] ?? '',
];

try {
    if ($in['id_anggota'] <= 0)                                  { throw new GalatBisnis('Pilih anggota.'); }
    if (!is_numeric($in['nominal_pinjaman']))                    { throw new GalatBisnis('Nominal harus berupa angka.'); }
    if (!ctype_digit((string) $in['tenor_bulan']))               { throw new GalatBisnis('Tenor harus berupa bilangan bulat.'); }
    $id = layanan_ajukan_pinjaman($in['id_anggota'], user_aktif()['id'], $in['id_produk'], $in['tgl_pinjaman'],
        (float) $in['nominal_pinjaman'], (int) $in['tenor_bulan']);
    flash_set('success', 'Pinjaman diajukan dengan status Diajukan. Menunggu persetujuan Manajer.');
    redirect('transaksi/pinjaman/detail.php?id=' . $id);
} catch (Throwable $ex) {
    old_simpan($in);
    flash_set('danger', pesan_galat($ex));
    redirect('transaksi/pinjaman/tambah.php');
}
