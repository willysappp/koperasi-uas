-- ============================================================
-- Database  : koperasi_uas
-- Aplikasi  : Sistem Informasi Koperasi Simpan Pinjam "Sejahtera Mandiri" (UAS Pemrograman 2)
-- Engine    : MySQL 5.7+ / MariaDB 10.3+ (InnoDB, utf8mb4)
-- Catatan   : tanpa trigger / stored procedure / function, supaya bisa diimpor di hosting
--             bersama. Seluruh logika bisnis (saldo, tagihan, status) ada di PHP (includes/layanan.php).
-- Import    : phpMyAdmin > pilih database > tab Import > pilih file ini.
--             Di hosting, buat database kosong dulu lalu hapus 2 baris CREATE DATABASE/USE di bawah
--             bila host tidak mengizinkan.
-- ============================================================

CREATE DATABASE IF NOT EXISTS koperasi_uas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE koperasi_uas;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS log_aktivitas, angsuran, pinjaman, simpanan, produk_pinjaman,
                     `user`, role_permission, permission, role, anggota;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. RBAC: role, permission, role_permission
-- ------------------------------------------------------------
CREATE TABLE role (
  id_role     INT AUTO_INCREMENT PRIMARY KEY,
  kode        VARCHAR(30)  NOT NULL UNIQUE,
  nama_role   VARCHAR(60)  NOT NULL,
  deskripsi   VARCHAR(255),
  bawaan      TINYINT(1)   NOT NULL DEFAULT 0       -- 1 = role bawaan sistem, tidak boleh dihapus
) ENGINE=InnoDB;

CREATE TABLE permission (
  id_permission INT AUTO_INCREMENT PRIMARY KEY,
  kode          VARCHAR(50)  NOT NULL UNIQUE,       -- contoh: simpanan.tambah
  nama          VARCHAR(100) NOT NULL,
  kelompok      VARCHAR(40)  NOT NULL
) ENGINE=InnoDB;

CREATE TABLE role_permission (
  id_role       INT NOT NULL,
  id_permission INT NOT NULL,
  PRIMARY KEY (id_role, id_permission),
  CONSTRAINT fk_rp_role FOREIGN KEY (id_role) REFERENCES role(id_role) ON DELETE CASCADE,
  CONSTRAINT fk_rp_perm FOREIGN KEY (id_permission) REFERENCES permission(id_permission) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. DATA INTI
-- ------------------------------------------------------------
CREATE TABLE anggota (
  id_anggota    INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap  VARCHAR(100) NOT NULL,
  NIK           CHAR(16)     NOT NULL UNIQUE,
  alamat        TEXT,
  nomor_tlp     VARCHAR(15),
  total_saldo   DECIMAL(15,2) NOT NULL DEFAULT 0,
  tgl_daftar    DATE         NOT NULL
) ENGINE=InnoDB;

CREATE TABLE `user` (
  id_user          INT AUTO_INCREMENT PRIMARY KEY,
  id_role          INT NOT NULL,
  id_anggota       INT NULL UNIQUE,                 -- terisi bila akun milik anggota (portal anggota)
  nama_lengkap     VARCHAR(100) NOT NULL,
  username         VARCHAR(50)  NOT NULL UNIQUE,
  password         VARCHAR(255) NOT NULL,           -- hash bcrypt
  aktif            TINYINT(1)   NOT NULL DEFAULT 1,
  gagal_login      INT          NOT NULL DEFAULT 0,
  terkunci_sampai  DATETIME NULL,
  INDEX idx_user_role (id_role),
  CONSTRAINT fk_user_role    FOREIGN KEY (id_role)    REFERENCES role(id_role),
  CONSTRAINT fk_user_anggota FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota)
) ENGINE=InnoDB;

CREATE TABLE produk_pinjaman (
  id_produk     INT AUTO_INCREMENT PRIMARY KEY,
  nama_produk   VARCHAR(80)   NOT NULL,
  bunga_persen  DECIMAL(5,2)  NOT NULL,             -- bunga tetap per tahun
  tenor_maks    INT           NOT NULL,             -- bulan
  plafon_maks   DECIMAL(15,2) NOT NULL,
  aktif         TINYINT(1)    NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. TRANSAKSI
-- ------------------------------------------------------------
CREATE TABLE simpanan (
  id_simpanan       INT AUTO_INCREMENT PRIMARY KEY,
  id_anggota        INT NOT NULL,
  id_user           INT NOT NULL,
  tgl_simpanan      DATE NOT NULL,
  jenis_simpanan    ENUM('Pokok','Wajib','Sukarela') NOT NULL,
  nominal_simpanan  DECIMAL(15,2) NOT NULL,
  keterangan        VARCHAR(255),
  INDEX idx_simpanan_anggota_tgl (id_anggota, tgl_simpanan),
  INDEX idx_simpanan_user (id_user),
  CONSTRAINT fk_simpanan_anggota FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota),
  CONSTRAINT fk_simpanan_user    FOREIGN KEY (id_user)    REFERENCES `user`(id_user)
) ENGINE=InnoDB;

