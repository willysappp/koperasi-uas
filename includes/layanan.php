<?php
/**
 * Lapisan layanan (logika bisnis) koperasi.
 *
 * Semua perubahan saldo, tagihan, dan status dilakukan di sini, di dalam
 * transaksi basis data (BEGIN, COMMIT, ROLLBACK), bukan lewat trigger, agar
 * aplikasi bisa dipasang di hosting yang tidak mengizinkan trigger atau
 * stored procedure. Aturan yang dilanggar melempar GalatBisnis.
 *
 * @package KoperasiUAS
 */

/**
 * Menjalankan sebuah fungsi di dalam transaksi basis data.
 *
 * Bila fungsi selesai tanpa error maka COMMIT; bila melempar exception maka
 * ROLLBACK lalu exception dilempar ulang.
 *
 * @param callable $fn Fungsi yang menerima objek PDO dan boleh mengembalikan nilai.
 * @return mixed Nilai kembalian $fn.
 * @throws Throwable Exception dari $fn setelah ROLLBACK.
 */
function dalam_transaksi(callable $fn)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $hasil = $fn($pdo);
        $pdo->commit();
        return $hasil;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Mengubah angka menjadi teks desimal dua digit untuk kolom DECIMAL(15,2).
 *
 * @param float $angka Nilai uang.
 * @return string Contoh "1234.50".
 */
function desimal(float $angka): string
{
    return number_format(round($angka, 2), 2, '.', '');
}

/**
 * Mencatat simpanan dan menambah saldo anggota (BR-03).
 *
 * @param int    $idAnggota Id anggota penyetor.
 * @param int    $idUser    Id pengguna yang mencatat.
 * @param string $tgl       Tanggal Y-m-d.
 * @param string $jenis     Pokok, Wajib, atau Sukarela.
 * @param float  $nominal   Nominal setoran (> 0).
 * @param string $ket       Keterangan.
 * @return void
 * @throws GalatBisnis Bila input tidak valid atau anggota tidak ada.
 */
