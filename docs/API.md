# Dokumentasi Fungsi (dibuat otomatis)

Dihasilkan oleh `docs/generate_docs.php` pada 2026-12-04 05:10.

## config/database.php

Koneksi basis data MySQL memakai PDO. Nilai bawaan cocok untuk XAMPP/Laragon. Di hosting, isi lewat config/local.php.

### `function db(): PDO`

Mengembalikan satu koneksi PDO yang dipakai bersama (singleton). Mode error memakai exception, hasil query array asosiatif, dan prepared statement asli (bukan emulasi) agar aman dari SQL injection.

- Mengembalikan: PDO Koneksi basis data aktif.

## includes/algoritma.php

Algoritma perhitungan koperasi dan teknik dasar algoritma umum. Berisi perhitungan bunga tetap, jadwal angsuran, pengurutan, dan pencarian. Kompleksitas waktu dicantumkan pada tiap fungsi.

### `function hitung_total_tagihan(float $nominal, float $bunga, int $tenor): float`

Menghitung total tagihan pinjaman berbunga tetap. Rumus: nominal + (nominal x bunga%/100 x tenor/12), bunga dihitung per tahun. Hasil sama dengan fungsi SQL fn_hitung_total_tagihan. Kompleksitas: O(1).

- Parameter: float $nominal Pokok pinjaman.
- Parameter: float $bunga   Bunga tetap per tahun dalam persen.
- Parameter: int   $tenor   Lama pinjaman dalam bulan.
- Mengembalikan: float Total tagihan, dibulatkan 2 desimal.

### `function hitung_angsuran_bulanan(float $total, int $tenor): float`

Menghitung angsuran per bulan (total tagihan dibagi tenor). Kompleksitas: O(1).

- Parameter: float $total Total tagihan.
- Parameter: int   $tenor Tenor dalam bulan (harus lebih dari 0).
- Mengembalikan: float Angsuran per bulan, dibulatkan 2 desimal. 0 bila tenor tidak valid.

### `function buat_jadwal_angsuran(float $total, int $tenor, string $tglMulai): array`

Membuat jadwal angsuran bulanan sampai lunas. Angsuran terakhir menyerap selisih pembulatan sehingga jumlah seluruh angsuran tepat sama dengan total tagihan. Varian  : (tenor - k) turun 1 pada tiap putaran sampai 0, sehingga loop pasti berhenti. Invarian: sebelum putaran ke-k, sisa = total - (jumlah angsuran 1..k-1) dan jadwal memuat tepat k-1 baris. Kompleksitas: waktu O(tenor), memori O(tenor).

- Parameter: float  $total    Total tagihan.
- Parameter: int    $tenor    Tenor dalam bulan.
- Parameter: string $tglMulai Tanggal pinjaman (Y-m-d). Jatuh tempo ke-k = tglMulai + k bulan.
- Mengembalikan: array<int,array{ke:int,jatuh_tempo:string,jumlah:float,sisa:float}> Jadwal angsuran.

### `function urutkan_data(array $data, string $kunci, bool $menurun = false): array`

Mengurutkan array asosiatif berdasarkan satu kunci dengan insertion sort. Varian  : indeks elemen yang diproses bertambah 1 tiap putaran luar sampai mencapai n. Invarian: sebelum memproses elemen ke-i, elemen 0..i-1 sudah terurut. Kompleksitas: terburuk dan rata-rata O(n^2), terbaik O(n) (data sudah terurut). Cukup untuk daftar kecil seperti peringkat anggota; untuk data besar urutkan di SQL.

- Parameter: array  $data    Daftar baris (array asosiatif).
- Parameter: string $kunci   Nama kolom pengurut (nilai numerik).
- Parameter: bool   $menurun True untuk urutan besar ke kecil.
- Mengembalikan: array Daftar baru yang sudah terurut.

### `function cari_biner(array $terurut, string $kunci, $nilai): int`

