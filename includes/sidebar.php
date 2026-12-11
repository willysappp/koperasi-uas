<?php
/**
 * Menu samping. Hanya menu yang diizinkan role pengguna yang ditampilkan (RBAC).
 * Variabel $menu menandai menu aktif.
 */
$u = user_aktif();

// [kode menu, url, ikon, label, hak akses]
$struktur = [
    ['Utama', [
        ['dashboard', 'dashboard/index.php', 'speedometer2', 'Dashboard', 'dashboard.lihat'],
        ['portal', 'portal/index.php', 'house-heart', 'Beranda Anggota', 'portal.lihat'],
        ['portal_simpanan', 'portal/simpanan.php', 'wallet2', 'Simpanan Saya', 'portal.lihat'],
        ['portal_pinjaman', 'portal/pinjaman.php', 'cash-coin', 'Pinjaman Saya', 'portal.lihat'],
        ['portal_ajukan', 'portal/ajukan.php', 'send', 'Ajukan Pinjaman', 'portal.ajukan'],
    ]],
    ['Data master', [
        ['anggota', 'master/anggota/index.php', 'people', 'Anggota', 'anggota.lihat'],
        ['user', 'master/user/index.php', 'person-badge', 'Pengguna', 'pengguna.lihat'],
        ['produk', 'master/produk/index.php', 'box-seam', 'Produk Pinjaman', 'produk.lihat'],
        ['role', 'master/role/index.php', 'shield-lock', 'Role dan Hak Akses', 'role.lihat'],
    ]],
    ['Transaksi', [
        ['simpanan', 'transaksi/simpanan/index.php', 'wallet2', 'Simpanan', 'simpanan.lihat'],
        ['pinjaman', 'transaksi/pinjaman/index.php', 'cash-coin', 'Pinjaman', 'pinjaman.lihat'],
        ['angsuran', 'transaksi/angsuran/index.php', 'receipt', 'Angsuran', 'angsuran.lihat'],
    ]],
    ['Laporan', [
        ['lap_anggota', 'laporan/anggota.php', 'file-earmark-text', 'Anggota', 'laporan.lihat'],
        ['lap_simpanan', 'laporan/simpanan.php', 'file-earmark-text', 'Simpanan', 'laporan.lihat'],
        ['lap_pinjaman', 'laporan/pinjaman.php', 'file-earmark-text', 'Pinjaman', 'laporan.lihat'],
        ['lap_angsuran', 'laporan/angsuran.php', 'file-earmark-text', 'Angsuran', 'laporan.lihat'],
        ['log', 'log/index.php', 'clock-history', 'Log Aktivitas', 'log.lihat'],
    ]],
];

// Jumlah pinjaman menunggu persetujuan (lencana untuk yang berhak memutuskan).
$menunggu = 0;
if (bisa('pinjaman.setujui')) {
    $menunggu = (int) db()->query("SELECT COUNT(*) FROM pinjaman WHERE status = 'Diajukan'")->fetchColumn();
}
?>
<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar">
    <div class="sidebar-isi">
        <a class="merek" href="<?= BASE_URL ?>/<?= e(halaman_awal()) ?>">
            <i class="bi bi-piggy-bank"></i>
            <span>Sejahtera<br>Mandiri</span>
        </a>
        <nav class="nav flex-column" aria-label="Menu utama">
        <?php foreach ($struktur as [$grup, $items]):
            $tampil = array_filter($items, fn($it) => bisa($it[4]));
            if (!$tampil) { continue; } ?>
            <div class="grup"><?= e($grup) ?></div>
            <?php foreach ($tampil as [$kode, $url, $ikon, $label]): ?>
                <a class="nav-link<?= $menu === $kode ? ' aktif' : '' ?>" href="<?= BASE_URL ?>/<?= $url ?>">
                    <i class="bi bi-<?= $ikon ?>"></i> <?= e($label) ?>
                    <?php if ($kode === 'pinjaman' && $menunggu > 0): ?>
                        <span class="badge rounded-pill text-bg-warning ms-1"><?= $menunggu ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </nav>
        <div class="pengguna">
            <div class="small text-white-50">Masuk sebagai</div>
            <div class="fw-semibold"><?= e($u['nama']) ?></div>
            <span class="badge text-bg-light mt-1"><?= e($u['role']) ?></span>
            <div class="mt-3 d-flex gap-2 flex-wrap">
                <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/profil/password.php"><i class="bi bi-key"></i> Password</a>
                <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-right"></i> Keluar</a>
            </div>
        </div>
    </div>
</aside>
