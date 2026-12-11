<?php
/**
 * Memproses pembayaran angsuran lewat layanan_bayar_angsuran() (transaksi dengan penguncian baris).
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('angsuran.bayar');
csrf_cek();

$in = [
    'id_pinjaman'   => (int) ($_POST['id_pinjaman'] ?? 0),
    'jumlah_bayar'  => $_POST['jumlah_bayar'] ?? '',
    'tanggal_bayar' => $_POST['tanggal_bayar'] ?? '',
];

try {
    if ($in['id_pinjaman'] <= 0)             { throw new GalatBisnis('Pilih pinjaman.'); }
    if (!is_numeric($in['jumlah_bayar']))    { throw new GalatBisnis('Jumlah bayar harus berupa angka.'); }
    $h = layanan_bayar_angsuran($in['id_pinjaman'], user_aktif()['id'], $in['tanggal_bayar'], (float) $in['jumlah_bayar']);
    flash_set('success', $h['status'] === 'Lunas' ? 'Angsuran tercatat. Pinjaman sekarang Lunas.'
        : 'Angsuran ke-' . $h['ke'] . ' tercatat. Sisa tagihan ' . rupiah($h['sisa']) . '.');
} catch (Throwable $ex) {
    old_simpan($in);
    flash_set('danger', pesan_galat($ex));
    redirect('transaksi/angsuran/bayar.php?id_pinjaman=' . $in['id_pinjaman']);
}
redirect('transaksi/pinjaman/detail.php?id=' . $in['id_pinjaman']);