Mencari nilai pada array yang sudah terurut naik dengan pencarian biner. Varian  : rentang pencarian (kanan - kiri) menyusut setengahnya tiap putaran. Invarian: bila nilai ada, ia berada di dalam rentang [kiri, kanan]. Kompleksitas: O(log n).

- Parameter: array  $terurut Daftar baris terurut naik menurut $kunci.
- Parameter: string $kunci   Nama kolom yang dicari.
- Parameter: mixed  $nilai   Nilai yang dicari.
- Mengembalikan: int Indeks baris yang cocok, atau -1 bila tidak ditemukan.

## includes/auth.php

Autentikasi dan RBAC (Role Based Access Control). Setiap request, data pengguna dan hak aksesnya dibaca ulang dari basis data, sehingga perubahan role atau hak akses oleh Admin langsung berlaku tanpa menunggu pengguna login ulang.

### `function pengguna_login(): ?array`

Mengambil data pengguna yang sedang login beserta rolenya. Bila akun sudah dihapus atau dinonaktifkan, session dibersihkan dan null dikembalikan.

- Mengembalikan: array|null Baris pengguna (id_user, nama_lengkap, username, id_role, id_anggota, role_kode, nama_role) atau null.

### `function sudah_login(): bool`

Memeriksa apakah ada pengguna yang login (dan akunnya masih aktif).

- Mengembalikan: bool True bila sudah login.

### `function izin_saya(): array`

Daftar kode hak akses milik role pengguna saat ini.

- Mengembalikan: array<string,int> Kode hak akses sebagai kunci (untuk pencarian cepat).

### `function bisa(string $kode): bool`

Memeriksa apakah pengguna punya hak akses tertentu.

- Parameter: string $kode Kode hak akses, contoh "simpanan.tambah".
- Mengembalikan: bool True bila diizinkan.

### `function wajib_login(): void`

Memproteksi halaman: wajib login.

- Mengembalikan: void

### `function wajib_izin(string $kode): void`

Memproteksi halaman dengan hak akses. Tanpa login diarahkan ke login; login tetapi tanpa izin mendapat halaman 403.

- Parameter: string $kode Kode hak akses yang dibutuhkan.
- Mengembalikan: void

### `function tolak_akses(): void`

Menampilkan halaman 403 (akses ditolak) lalu menghentikan skrip.

- Mengembalikan: void

### `function halaman_awal(): string`

Halaman awal setelah login, sesuai hak akses.

- Mengembalikan: string Path relatif terhadap BASE_URL.

### `function user_aktif(): array`

Data ringkas pengguna yang login (dipakai di sidebar).

- Mengembalikan: array{id:int,nama:string,username:string,role:string,id_anggota:?int}

## includes/functions.php

Fungsi bantu umum: format, pesan, keamanan form, dan paginasi.

### `function e(?string $teks): string`

Meng-escape teks agar aman ditampilkan di HTML (mencegah XSS).

- Parameter: string|null $teks Teks mentah.
- Mengembalikan: string Teks yang sudah di-escape.

### `function rupiah($angka): string`

Memformat angka menjadi rupiah, contoh 1500000 menjadi "Rp 1.500.000".

- Parameter: float|int|string $angka Nilai uang.
- Mengembalikan: string Teks rupiah.

### `function tanggal(?string $tgl): string`

Memformat tanggal Y-m-d menjadi "5 Januari 2026".

- Parameter: string|null $tgl Tanggal format Y-m-d (atau null).
- Mengembalikan: string Tanggal dalam bahasa Indonesia, atau "-" bila kosong.

### `function redirect(string $path): void`

Mengalihkan ke halaman lain di dalam aplikasi lalu menghentikan skrip.

- Parameter: string $path Path relatif terhadap BASE_URL, contoh "dashboard/index.php".
- Mengembalikan: void

### `function flash_set(string $tipe, string $pesan): void`

Menyimpan pesan sekali-tampil (flash) di session.

- Parameter: string $tipe  success, danger, warning, atau info.
- Parameter: string $pesan Isi pesan.
- Mengembalikan: void

### `function flash_tampil(): void`

