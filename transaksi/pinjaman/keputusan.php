<?php
/**
 * Menyetujui atau menolak pinjaman (hanya role dengan hak pinjaman.setujui, contoh Manajer).
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_izin('pinjaman.setujui');
csrf_cek();

$id      = (int) ($_POST['id'] ?? 0);
$setuju  = ($_POST['keputusan'] ?? '') === 'setuju';
$catatan = trim($_POST['catatan'] ?? '');

try {
    if (!$setuju && $catatan === '') { throw new GalatBisnis('Isi alasan penolakan pada catatan.'); }
    layanan_putuskan_pinjaman($id, $setuju, user_aktif()['id'], $catatan !== '' ? $catatan : 'Disetujui');
    flash_set('success', $setuju ? 'Pinjaman disetujui, status menjadi Berjalan.' : 'Pinjaman ditolak.');
} catch (Throwable $ex) {
    flash_set('danger', pesan_galat($ex));
}
redirect('transaksi/pinjaman/detail.php?id=' . $id);
