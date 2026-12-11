<?php
/**
 * Uji otomatis untuk fungsi algoritma dan fungsi bantu (tanpa basis data).
 *
 * Jalankan dari folder proyek:  php tests/test_algoritma.php
 * Keluar dengan kode 1 bila ada uji yang gagal.
 */
define('BASE_URL', '');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/algoritma.php';

$lulus = 0;
$gagal = 0;

/**
 * Membandingkan nilai yang diharapkan dengan hasil, mencetak LULUS/GAGAL.
 */
function uji(string $nama, $harapan, $hasil): void
{
    global $lulus, $gagal;
    $ok = $harapan === $hasil;
    $ok ? $lulus++ : $gagal++;
    printf("[%s] %s%s\n", $ok ? 'LULUS' : 'GAGAL', $nama,
        $ok ? '' : '  (harapan: ' . json_encode($harapan) . ', hasil: ' . json_encode($hasil) . ')');
}

// --- hitung_total_tagihan ---
uji('total tagihan 3.000.000, 12%/thn, 6 bln = 3.180.000', 3180000.0, hitung_total_tagihan(3000000, 12, 6));
uji('total tagihan bunga 0% = pokok', 1000000.0, hitung_total_tagihan(1000000, 0, 12));
uji('total tagihan 1.200.000, 12%, 3 bln = 1.236.000', 1236000.0, hitung_total_tagihan(1200000, 12, 3));

// --- hitung_angsuran_bulanan ---
uji('angsuran 3.180.000 / 6 = 530.000', 530000.0, hitung_angsuran_bulanan(3180000, 6));
uji('angsuran dengan tenor 0 aman (0)', 0.0, hitung_angsuran_bulanan(1000, 0));

// --- buat_jadwal_angsuran ---
$j = buat_jadwal_angsuran(1000, 3, '2026-01-31');
uji('jadwal punya 3 baris', 3, count($j));
uji('jumlah semua angsuran = total (selisih pembulatan di angsuran terakhir)', 1000.0,
    round(array_sum(array_column($j, 'jumlah')), 2));
uji('sisa setelah angsuran terakhir = 0', 0.0, $j[2]['sisa']);
uji('angsuran terakhir menyerap pembulatan (333,34)', 333.34, $j[2]['jumlah']);
uji('jadwal tenor 0 kosong', [], buat_jadwal_angsuran(1000, 0, '2026-01-01'));
// Invarian: sisa pada baris k = total - jumlah angsuran 1..k
$invarian = true;
$kum = 0.0;
foreach ($j as $b) { $kum = round($kum + $b['jumlah'], 2); if (round(1000 - $kum, 2) !== $b['sisa']) { $invarian = false; } }
uji('invarian sisa = total - angsuran terbayar berlaku di tiap baris', true, $invarian);

// --- urutkan_data (insertion sort) ---
$data = [['v' => 5], ['v' => 1], ['v' => 4], ['v' => 2], ['v' => 3]];
uji('urut naik',  [1, 2, 3, 4, 5], array_column(urutkan_data($data, 'v'), 'v'));
uji('urut turun', [5, 4, 3, 2, 1], array_column(urutkan_data($data, 'v', true), 'v'));
uji('urut data kosong', [], urutkan_data([], 'v'));
uji('urut satu elemen', [['v' => 9]], urutkan_data([['v' => 9]], 'v'));
uji('urut data duplikat', [1, 1, 2], array_column(urutkan_data([['v' => 2], ['v' => 1], ['v' => 1]], 'v'), 'v'));

// --- cari_biner ---
$t = [['id' => 2], ['id' => 4], ['id' => 6], ['id' => 8], ['id' => 10]];
uji('cari 8 ada di indeks 3', 3, cari_biner($t, 'id', 8));
uji('cari elemen pertama', 0, cari_biner($t, 'id', 2));
uji('cari elemen terakhir', 4, cari_biner($t, 'id', 10));
uji('cari 7 tidak ada (-1)', -1, cari_biner($t, 'id', 7));
uji('cari di array kosong (-1)', -1, cari_biner([], 'id', 1));

// --- fungsi bantu ---
uji('rupiah(1500000)', 'Rp 1.500.000', rupiah(1500000));
uji('tanggal(2026-01-05)', '5 Januari 2026', tanggal('2026-01-05'));
uji('tanggal null', '-', tanggal(null));
uji('tanggal_valid 2026-02-30 salah', false, tanggal_valid('2026-02-30'));
uji('tanggal_valid 2026-02-28 benar', true, tanggal_valid('2026-02-28'));
uji('e() meng-escape tag', '&lt;b&gt;', e('<b>'));

printf("\nHasil: %d lulus, %d gagal\n", $lulus, $gagal);
exit($gagal > 0 ? 1 : 0);
