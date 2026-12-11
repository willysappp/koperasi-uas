<?php
/**
 * Kepala halaman + sidebar.
 *
 * Variabel yang dibaca: $judul (judul halaman), $menu (kode menu aktif),
 * $cetak (true = tampilan cetak tanpa sidebar).
 */
$cetak = $cetak ?? false;
$judul = $judul ?? 'Halaman';
$menu  = $menu ?? '';
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | <?= e(APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/vendor/icons/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css?v=2" rel="stylesheet">
</head>
<body class="<?= $cetak ? 'mode-cetak' : '' ?>">
<?php if (!$cetak): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
<?php endif; ?>
<main class="konten">
    <?php if (!$cetak): ?>
    <header class="judul-halaman d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h4 mb-0"><?= e($judul) ?></h1>
        <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#sidebar" aria-controls="sidebar"><i class="bi bi-list"></i> Menu</button>
    </header>
    <?php flash_tampil(); ?>
    <?php else: ?>
    <div class="kop-cetak">
        <strong><?= e(APP_NAME) ?></strong><br><?= e($judul) ?><br>
        <small>Dicetak <?= tanggal(date('Y-m-d')) ?> oleh <?= e(user_aktif()['nama']) ?></small>
    </div>
    <?php endif; ?>
