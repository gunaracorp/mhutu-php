<?php
/**
 * MHUTU — tema Gentelella: <head> + pembuka <body> (dipakai layout.php & auth.php).
 * Variabel dari pemanggil: $pageTitle, $bodyAttrs (HTML atribut <body>), $a(rel).
 */
if (!function_exists('theme_layout')) {
    http_response_code(404);
    exit;
}
/** @var string $theme_id id tema aktif — disediakan layout.php / theme_layout() */
/** @var string $pageTitle */
$pageTitle = (string)($pageTitle ?? 'Admin');
$bodyAttrs = (string)($bodyAttrs ?? '');
$a = $a ?? static fn (string $rel): string => theme_asset($theme_id, $rel);
?>
<!DOCTYPE html>
<html lang="id" data-sw="off">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="color-scheme" content="light dark">
<title><?= e($pageTitle) ?> — Admin MHUTU</title>
<link rel="icon" type="image/svg+xml" href="/assets/img/logo-mhutu.svg">
<script>
/* Pra-lukis tema gelap — tanpa kedipan (logika toggle Gentelella):
   pilihan tersimpan ('theme') menang, lalu preferensi OS.
   data-sw="off" di <html>: MHUTU tanpa service worker milik template. */
(function () {
  try {
    var s = localStorage.getItem('theme'), t;
    if (s === 'dark' || s === 'light') { t = s; }
    else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) { t = 'dark'; }
    if (t) { document.documentElement.setAttribute('data-theme', t); }
  } catch (e) {}
})();
</script>
<!-- URUTAN WAJIB: gentelella → admin-content.css → bridge.css -->
<link rel="stylesheet" href="<?= e($a('vendor/gentelella/gentelella.css')) ?>">
<?= admin_extra_assets($content ?? '') ?>
<link rel="stylesheet" href="/assets/css/admin-content.css?v=<?= MHUTU_ASSET_VER ?>">
<link rel="stylesheet" href="<?= e($a('bridge.css')) ?>">
<script src="/assets/js/hijri.js?v=<?= MHUTU_ASSET_VER ?>" defer></script>
</head>
<body<?= $bodyAttrs !== '' ? ' ' . $bodyAttrs : '' ?>>