function layanan_simpan_simpanan(int $idAnggota, int $idUser, string $tgl, string $jenis, float $nominal, string $ket): void
{
    if ($nominal <= 0)                                         { throw new GalatBisnis('Nominal simpanan harus lebih dari 0.'); }
    if (!in_array($jenis, ['Pokok', 'Wajib', 'Sukarela'], true)) { throw new GalatBisnis('Jenis simpanan tidak valid.'); }
    if (!tanggal_valid($tgl))                                  { throw new GalatBisnis('Tanggal tidak valid.'); }

    dalam_transaksi(function (PDO $pdo) use ($idAnggota, $idUser, $tgl, $jenis, $nominal, $ket) {
        $st = $pdo->prepare('SELECT id_anggota FROM anggota WHERE id_anggota = ? FOR UPDATE');
        $st->execute([$idAnggota]);
        if (!$st->fetch()) {
            throw new GalatBisnis('Anggota tidak ditemukan.');
        }
        $pdo->prepare('INSERT INTO simpanan (id_anggota, id_user, tgl_simpanan, jenis_simpanan, nominal_simpanan, keterangan)
                       VALUES (?,?,?,?,?,?)')
            ->execute([$idAnggota, $idUser, $tgl, $jenis, desimal($nominal), $ket]);
        $pdo->prepare('UPDATE anggota SET total_saldo = total_saldo + ? WHERE id_anggota = ?')
            ->execute([desimal($nominal), $idAnggota]);
    });
    catat_log('simpanan.tambah', "$jenis " . rupiah($nominal) . " anggota #$idAnggota", $idUser);
}

/**
 * Mengajukan pinjaman dengan status Diajukan (BR-04).
 *
 * Bunga diambil dari produk pinjaman. Total tagihan dihitung dengan
 * hitung_total_tagihan() dan sisa tagihan diisi sama dengan total.
 *
 * @param int    $idAnggota Id anggota peminjam.
 * @param int    $idUser    Id pengguna yang menginput.
 * @param int    $idProduk  Id produk pinjaman.
 * @param string $tgl       Tanggal pengajuan Y-m-d.
 * @param float  $nominal   Nominal pinjaman.
 * @param int    $tenor     Tenor dalam bulan.
 * @return int Id pinjaman baru.
 * @throws GalatBisnis Bila melebihi plafon/tenor produk atau data tidak ada.
 */
function layanan_ajukan_pinjaman(int $idAnggota, int $idUser, int $idProduk, string $tgl, float $nominal, int $tenor): int
{
    if ($nominal <= 0)        { throw new GalatBisnis('Nominal pinjaman harus lebih dari 0.'); }
    if ($tenor <= 0)          { throw new GalatBisnis('Tenor harus lebih dari 0 bulan.'); }
    if (!tanggal_valid($tgl)) { throw new GalatBisnis('Tanggal tidak valid.'); }

    $id = dalam_transaksi(function (PDO $pdo) use ($idAnggota, $idUser, $idProduk, $tgl, $nominal, $tenor) {
        $st = $pdo->prepare('SELECT id_anggota FROM anggota WHERE id_anggota = ?');
        $st->execute([$idAnggota]);
        if (!$st->fetch()) {
            throw new GalatBisnis('Anggota tidak ditemukan.');
        }
        $st = $pdo->prepare('SELECT * FROM produk_pinjaman WHERE id_produk = ? AND aktif = 1');
        $st->execute([$idProduk]);
        $p = $st->fetch();
        if (!$p) {
            throw new GalatBisnis('Produk pinjaman tidak tersedia.');
        }
        if ($nominal > (float) $p['plafon_maks']) {
            throw new GalatBisnis('Nominal melebihi plafon produk (' . rupiah($p['plafon_maks']) . ').');
        }
        if ($tenor > (int) $p['tenor_maks']) {
            throw new GalatBisnis('Tenor melebihi batas produk (' . (int) $p['tenor_maks'] . ' bulan).');
        }
        $total = hitung_total_tagihan($nominal, (float) $p['bunga_persen'], $tenor);
        $pdo->prepare("INSERT INTO pinjaman (id_anggota, id_user, id_produk, tgl_pinjaman, nominal_pinjaman, bunga_persen,
                        tenor_bulan, total_tagihan, sisa_tagihan, status) VALUES (?,?,?,?,?,?,?,?,?, 'Diajukan')")
            ->execute([$idAnggota, $idUser, $idProduk, $tgl, desimal($nominal), $p['bunga_persen'], $tenor,
                desimal($total), desimal($total)]);
        return (int) $pdo->lastInsertId();
    });
    catat_log('pinjaman.ajukan', no_pinjaman($id) . ' ' . rupiah($nominal) . " anggota #$idAnggota", $idUser);
    return $id;
}

/**
 * Menyetujui atau menolak pinjaman yang berstatus Diajukan.
 *
 * @param int    $idPinjaman Id pinjaman.
 * @param bool   $setuju     True = Berjalan, false = Ditolak.
 * @param int    $idUser     Id pengambil keputusan.
 * @param string $catatan    Catatan keputusan.
 * @return void
 * @throws GalatBisnis Bila pinjaman tidak ada atau sudah diputuskan.
 */
function layanan_putuskan_pinjaman(int $idPinjaman, bool $setuju, int $idUser, string $catatan): void
{
    dalam_transaksi(function (PDO $pdo) use ($idPinjaman, $setuju, $idUser, $catatan) {
        $st = $pdo->prepare('SELECT status FROM pinjaman WHERE id_pinjaman = ? FOR UPDATE');
        $st->execute([$idPinjaman]);
        $p = $st->fetch();
        if (!$p) {
            throw new GalatBisnis('Pinjaman tidak ditemukan.');
        }
        if ($p['status'] !== 'Diajukan') {
            throw new GalatBisnis('Pinjaman ini sudah diputuskan (' . $p['status'] . ').');
        }
        $pdo->prepare('UPDATE pinjaman SET status = ?, id_penyetuju = ?, tgl_keputusan = ?, catatan_keputusan = ?
                       WHERE id_pinjaman = ?')
            ->execute([$setuju ? 'Berjalan' : 'Ditolak', $idUser, date('Y-m-d H:i:s'), potong_teks($catatan, 255), $idPinjaman]);
    });
    catat_log($setuju ? 'pinjaman.setujui' : 'pinjaman.tolak', no_pinjaman($idPinjaman), $idUser);
}

/**
 * Mencatat pembayaran angsuran dan memperbarui sisa tagihan serta status (BR-05).
 *
 * Baris pinjaman dikunci (SELECT ... FOR UPDATE) agar dua pembayaran
 * bersamaan tidak saling menimpa. Bila sisa mencapai 0 status menjadi Lunas.
 *
 * @param int    $idPinjaman Id pinjaman yang dibayar.
 * @param int    $idUser     Id pengguna yang mencatat.
 * @param string $tgl        Tanggal bayar Y-m-d.
 * @param float  $jumlah     Jumlah bayar (> 0 dan tidak melebihi sisa tagihan).
 * @return array{status:string,sisa:float} Status dan sisa tagihan sesudah pembayaran.
 * @throws GalatBisnis Bila pinjaman belum berjalan, sudah lunas, atau jumlah tidak valid.
 */
function layanan_bayar_angsuran(int $idPinjaman, int $idUser, string $tgl, float $jumlah): array
{
    if ($jumlah <= 0)         { throw new GalatBisnis('Jumlah bayar harus lebih dari 0.'); }
    if (!tanggal_valid($tgl)) { throw new GalatBisnis('Tanggal tidak valid.'); }

    $hasil = dalam_transaksi(function (PDO $pdo) use ($idPinjaman, $idUser, $tgl, $jumlah) {
        $st = $pdo->prepare('SELECT sisa_tagihan, status FROM pinjaman WHERE id_pinjaman = ? FOR UPDATE');
        $st->execute([$idPinjaman]);
        $p = $st->fetch();
        if (!$p) {
            throw new GalatBisnis('Pinjaman tidak ditemukan.');
        }
        if ($p['status'] === 'Lunas')    { throw new GalatBisnis('Pinjaman ini sudah lunas.'); }
        if ($p['status'] !== 'Berjalan') { throw new GalatBisnis('Pinjaman belum disetujui atau ditolak, tidak bisa dibayar.'); }

        $sisa = round((float) $p['sisa_tagihan'], 2);
        if (round($jumlah, 2) > $sisa) {
            throw new GalatBisnis('Jumlah bayar melebihi sisa tagihan (' . rupiah($sisa) . ').');
        }

        $st = $pdo->prepare('SELECT COALESCE(MAX(angsuran_ke), 0) + 1 FROM angsuran WHERE id_pinjaman = ?');
        $st->execute([$idPinjaman]);
        $ke = (int) $st->fetchColumn();

        $pdo->prepare('INSERT INTO angsuran (id_pinjaman, id_user, tanggal_bayar, angsuran_ke, jumlah_bayar) VALUES (?,?,?,?,?)')
            ->execute([$idPinjaman, $idUser, $tgl, $ke, desimal($jumlah)]);

        $baru   = round($sisa - $jumlah, 2);
        $status = $baru <= 0 ? 'Lunas' : 'Berjalan';
        $pdo->prepare('UPDATE pinjaman SET sisa_tagihan = ?, status = ? WHERE id_pinjaman = ?')
            ->execute([desimal(max($baru, 0)), $status, $idPinjaman]);

        return ['status' => $status, 'sisa' => max($baru, 0.0), 'ke' => $ke];
    });
    catat_log('angsuran.bayar', no_pinjaman($idPinjaman) . ' ke-' . $hasil['ke'] . ' ' . rupiah($jumlah), $idUser);
    return $hasil;
}

/**
 * Mengambil data anggota milik pengguna yang login (untuk portal anggota).
 *
 * @return array|null Baris anggota, atau null bila akun tidak terkait anggota.
 */
function anggota_saya(): ?array
{
    $idAnggota = user_aktif()['id_anggota'];
    if (!$idAnggota) {
        return null;
    }
    $st = db()->prepare('SELECT * FROM anggota WHERE id_anggota = ?');
    $st->execute([$idAnggota]);
    return $st->fetch() ?: null;
}
