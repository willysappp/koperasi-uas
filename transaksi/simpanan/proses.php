<?php
/**
 * Memproses simpanan lewat layanan_simpan_simpanan() (transaksi: simpan + tambah saldo).
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('simpanan.tambah');
csrf_cek();

$in = [
    'id_anggota'       => (int) ($_POST['id_anggota'] ?? 0),
    'jenis_simpanan'   => $_POST['jenis_simpanan'] ?? '',
    'tgl_simpanan'     => $_POST['tgl_simpanan'] ?? '',
    'nominal_simpanan' => $_POST['nominal_simpanan'] ?? '',
    'keterangan'       => trim($_POST['keterangan'] ?? ''),
];

try {
    if ($in['id_anggota'] <= 0)              { throw new GalatBisnis('Pilih anggota.'); }
    if (!is_numeric($in['nominal_simpanan'])) { throw new GalatBisnis('Nominal harus berupa angka.'); }
    layanan_simpan_simpanan($in['id_anggota'], user_aktif()['id'], $in['tgl_simpanan'], $in['jenis_simpanan'],
        (float) $in['nominal_simpanan'], $in['keterangan']);
    flash_set('success', 'Simpanan ' . rupiah($in['nominal_simpanan']) . ' tercatat. Saldo anggota sudah bertambah.');
} catch (Throwable $ex) {
    old_simpan($in);
    flash_set('danger', pesan_galat($ex));
    redirect('transaksi/simpanan/tambah.php');
}
redirect('transaksi/simpanan/index.php');