Menampilkan pesan flash (bila ada) lalu menghapusnya.

- Mengembalikan: void

### `function csrf_token(): string`

Membuat (atau mengambil) token CSRF untuk session ini.

- Mengembalikan: string Token acak.

### `function csrf_field(): string`

Menghasilkan input hidden berisi token CSRF untuk dipasang di form.

- Mengembalikan: string Tag input HTML.

### `function csrf_cek(): void`

Memvalidasi token CSRF pada request POST. Bila tidak cocok, hentikan skrip.

- Mengembalikan: void

### `function old_simpan(array $data): void`

Menyimpan input form ke session agar bisa ditampilkan lagi saat validasi gagal.

- Parameter: array $data Data input (biasanya $_POST).
- Mengembalikan: void

### `function old(string $kunci, $default = ''): string`

Mengambil nilai input lama (bila ada), jika tidak pakai nilai bawaan.

- Parameter: string $kunci   Nama field.
- Parameter: mixed  $default Nilai bawaan.
- Mengembalikan: string Nilai yang sudah di-escape.

### `function old_bersihkan(): void`

Menghapus input lama dari session (panggil setelah form selesai dirender).

- Mengembalikan: void

### `function pesan_db(Throwable $ex): string`

Mengambil pesan yang ramah dari exception basis data. Pesan dari SIGNAL pada stored procedure (kode 1644) dikembalikan apa adanya, kesalahan lain diganti pesan umum agar detail teknis tidak bocor.

- Parameter: Throwable $ex Exception yang tertangkap.
- Mengembalikan: string Pesan untuk pengguna.

### `function paginasi(int $total, int $perHal, int $hal, string $params = ''): string`

Membuat navigasi halaman (paginasi) Bootstrap.

- Parameter: int    $total  Jumlah seluruh baris.
- Parameter: int    $perHal Baris per halaman.
- Parameter: int    $hal    Halaman aktif (mulai 1).
- Parameter: string $params Query string tambahan tanpa "hal", contoh "q=budi&jenis=Wajib".
- Mengembalikan: string HTML navigasi, kosong bila hanya satu halaman.

### `function tanggal_valid(string $tgl): bool`

Memeriksa string tanggal berformat Y-m-d yang valid.

- Parameter: string $tgl Teks tanggal.
- Mengembalikan: bool True bila valid.

### `function pesan_galat(Throwable $ex): string`

Mengambil pesan untuk pengguna dari exception apa pun. GalatBisnis ditampilkan apa adanya; exception lain diganti pesan umum supaya detail teknis tidak bocor.

- Parameter: Throwable $ex Exception yang tertangkap.
- Mengembalikan: string Pesan untuk pengguna.

### `function catat_log(string $aksi, string $detail = '', ?int $idUser = null): void`

Mencatat aktivitas ke tabel log_aktivitas. Kegagalan mencatat log tidak boleh menggagalkan proses utama, jadi error diabaikan.

- Parameter: string   $aksi   Kode aksi, contoh "simpanan.tambah".
- Parameter: string   $detail Keterangan singkat.
- Parameter: int|null $idUser Id pengguna; bila null dipakai pengguna yang sedang login.
- Mengembalikan: void

### `function badge_status(string $status): string`

Membuat label status pinjaman berwarna.

- Parameter: string $status Diajukan, Ditolak, Berjalan, atau Lunas.
- Mengembalikan: string HTML badge.

### `function no_pinjaman($id): string`

Format nomor pinjaman, contoh 7 menjadi "P0007".

- Parameter: int|string $id Id pinjaman.
- Mengembalikan: string Nomor pinjaman.

### `function potong_teks(string $teks, int $maks): string`

Memotong teks sampai panjang tertentu (aman untuk UTF-8, tidak bergantung ekstensi mbstring).

- Parameter: string $teks  Teks asal.
- Parameter: int    $maks  Jumlah karakter maksimal.
- Mengembalikan: string Teks yang sudah dipotong.

## includes/layanan.php

