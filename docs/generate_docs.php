<?php
/**
 * Pembuat dokumentasi otomatis.
 *
 * Membaca komentar DocBlock (DocBlock) pada fungsi di config/ dan includes/,
 * lalu menulis docs/API.md berisi: nama fungsi, tanda tangan (signature),
 * deskripsi, parameter, dan nilai kembali.
 *
 * Jalankan dari folder proyek:  php docs/generate_docs.php
 *
 * @package KoperasiUAS
 */

/**
 * Memecah isi DocBlock menjadi ringkasan, daftar @param, dan @return.
 *
 * @param string $raw Teks DocBlock mentah termasuk tanda komentar.
 * @return array{ringkas:string,param:string[],return:string}
 */
function urai_docblock(string $raw): array
{
    $baris = preg_split('/\R/', $raw);
    $teks = [];
    foreach ($baris as $b) {
        $b = trim($b);
        $b = preg_replace('/^\/\*\*+|\*+\/$/', '', $b);
        $b = trim(preg_replace('/^\*\s?/', '', $b));
        $teks[] = $b;
    }
    $hasil = ['ringkas' => '', 'param' => [], 'return' => ''];
    $ringkas = [];
    foreach ($teks as $t) {
        if (strpos($t, '@param') === 0)       { $hasil['param'][] = trim(substr($t, 6)); }
        elseif (strpos($t, '@return') === 0)  { $hasil['return'] = trim(substr($t, 7)); }
        elseif ($t !== '' && $t[0] !== '@')   { $ringkas[] = $t; }
    }
    $hasil['ringkas'] = implode(' ', $ringkas);
    return $hasil;
}

/**
 * Mengambil seluruh fungsi berDocBlock dari satu file PHP.
 *
 * @param string $file Path file PHP.
 * @return array{judul:string,fungsi:array} Judul file (ringkasan DocBlock file) dan daftar fungsi.
 */
function baca_file(string $file): array
{
    $token = token_get_all(file_get_contents($file));
    $n = count($token);
    $judul = '';
    $fungsi = [];
    $doc_terakhir = null;

    for ($i = 0; $i < $n; $i++) {
        $t = $token[$i];
        if (!is_array($t)) { continue; }

        if ($t[0] === T_DOC_COMMENT) {
            if ($judul === '') { $judul = urai_docblock($t[1])['ringkas']; }
            $doc_terakhir = $t[1];
        } elseif ($t[0] === T_FUNCTION && $doc_terakhir !== null) {
            $sig = '';
            for ($j = $i; $j < $n; $j++) {
                if ($token[$j] === '{') { break; }
                $sig .= is_array($token[$j]) ? $token[$j][1] : $token[$j];
            }
            $fungsi[] = ['signature' => trim(preg_replace('/\s+/', ' ', $sig)), 'doc' => urai_docblock($doc_terakhir)];
            $doc_terakhir = null;
        } elseif ($t[0] !== T_WHITESPACE && $t[0] !== T_OPEN_TAG && $t[0] !== T_DOC_COMMENT) {
            // Kode lain muncul: DocBlock sebelumnya bukan milik fungsi.
            $doc_terakhir = null;
        }
    }
    return ['judul' => $judul, 'fungsi' => $fungsi];
}

$akar = dirname(__DIR__);
$files = array_merge(glob($akar . '/config/*.php'), glob($akar . '/includes/*.php'));
$md = "# Dokumentasi Fungsi (dibuat otomatis)\n\n"
    . "Dihasilkan oleh `docs/generate_docs.php` pada " . date('Y-m-d H:i') . ".\n";
$jumlah = 0;

foreach ($files as $f) {
    $info = baca_file($f);
    if (!$info['fungsi']) { continue; }
    $md .= "\n## " . substr($f, strlen($akar) + 1) . "\n\n" . $info['judul'] . "\n";
    foreach ($info['fungsi'] as $fn) {
        $jumlah++;
        $md .= "\n### `" . $fn['signature'] . "`\n\n" . $fn['doc']['ringkas'] . "\n";
        foreach ($fn['doc']['param'] as $p)  { $md .= "\n- Parameter: " . $p; }
        if ($fn['doc']['return'] !== '')      { $md .= "\n- Mengembalikan: " . $fn['doc']['return']; }
        $md .= "\n";
    }
}

file_put_contents(__DIR__ . '/API.md', $md);
echo "docs/API.md dibuat: $jumlah fungsi dari " . count($files) . " file.\n";
