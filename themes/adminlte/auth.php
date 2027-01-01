<?php
/**
 * MHUTU — tema AdminLTE 4: halaman login mandiri (tanpa shell).
 * Isi tetap view admin/login.php milik mhutu (form + CSRF + throttle).
 */
if (!function_exists('theme_layout')) {
    http_response_code(404);
    exit;
}
$pageTitle = 'Masuk';
$bodyClass = 'mhutu-auth';
require __DIR__ . '/head.php';
?>
<div class="content"><?= $content ?></div>
</body>
</html>