Lapisan layanan (logika bisnis) koperasi. Semua perubahan saldo, tagihan, dan status dilakukan di sini, di dalam transaksi basis data (BEGIN, COMMIT, ROLLBACK), bukan lewat trigger, agar aplikasi bisa dipasang di hosting yang tidak mengizinkan trigger atau stored procedure. Aturan yang dilanggar melempar GalatBisnis.

### `function dalam_transaksi(callable $fn)`

Menjalankan sebuah fungsi di dalam transaksi basis data. Bila fungsi selesai tanpa error maka COMMIT; bila melempar exception maka ROLLBACK lalu exception dilempar ulang.

- Parameter: callable $fn Fungsi yang menerima objek PDO dan boleh mengembalikan nilai.
- Mengembalikan: mixed Nilai kembalian $fn.

### `function desimal(float $angka): string`

Mengubah angka menjadi teks desimal dua digit untuk kolom DECIMAL(15,2).

- Parameter: float $angka Nilai uang.
- Mengembalikan: string Contoh "1234.50".

### `function layanan_simpan_simpanan(int $idAnggota, int $idUser, string $tgl, string $jenis, float $nominal, string $ket): void`

Mencatat simpanan dan menambah saldo anggota (BR-03).

- Parameter: int    $idAnggota Id anggota penyetor.
- Parameter: int    $idUser    Id pengguna yang mencatat.
- Parameter: string $tgl       Tanggal Y-m-d.
- Parameter: string $jenis     Pokok, Wajib, atau Sukarela.
- Parameter: float  $nominal   Nominal setoran (> 0).
- Parameter: string $ket       Keterangan.
- Mengembalikan: void

### `function layanan_ajukan_pinjaman(int $idAnggota, int $idUser, int $idProduk, string $tgl, float $nominal, int $tenor): int`

Mengajukan pinjaman dengan status Diajukan (BR-04). Bunga diambil dari produk pinjaman. Total tagihan dihitung dengan hitung_total_tagihan() dan sisa tagihan diisi sama dengan total.

- Parameter: int    $idAnggota Id anggota peminjam.
- Parameter: int    $idUser    Id pengguna yang menginput.
- Parameter: int    $idProduk  Id produk pinjaman.
- Parameter: string $tgl       Tanggal pengajuan Y-m-d.
- Parameter: float  $nominal   Nominal pinjaman.
- Parameter: int    $tenor     Tenor dalam bulan.
- Mengembalikan: int Id pinjaman baru.

### `function layanan_putuskan_pinjaman(int $idPinjaman, bool $setuju, int $idUser, string $catatan): void`

Menyetujui atau menolak pinjaman yang berstatus Diajukan.

- Parameter: int    $idPinjaman Id pinjaman.
- Parameter: bool   $setuju     True = Berjalan, false = Ditolak.
- Parameter: int    $idUser     Id pengambil keputusan.
- Parameter: string $catatan    Catatan keputusan.
- Mengembalikan: void

### `function layanan_bayar_angsuran(int $idPinjaman, int $idUser, string $tgl, float $jumlah): array`

Mencatat pembayaran angsuran dan memperbarui sisa tagihan serta status (BR-05). Baris pinjaman dikunci (SELECT ... FOR UPDATE) agar dua pembayaran bersamaan tidak saling menimpa. Bila sisa mencapai 0 status menjadi Lunas.

- Parameter: int    $idPinjaman Id pinjaman yang dibayar.
- Parameter: int    $idUser     Id pengguna yang mencatat.
- Parameter: string $tgl        Tanggal bayar Y-m-d.
- Parameter: float  $jumlah     Jumlah bayar (> 0 dan tidak melebihi sisa tagihan).
- Mengembalikan: array{status:string,sisa:float} Status dan sisa tagihan sesudah pembayaran.

### `function anggota_saya(): ?array`

Mengambil data anggota milik pengguna yang login (untuk portal anggota).

- Mengembalikan: array|null Baris anggota, atau null bila akun tidak terkait anggota.
