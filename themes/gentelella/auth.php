<?php
/**
 * MHUTU — tema Gentelella: halaman login mandiri (tanpa shell).
 * Isi tetap view admin/login.php milik mhutu (form + CSRF + throttle).
 * CSS dasar tema dimuat agar kartu login mengikuti permukaan tema; JS shell
 * sengaja TIDAK dimuat (tidak ada shell).
 */
if (!function_exists('theme_layout')) {
    http_response_code(404);
    exit;
}
$pageTitle = (string)($title ?? 'Masuk'); // judul dari pemanggil: Masuk (login) / Keluar (konfirmasi)
$bodyAttrs = '';
require __DIR__ . '/head.php';
?>
<div class="content"><?= $content ?></div>
</body>
</html>
