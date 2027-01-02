<?php
/**
 * MHUTU — tema AdminLTE 4: <head> + pembuka <body> (dipakai layout.php & auth.php).
 * Variabel dari pemanggil: $pageTitle, $bodyClass, $a(rel) — dimuat via theme_layout().
 */
if (!function_exists('theme_layout')) {
    http_response_code(404);
    exit;
}
/** @var string $theme_id id tema aktif — disediakan layout.php / theme_layout() */
/** @var string $pageTitle */
$pageTitle = (string)($pageTitle ?? 'Admin');
$bodyClass = (string)($bodyClass ?? '');
$a = $a ?? static fn (string $rel): string => theme_asset($theme_id, $rel);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="light dark">
<title><?= e($pageTitle) ?> — Admin MHUTU</title>
<link rel="icon" type="image/svg+xml" href="/assets/img/logo-mhutu.svg">
<script>
/* Pra-lukis mode warna — tanpa kedipan salah tema (logika AdminLTE #6043):
   pilihan tersimpan admin menang, lalu preferensi OS. */
(function () {
  try {
    var s = localStorage.getItem('lte-theme'), r = document.documentElement, t;
    if (s === 'dark' || s === 'light') { t = s; }
    else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) { t = 'dark'; }
    if (t) { r.setAttribute('data-bs-theme', t); r.style.colorScheme = t; r.setAttribute('data-lte-theme-resolved', ''); }
  } catch (e) {}
})();
</script>
<!-- URUTAN WAJIB: bootstrap → adminlte → admin-content.css → bridge.css -->
<link rel="stylesheet" href="<?= e($a('vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e($a('vendor/adminlte/adminlte.min.css')) ?>">
<?= admin_extra_assets($content ?? '') ?>
<link rel="stylesheet" href="/assets/css/admin-content.css?v=<?= MHUTU_ASSET_VER ?>">
<link rel="stylesheet" href="<?= e($a('bridge.css')) ?>">
<script src="/assets/js/hijri.js?v=<?= MHUTU_ASSET_VER ?>" defer></script>
</head>
<body class="<?= e($bodyClass) ?>">
