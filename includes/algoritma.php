<?php
/**
 * Algoritma perhitungan koperasi dan teknik dasar algoritma umum.
 *
 * Berisi perhitungan bunga tetap, jadwal angsuran, pengurutan, dan pencarian.
 * Kompleksitas waktu dicantumkan pada tiap fungsi.
 *
 * @package KoperasiUAS
 */

/**
 * Menghitung total tagihan pinjaman berbunga tetap.
 *
 * Rumus: nominal + (nominal x bunga%/100 x tenor/12), bunga dihitung per tahun.
 * Hasil sama dengan fungsi SQL fn_hitung_total_tagihan.
 * Kompleksitas: O(1).
 *
 * @param float $nominal Pokok pinjaman.
 * @param float $bunga   Bunga tetap per tahun dalam persen.
 * @param int   $tenor   Lama pinjaman dalam bulan.
 * @return float Total tagihan, dibulatkan 2 desimal.
 */
function hitung_total_tagihan(float $nominal, float $bunga, int $tenor): float
{
    return round($nominal + ($nominal * $bunga / 100 * $tenor / 12), 2);
}

/**
 * Menghitung angsuran per bulan (total tagihan dibagi tenor).
 *
 * Kompleksitas: O(1).
 *
 * @param float $total Total tagihan.
 * @param int   $tenor Tenor dalam bulan (harus lebih dari 0).
 * @return float Angsuran per bulan, dibulatkan 2 desimal. 0 bila tenor tidak valid.
 */
function hitung_angsuran_bulanan(float $total, int $tenor): float
{
    return $tenor > 0 ? round($total / $tenor, 2) : 0.0;
}

/**
 * Membuat jadwal angsuran bulanan sampai lunas.
 *
 * Angsuran terakhir menyerap selisih pembulatan sehingga jumlah seluruh
 * angsuran tepat sama dengan total tagihan.
 *
 * Varian  : (tenor - k) turun 1 pada tiap putaran sampai 0, sehingga loop pasti berhenti.
 * Invarian: sebelum putaran ke-k, sisa = total - (jumlah angsuran 1..k-1)
 *           dan jadwal memuat tepat k-1 baris.
 * Kompleksitas: waktu O(tenor), memori O(tenor).
 *
 * @param float  $total    Total tagihan.
 * @param int    $tenor    Tenor dalam bulan.
 * @param string $tglMulai Tanggal pinjaman (Y-m-d). Jatuh tempo ke-k = tglMulai + k bulan.
 * @return array<int,array{ke:int,jatuh_tempo:string,jumlah:float,sisa:float}> Jadwal angsuran.
 */
function buat_jadwal_angsuran(float $total, int $tenor, string $tglMulai): array
{
    $jadwal = [];
    if ($tenor <= 0) {
        return $jadwal;
    }
    $per  = hitung_angsuran_bulanan($total, $tenor);
    $sisa = $total;

    for ($k = 1; $k <= $tenor; $k++) {
        $bayar = ($k === $tenor) ? $sisa : $per;
        $sisa  = round($sisa - $bayar, 2);
        $jadwal[] = [
            'ke'          => $k,
            'jatuh_tempo' => (new DateTime($tglMulai))->modify("+$k month")->format('Y-m-d'),
            'jumlah'      => $bayar,
            'sisa'        => $sisa,
        ];
    }
    return $jadwal;
}

/**
 * Mengurutkan array asosiatif berdasarkan satu kunci dengan insertion sort.
 *
 * Varian  : indeks elemen yang diproses bertambah 1 tiap putaran luar sampai mencapai n.
 * Invarian: sebelum memproses elemen ke-i, elemen 0..i-1 sudah terurut.
 * Kompleksitas: terburuk dan rata-rata O(n^2), terbaik O(n) (data sudah terurut).
 * Cukup untuk daftar kecil seperti peringkat anggota; untuk data besar urutkan di SQL.
 *
 * @param array  $data    Daftar baris (array asosiatif).
 * @param string $kunci   Nama kolom pengurut (nilai numerik).
 * @param bool   $menurun True untuk urutan besar ke kecil.
 * @return array Daftar baru yang sudah terurut.
 */
function urutkan_data(array $data, string $kunci, bool $menurun = false): array
{
    $data = array_values($data);
    $n = count($data);

    for ($i = 1; $i < $n; $i++) {
        $x = $data[$i];
        $j = $i - 1;
        while ($j >= 0 && ($menurun ? $data[$j][$kunci] < $x[$kunci] : $data[$j][$kunci] > $x[$kunci])) {
            $data[$j + 1] = $data[$j];
            $j--;
        }
        $data[$j + 1] = $x;
    }
    return $data;
}

/**
 * Mencari nilai pada array yang sudah terurut naik dengan pencarian biner.
 *
 * Varian  : rentang pencarian (kanan - kiri) menyusut setengahnya tiap putaran.
 * Invarian: bila nilai ada, ia berada di dalam rentang [kiri, kanan].
 * Kompleksitas: O(log n).
 *
 * @param array  $terurut Daftar baris terurut naik menurut $kunci.
 * @param string $kunci   Nama kolom yang dicari.
 * @param mixed  $nilai   Nilai yang dicari.
 * @return int Indeks baris yang cocok, atau -1 bila tidak ditemukan.
 */
function cari_biner(array $terurut, string $kunci, $nilai): int
{
    $kiri  = 0;
    $kanan = count($terurut) - 1;

    while ($kiri <= $kanan) {
        $tengah = intdiv($kiri + $kanan, 2);
        if ($terurut[$tengah][$kunci] == $nilai) {
            return $tengah;
        }
        if ($terurut[$tengah][$kunci] < $nilai) {
            $kiri = $tengah + 1;
        } else {
            $kanan = $tengah - 1;
        }
    }
    return -1;
}