CREATE TABLE pinjaman (
  id_pinjaman       INT AUTO_INCREMENT PRIMARY KEY,
  id_anggota        INT NOT NULL,
  id_user           INT NOT NULL,                   -- yang menginput pengajuan
  id_produk         INT NULL,
  tgl_pinjaman      DATE NOT NULL,
  nominal_pinjaman  DECIMAL(15,2) NOT NULL,
  bunga_persen      DECIMAL(5,2)  NOT NULL,
  tenor_bulan       INT NOT NULL,
  total_tagihan     DECIMAL(15,2) NOT NULL DEFAULT 0,
  sisa_tagihan      DECIMAL(15,2) NOT NULL DEFAULT 0,
  status            ENUM('Diajukan','Ditolak','Berjalan','Lunas') NOT NULL DEFAULT 'Diajukan',
  id_penyetuju      INT NULL,
  tgl_keputusan     DATETIME NULL,
  catatan_keputusan VARCHAR(255) NULL,
  INDEX idx_pinjaman_anggota (id_anggota),
  INDEX idx_pinjaman_status (status),
  CONSTRAINT fk_pinjaman_anggota   FOREIGN KEY (id_anggota)   REFERENCES anggota(id_anggota),
  CONSTRAINT fk_pinjaman_user      FOREIGN KEY (id_user)      REFERENCES `user`(id_user),
  CONSTRAINT fk_pinjaman_produk    FOREIGN KEY (id_produk)    REFERENCES produk_pinjaman(id_produk) ON DELETE SET NULL,
  CONSTRAINT fk_pinjaman_penyetuju FOREIGN KEY (id_penyetuju) REFERENCES `user`(id_user)
) ENGINE=InnoDB;

CREATE TABLE angsuran (
  id_angsuran    INT AUTO_INCREMENT PRIMARY KEY,
  id_pinjaman    INT NOT NULL,
  id_user        INT NOT NULL,
  tanggal_bayar  DATE NOT NULL,
  angsuran_ke    INT NOT NULL,
  jumlah_bayar   DECIMAL(15,2) NOT NULL,
  UNIQUE KEY uq_angsuran (id_pinjaman, angsuran_ke),
  INDEX idx_angsuran_user (id_user),
  CONSTRAINT fk_angsuran_pinjaman FOREIGN KEY (id_pinjaman) REFERENCES pinjaman(id_pinjaman),
  CONSTRAINT fk_angsuran_user     FOREIGN KEY (id_user)     REFERENCES `user`(id_user)
) ENGINE=InnoDB;

