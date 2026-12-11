# Koperasi Simpan Pinjam "Sejahtera Mandiri" (UAS Pemrograman 2)

Aplikasi web PHP 8 + MySQL (InnoDB) + Bootstrap 5, dengan 4 role dan RBAC yang bisa diatur dari aplikasi.
Dokumentasi lengkap (deskripsi, struktur database, akun demo, tampilan): `docs/Dokumentasi_Koperasi_Sejahtera_Mandiri.docx`.

## Role dan akun demo
| Role | Username | Password |
|---|---|---|
| Admin | admin | admin123 |
| Manajer | manajer | manajer123 |
| Kasir | kasir | kasir123 |
| Anggota | budi / siti | anggota123 |

## Pasang di komputer sendiri (XAMPP / Laragon)
1. Salin folder ini ke `htdocs` (atau `www`).
2. phpMyAdmin > tab **Import** > pilih `database/koperasi_uas.sql` (membuat database `koperasi_uas` beserta data demo).
3. Buka `http://localhost/koperasi_uas/`. Pengaturan database bawaan: host 127.0.0.1, user `root`, password kosong.
   Bila berbeda, salin `config/local.example.php` menjadi `config/local.php` dan isi.

## Pasang di hosting
1. Buat database + user di panel hosting, impor `database/koperasi_uas.sql` (hapus 2 baris `CREATE DATABASE`/`USE` di atas file bila tidak diizinkan).
2. Unggah semua file ke folder subdomain.
3. Salin `config/local.example.php` menjadi `config/local.php`, isi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
4. Buka alamat subdomain, login, ganti password. Aktifkan HTTPS dari panel hosting.

Tidak ada trigger, stored procedure, maupun function. Semua pustaka tampilan ada di `assets/vendor` (tidak butuh CDN).

## Migrasi dari database Praktek 1
Bila ingin membawa data dari `koperasi_sejahtera_mandiri`: impor `koperasi_uas.sql` dulu, lalu `database/migrasi_dari_praktek1.sql`.
Skrip itu menghapus data demo di koperasi_uas lebih dulu.

## Pengujian
```
php tests/test_algoritma.php                      # 27 uji fungsi
APP=http://localhost/koperasi_uas bash tests/uji_rbac_http.sh   # 116 uji RBAC dan alur bisnis
php docs/generate_docs.php                        # buat ulang docs/API.md
```
Uji RBAC mengubah data demo; impor ulang `koperasi_uas.sql` sesudahnya.

## Struktur
```
config/ includes/ auth/ dashboard/ master/{anggota,user,role,produk}/ transaksi/{simpanan,pinjaman,angsuran}/
portal/ laporan/ log/ profil/ database/ tests/ docs/ assets/
```
