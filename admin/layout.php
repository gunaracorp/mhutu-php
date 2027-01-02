<?php
/**
 * MHUTU — Layout panel admin: TEMA BAWAAN "mhutu" (sidebar · topbar · konten)
 * Dipakai oleh app/theme.php::theme_layout() — id 'mhutu' selalu tersedia.
 * Urutan CSS (WAJIB): admin.css (shell) → admin-content.css (konten + :root).
 * Menu diambil dari theme_nav_items() — satu sumber untuk semua tema.
 */
if (!function_exists('theme_layout')) {
    http_response_code(404); // tidak boleh dijalankan langsung
    exit;
}
$title = $title ?? 'Admin';
$statsNav = theme_nav_items();
$badgeEnv = MHUTU_APP_ENV === 'staging' ? '<span class="env-badge">STAGING — TIDAK DAPAT DILIHAT MESIN CARI</span>' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — Admin MHUTU</title>
<link rel="icon" type="image/svg+xml" href="/assets/img/logo-mhutu.svg">
<link rel="stylesheet" href="/assets/css/admin.css?v=<?= MHUTU_ASSET_VER ?>">
<?= admin_extra_assets($content ?? '') ?>
<link rel="stylesheet" href="/assets/css/admin-content.css?v=<?= MHUTU_ASSET_VER ?>">
<script src="/assets/js/hijri.js?v=<?= MHUTU_ASSET_VER ?>" defer></script>
</head>
<body>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <div class="side-head">
      <img src="/assets/img/logo-mhutu.svg" width="36" height="36" alt="MHUTU">
      <div><strong>MHUTU</strong><span>v<?= MHUTU_VERSION ?> · <?= e(MHUTU_CODENAME) ?></span></div>
    </div>
    <nav class="side-nav" aria-label="Navigasi utama">
      <?php $cur = function_exists('admin_path') ? admin_path() : '';
      foreach ($statsNav as $item):
        [$path, $icon, $label] = [$item['path'], $item['icon'], $item['label']]; ?>
        <a href="<?= e(admin_url($path)) ?>" class="<?= $cur === $path || ($path === '/' && ($cur === '/' || $cur === '')) ? 'on' : '' ?>">
          <?= icon_svg($icon, 'ic-side') ?><?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="<?= e(u('/')) ?>" target="_blank"><?= icon_svg('eye', 'ic-side') ?>Lihat Situs</a>
      <form method="post" action="<?= e(admin_url('/logout')) ?>" class="side-out-form"><?= csrf_field() ?><button type="submit" class="side-out"><?= icon_svg('lock', 'ic-side') ?>Keluar</button></form>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="side-toggle" id="sideToggle" aria-label="Menu"><span></span><span></span><span></span></button>
      <h1><?= e($title) ?></h1>
      <div class="topbar-user">
        <span class="user-name"><?= e($me['name'] ?? 'Admin') ?></span>
        <span class="user-role"><?= e($me['role'] ?? '') ?></span>
      </div>
    </header>
    <?= $badgeEnv ?>
    <main class="content"><?= $content ?? '' ?></main>
  </div>
</div>
<script>
document.getElementById('sideToggle')?.addEventListener('click', function () {
  document.getElementById('sidebar').classList.toggle('open');
});
</script>
</body>
</html>
