-- ============================================================
-- Migrasi data dari database Praktek 1 (koperasi_sejahtera_mandiri) ke koperasi_uas
-- Syarat : kedua database ada di server MySQL yang sama dan koperasi_uas.sql sudah diimpor.
-- Isi    : memindahkan anggota, simpanan, pinjaman, angsuran. DATA DEMO di koperasi_uas
--          (anggota, simpanan, pinjaman, angsuran, dan akun anggota) DIHAPUS lebih dulu.
--          Akun petugas dan role/hak akses tetap. Petugas lama dipetakan lewat username;
--          bila username tidak ada di koperasi_uas, transaksinya dicatat atas nama akun 'kasir'.
-- Catatan: password lama (SHA2) tidak dipakai. Login memakai akun di koperasi_uas.
-- ============================================================
USE koperasi_uas;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE angsuran;
TRUNCATE pinjaman;
TRUNCATE simpanan;
DELETE FROM `user` WHERE id_anggota IS NOT NULL;
DELETE FROM anggota;
SET FOREIGN_KEY_CHECKS = 1;

-- Peta id petugas lama -> id petugas baru (berdasarkan username)
DROP TEMPORARY TABLE IF EXISTS peta_user;
CREATE TEMPORARY TABLE peta_user AS
  SELECT lama.id_user AS id_lama,
         COALESCE(baru.id_user, (SELECT id_user FROM `user` WHERE username = 'kasir')) AS id_baru
  FROM koperasi_sejahtera_mandiri.`user` lama
  LEFT JOIN `user` baru ON baru.username = lama.username;

INSERT INTO anggota (id_anggota, nama_lengkap, NIK, alamat, nomor_tlp, total_saldo, tgl_daftar)
  SELECT id_anggota, nama_lengkap, NIK, alamat, nomor_tlp, total_saldo, tgl_daftar
  FROM koperasi_sejahtera_mandiri.anggota;

INSERT INTO simpanan (id_simpanan, id_anggota, id_user, tgl_simpanan, jenis_simpanan, nominal_simpanan, keterangan)
  SELECT s.id_simpanan, s.id_anggota, m.id_baru, s.tgl_simpanan, s.jenis_simpanan, s.nominal_simpanan, s.keterangan
  FROM koperasi_sejahtera_mandiri.simpanan s JOIN peta_user m ON m.id_lama = s.id_user;

INSERT INTO pinjaman (id_pinjaman, id_anggota, id_user, id_produk, tgl_pinjaman, nominal_pinjaman, bunga_persen, tenor_bulan,
                      total_tagihan, sisa_tagihan, status, catatan_keputusan)
  SELECT p.id_pinjaman, p.id_anggota, m.id_baru, NULL, p.tgl_pinjaman, p.nominal_pinjaman, p.bunga_persen, p.tenor_bulan,
         p.total_tagihan, p.sisa_tagihan, p.status, 'Dimigrasi dari Praktek 1'
  FROM koperasi_sejahtera_mandiri.pinjaman p JOIN peta_user m ON m.id_lama = p.id_user;

INSERT INTO angsuran (id_angsuran, id_pinjaman, id_user, tanggal_bayar, angsuran_ke, jumlah_bayar)
  SELECT a.id_angsuran, a.id_pinjaman, m.id_baru, a.tanggal_bayar, a.angsuran_ke, a.jumlah_bayar
  FROM koperasi_sejahtera_mandiri.angsuran a JOIN peta_user m ON m.id_lama = a.id_user;

INSERT INTO log_aktivitas (id_user, aksi, detail, ip)
  VALUES ((SELECT id_user FROM `user` WHERE username = 'admin'), 'sistem.migrasi', 'Data Praktek 1 dimigrasi', '-');

-- Pemeriksaan: jumlah baris harus sama dengan database lama
SELECT 'anggota'  AS tabel, (SELECT COUNT(*) FROM koperasi_sejahtera_mandiri.anggota)  AS lama, (SELECT COUNT(*) FROM anggota)  AS baru
UNION ALL SELECT 'simpanan', (SELECT COUNT(*) FROM koperasi_sejahtera_mandiri.simpanan), (SELECT COUNT(*) FROM simpanan)
UNION ALL SELECT 'pinjaman', (SELECT COUNT(*) FROM koperasi_sejahtera_mandiri.pinjaman), (SELECT COUNT(*) FROM pinjaman)
UNION ALL SELECT 'angsuran', (SELECT COUNT(*) FROM koperasi_sejahtera_mandiri.angsuran), (SELECT COUNT(*) FROM angsuran);
