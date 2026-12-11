<?php
/**
 * Penutup halaman. Variabel $cetak = true memicu dialog cetak otomatis.
 * Variabel $skrip_tambahan (opsional) berisi tag <script> tambahan.
 */
$cetak = $cetak ?? false;
?>
</main>
<script src="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?= $skrip_tambahan ?? '' ?>
<?php if ($cetak): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>
</body>
</html>
