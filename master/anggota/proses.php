<?php
/**
 * Memproses simpan (tambah/ubah) dan hapus anggota.
 */
require_once __DIR__ . '/../../includes/init.php';
wajib_login();
csrf_cek();

$aksi = $_POST['aksi'] ?? '';
$id   = (int) ($_POST['id'] ?? 0);
wajib_izin($aksi === 'hapus' ? 'anggota.hapus' : ($id > 0 ? 'anggota.ubah' : 'anggota.tambah'));

if ($aksi === 'hapus') {
    try {
        $st = db()->prepare('DELETE FROM anggota WHERE id_anggota = ?');
        $st->execute([$id]);
        catat_log('anggota.hapus', "Anggota #$id");
        flash_set('success', 'Anggota dihapus.');
    } catch (PDOException $ex) {
        // 23000 = pelanggaran foreign key: anggota masih punya simpanan/pinjaman.
        $pesan = $ex->getCode() === '23000'
            ? 'Anggota tidak bisa dihapus karena masih terhubung dengan simpanan, pinjaman, atau akun pengguna.'
            : 'Anggota gagal dihapus.';
        flash_set('danger', $pesan);
    }
    redirect('master/anggota/index.php');
}

if ($aksi !== 'simpan') {
    redirect('master/anggota/index.php');
}

$data = [
    'nama_lengkap' => trim($_POST['nama_lengkap'] ?? ''),
    'NIK'          => trim($_POST['NIK'] ?? ''),
    'alamat'       => trim($_POST['alamat'] ?? ''),
    'nomor_tlp'    => trim($_POST['nomor_tlp'] ?? ''),
    'tgl_daftar'   => trim($_POST['tgl_daftar'] ?? ''),
];
$balik = 'master/anggota/form.php' . ($id ? '?id=' . $id : '');

// Validasi di sisi server.
$galat = [];
if ($data['nama_lengkap'] === '')                      { $galat[] = 'Nama lengkap wajib diisi.'; }
if (!preg_match('/^\d{16}$/', $data['NIK']))           { $galat[] = 'NIK harus 16 digit angka.'; }
if ($data['nomor_tlp'] !== '' && !preg_match('/^\+?\d{8,14}$/', $data['nomor_tlp'])) {
    $galat[] = 'Nomor telepon tidak valid.';
}
if (!tanggal_valid($data['tgl_daftar']))               { $galat[] = 'Tanggal daftar tidak valid.'; }

if ($galat) {
    old_simpan($data);
    flash_set('danger', implode(' ', $galat));
    redirect($balik);
}

try {
    if ($id > 0) {
        $st = db()->prepare('UPDATE anggota SET nama_lengkap=?, NIK=?, alamat=?, nomor_tlp=?, tgl_daftar=? WHERE id_anggota=?');
        $st->execute([$data['nama_lengkap'], $data['NIK'], $data['alamat'], $data['nomor_tlp'], $data['tgl_daftar'], $id]);
        catat_log('anggota.ubah', "Anggota #$id {$data['nama_lengkap']}");
        flash_set('success', 'Data anggota diperbarui.');
    } else {
        $st = db()->prepare('INSERT INTO anggota (nama_lengkap, NIK, alamat, nomor_tlp, tgl_daftar) VALUES (?,?,?,?,?)');
        $st->execute([$data['nama_lengkap'], $data['NIK'], $data['alamat'], $data['nomor_tlp'], $data['tgl_daftar']]);
        catat_log('anggota.tambah', $data['nama_lengkap']);
        flash_set('success', 'Anggota baru ditambahkan.');
    }
} catch (PDOException $ex) {
    old_simpan($data);
    flash_set('danger', $ex->getCode() === '23000' ? 'NIK sudah terdaftar pada anggota lain.' : 'Data gagal disimpan.');
    redirect($balik);
}
redirect('master/anggota/index.php');
