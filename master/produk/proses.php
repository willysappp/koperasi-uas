<?php
/**
 * Memproses simpan dan hapus produk pinjaman.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_login();
csrf_cek();

$aksi = $_POST['aksi'] ?? '';
$id   = (int) ($_POST['id'] ?? 0);
wajib_izin($aksi === 'hapus' ? 'produk.hapus' : ($id > 0 ? 'produk.ubah' : 'produk.tambah'));

if ($aksi === 'hapus') {
    db()->prepare('DELETE FROM produk_pinjaman WHERE id_produk = ?')->execute([$id]); // pinjaman lama tetap, id_produk jadi NULL
    catat_log('produk.hapus', "Produk #$id");
    flash_set('success', 'Produk dihapus. Pinjaman lama tetap tersimpan.');
    redirect('master/produk/index.php');
}
if ($aksi !== 'simpan') {
    redirect('master/produk/index.php');
}

$in = ['nama_produk' => trim($_POST['nama_produk'] ?? ''), 'bunga_persen' => $_POST['bunga_persen'] ?? '',
    'tenor_maks' => $_POST['tenor_maks'] ?? '', 'plafon_maks' => $_POST['plafon_maks'] ?? '', 'aktif' => !empty($_POST['aktif']) ? 1 : 0];
$balik = 'master/produk/form.php' . ($id ? '?id=' . $id : '');

$galat = [];
if ($in['nama_produk'] === '')                                                    { $galat[] = 'Nama produk wajib diisi.'; }
if (!is_numeric($in['bunga_persen']) || $in['bunga_persen'] < 0 || $in['bunga_persen'] > 100) { $galat[] = 'Bunga harus 0 sampai 100 persen.'; }
if (!ctype_digit((string) $in['tenor_maks']) || (int) $in['tenor_maks'] < 1 || (int) $in['tenor_maks'] > 120) { $galat[] = 'Tenor maksimal 1 sampai 120 bulan.'; }
if (!is_numeric($in['plafon_maks']) || $in['plafon_maks'] <= 0)                   { $galat[] = 'Plafon harus lebih dari 0.'; }
if ($galat) {
    old_simpan($in);
    flash_set('danger', implode(' ', $galat));
    redirect($balik);
}

if ($id > 0) {
    db()->prepare('UPDATE produk_pinjaman SET nama_produk=?, bunga_persen=?, tenor_maks=?, plafon_maks=?, aktif=? WHERE id_produk=?')
        ->execute([$in['nama_produk'], $in['bunga_persen'], (int) $in['tenor_maks'], $in['plafon_maks'], $in['aktif'], $id]);
    catat_log('produk.ubah', $in['nama_produk']);
    flash_set('success', 'Produk diperbarui.');
} else {
    db()->prepare('INSERT INTO produk_pinjaman (nama_produk, bunga_persen, tenor_maks, plafon_maks, aktif) VALUES (?,?,?,?,?)')
        ->execute([$in['nama_produk'], $in['bunga_persen'], (int) $in['tenor_maks'], $in['plafon_maks'], $in['aktif']]);
    catat_log('produk.tambah', $in['nama_produk']);
    flash_set('success', 'Produk ditambahkan.');
}
redirect('master/produk/index.php');