CREATE TABLE log_aktivitas (
  id_log    INT AUTO_INCREMENT PRIMARY KEY,
  id_user   INT NULL,
  aksi      VARCHAR(60)  NOT NULL,
  detail    VARCHAR(255),
  ip        VARCHAR(45),
  waktu     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_log_waktu (waktu),
  INDEX idx_log_user (id_user)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. DATA AWAL: role dan hak akses
-- ------------------------------------------------------------
INSERT INTO role (kode, nama_role, deskripsi, bawaan) VALUES
  ('admin',   'Admin',   'Mengelola pengguna, role, hak akses, dan data master', 1),
  ('manajer', 'Manajer', 'Ketua koperasi: menyetujui pinjaman dan melihat laporan', 1),
  ('kasir',   'Kasir',   'Mencatat simpanan, angsuran, dan pengajuan pinjaman', 1),
  ('anggota', 'Anggota', 'Melihat data sendiri dan mengajukan pinjaman lewat portal', 1);

INSERT INTO permission (kode, nama, kelompok) VALUES
  ('dashboard.lihat',  'Melihat dashboard',                'Dashboard'),
  ('anggota.lihat',    'Melihat data anggota',             'Data master'),
  ('anggota.tambah',   'Menambah anggota',                 'Data master'),
  ('anggota.ubah',     'Mengubah anggota',                 'Data master'),
  ('anggota.hapus',    'Menghapus anggota',                'Data master'),
  ('pengguna.lihat',   'Melihat pengguna',                 'Data master'),
  ('pengguna.tambah',  'Menambah pengguna',                'Data master'),
  ('pengguna.ubah',    'Mengubah pengguna',                'Data master'),
  ('pengguna.hapus',   'Menghapus pengguna',               'Data master'),
  ('produk.lihat',     'Melihat produk pinjaman',          'Data master'),
  ('produk.tambah',    'Menambah produk pinjaman',         'Data master'),
  ('produk.ubah',      'Mengubah produk pinjaman',         'Data master'),
  ('produk.hapus',     'Menghapus produk pinjaman',        'Data master'),
  ('role.lihat',       'Melihat role',                     'Pengelolaan RBAC'),
  ('role.tambah',      'Menambah role',                    'Pengelolaan RBAC'),
  ('role.ubah',        'Mengubah role',                    'Pengelolaan RBAC'),
  ('role.hapus',       'Menghapus role',                   'Pengelolaan RBAC'),
  ('role.akses',       'Mengatur hak akses role',          'Pengelolaan RBAC'),
  ('simpanan.lihat',   'Melihat transaksi simpanan',       'Transaksi'),
  ('simpanan.tambah',  'Mencatat simpanan',                'Transaksi'),
  ('pinjaman.lihat',   'Melihat pinjaman',                 'Transaksi'),
  ('pinjaman.ajukan',  'Mengajukan pinjaman (petugas)',    'Transaksi'),
  ('pinjaman.setujui', 'Menyetujui atau menolak pinjaman', 'Transaksi'),
  ('angsuran.lihat',   'Melihat angsuran',                 'Transaksi'),
  ('angsuran.bayar',   'Mencatat pembayaran angsuran',     'Transaksi'),
  ('laporan.lihat',    'Melihat laporan',                  'Laporan'),
  ('log.lihat',        'Melihat log aktivitas',            'Laporan'),
  ('portal.lihat',     'Membuka portal anggota',           'Portal anggota'),
  ('portal.ajukan',    'Mengajukan pinjaman sendiri',      'Portal anggota');

-- Admin
INSERT INTO role_permission (id_role, id_permission)
  SELECT r.id_role, p.id_permission FROM role r JOIN permission p
  WHERE r.kode = 'admin' AND p.kode IN ('dashboard.lihat',
    'anggota.lihat','anggota.tambah','anggota.ubah','anggota.hapus',
    'pengguna.lihat','pengguna.tambah','pengguna.ubah','pengguna.hapus',
    'produk.lihat','produk.tambah','produk.ubah','produk.hapus',
    'role.lihat','role.tambah','role.ubah','role.hapus','role.akses',
    'simpanan.lihat','pinjaman.lihat','angsuran.lihat','laporan.lihat','log.lihat');
-- Manajer
INSERT INTO role_permission (id_role, id_permission)
  SELECT r.id_role, p.id_permission FROM role r JOIN permission p
  WHERE r.kode = 'manajer' AND p.kode IN ('dashboard.lihat','anggota.lihat','produk.lihat',
    'simpanan.lihat','pinjaman.lihat','pinjaman.setujui','angsuran.lihat','laporan.lihat','log.lihat');
-- Kasir
INSERT INTO role_permission (id_role, id_permission)
  SELECT r.id_role, p.id_permission FROM role r JOIN permission p
  WHERE r.kode = 'kasir' AND p.kode IN ('dashboard.lihat','anggota.lihat','anggota.tambah','anggota.ubah',
    'produk.lihat','simpanan.lihat','simpanan.tambah','pinjaman.lihat','pinjaman.ajukan',
    'angsuran.lihat','angsuran.bayar','laporan.lihat');
-- Anggota
INSERT INTO role_permission (id_role, id_permission)
  SELECT r.id_role, p.id_permission FROM role r JOIN permission p
  WHERE r.kode = 'anggota' AND p.kode IN ('portal.lihat','portal.ajukan');

-- ------------------------------------------------------------
-- 5. DATA DEMO (password: lihat dokumentasi)
-- ------------------------------------------------------------
INSERT INTO produk_pinjaman (nama_produk, bunga_persen, tenor_maks, plafon_maks) VALUES
  ('Pinjaman Konsumtif', 12.00, 12, 10000000),
  ('Pinjaman Usaha',     10.00, 24, 50000000),
  ('Pinjaman Darurat',   15.00,  6,  3000000);

INSERT INTO anggota (nama_lengkap, NIK, alamat, nomor_tlp, tgl_daftar) VALUES
  ('Budi Santoso', '3674010101900001', 'Jl. Melati No. 5, Tangerang Selatan',   '081234567890', '2026-01-10'),
  ('Siti Aminah',  '3674010202920002', 'Jl. Kenanga No. 12, Tangerang Selatan', '081298765432', '2026-01-15'),
  ('Dewi Lestari', '3674010303940003', 'Jl. Mawar No. 3, Tangerang Selatan',    '081355556666', '2026-02-01');

INSERT INTO `user` (id_role, id_anggota, nama_lengkap, username, password) VALUES
  ((SELECT id_role FROM role WHERE kode='admin'),   NULL, 'Administrator Koperasi', 'admin',   '$2y$10$BAgnDAUad.TC2rnnXXaMoOvpHNEPMFhuo0EsRKHLQZs5wrH14hPfe'),
  ((SELECT id_role FROM role WHERE kode='manajer'), NULL, 'Hj. Ratna (Ketua)',      'manajer', '$2y$10$Epkj9LNdhBhES8bgOM5vLucFfhinXNdU/4kRVnlCtNW.hPfr.Ucju'),
  ((SELECT id_role FROM role WHERE kode='kasir'),   NULL, 'Andi Kasir',             'kasir',   '$2y$10$Sv22J1Rx0opoEyU3vKLKJOipo7drS6BmjLwTNBhvl/m9wi5TTlxUa'),
  ((SELECT id_role FROM role WHERE kode='anggota'), 1,    'Budi Santoso',           'budi',    '$2y$10$6mybd3ZMUM6PrwpI2NRIpuFSTFhvyJ0hz5HffJTGL6u4MuOdW20bq'),
  ((SELECT id_role FROM role WHERE kode='anggota'), 2,    'Siti Aminah',            'siti',    '$2y$10$6mybd3ZMUM6PrwpI2NRIpuFSTFhvyJ0hz5HffJTGL6u4MuOdW20bq');

-- Simpanan demo (saldo anggota disesuaikan manual karena tanpa trigger)
INSERT INTO simpanan (id_anggota, id_user, tgl_simpanan, jenis_simpanan, nominal_simpanan, keterangan) VALUES
  (1, 3, '2026-01-10', 'Pokok',    500000, 'Simpanan pokok awal'),
  (1, 3, '2026-02-10', 'Wajib',    100000, 'Simpanan wajib Februari'),
  (2, 3, '2026-01-15', 'Pokok',    500000, 'Simpanan pokok awal'),
  (2, 3, '2026-02-12', 'Sukarela', 250000, 'Setoran sukarela'),
  (3, 3, '2026-02-01', 'Pokok',    500000, 'Simpanan pokok awal');
UPDATE anggota a SET total_saldo = (SELECT COALESCE(SUM(nominal_simpanan),0) FROM simpanan s WHERE s.id_anggota = a.id_anggota);

-- Pinjaman demo: 1 berjalan (sudah 2 angsuran), 1 menunggu persetujuan
-- 3.000.000 + (3.000.000 x 12% x 6/12) = 3.180.000
INSERT INTO pinjaman (id_anggota, id_user, id_produk, tgl_pinjaman, nominal_pinjaman, bunga_persen, tenor_bulan,
                      total_tagihan, sisa_tagihan, status, id_penyetuju, tgl_keputusan, catatan_keputusan) VALUES
  (1, 3, 1, '2026-03-01', 3000000, 12.00, 6, 3180000, 2120000, 'Berjalan', 2, '2026-03-02 09:00:00', 'Disetujui'),
  (2, 3, 3, '2026-11-20', 1000000, 15.00, 4, 1050000, 1050000, 'Diajukan', NULL, NULL, NULL);

INSERT INTO angsuran (id_pinjaman, id_user, tanggal_bayar, angsuran_ke, jumlah_bayar) VALUES
  (1, 3, '2026-04-01', 1, 530000),
  (1, 3, '2026-05-01', 2, 530000);

INSERT INTO log_aktivitas (id_user, aksi, detail, ip) VALUES
  (1, 'sistem.instal', 'Data demo dimuat', '127.0.0.1');
