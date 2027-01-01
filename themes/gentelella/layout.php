<?php
/**
 * MHUTU — Layout tema "Gentelella 2026 v4" (shell)
 * ═══════════════════════════════════════════════════════════════
 * Shell dirender di server mengikuti markup shell-render.js Gentelella v4
 * (aside.sidebar + nav-tree · header.topbar · main.main · footer.footer).
 * Gentelella dirancang untuk host server-rendered: bila .sidebar sudah ada,
 * mountShell() HANYA mengaktifkan interaksi (laci/rail, toggle tema, menu
 * pengguna, palet perintah) dan membaca "JSON island" kita untuk tautan &
 * daftar halaman. Lihat theme.js untuk perekat tambahan.
 * Dimuat oleh app/theme.php::theme_layout() — jangan akses langsung.
 */
if (!function_exists('theme_layout')) {
    http_response_code(404);
    exit;
}

/** @var string $theme_id id tema aktif — di-extract oleh theme_layout() (app/theme.php) */

$me = $me ?? theme_user();
$title = (string)($title ?? 'Admin');
$initials = theme_initials((string)($me['name'] ?? 'Admin'));
$nav = theme_nav_items();
$active = theme_nav_active($nav, $cur);
$groupOf = [];
foreach (theme_nav_groups() as $g) {
    foreach ($g['items'] as $it) {
        $groupOf[$it['path']] = $g['label'];
    }
}
$pages = [];
foreach ($nav as $it) {
    $pages[] = ['label' => $it['label'], 'section' => $groupOf[$it['path']] ?? 'MHUTU', 'href' => admin_url($it['path'])];
}
// JSON island untuk shell-config.js Gentelella (tautan menu pengguna, palet perintah)
$shellConfig = [
    'links' => [
        'profile' => admin_url('/pengguna/edit/' . (int)($me['id'] ?? 0)),
        'settings' => admin_url('/pengaturan'),
        'theme' => admin_url('/tema'),
        'help' => u('/faq'),
        'lock' => '#',
        'logout' => admin_url('/logout'),
    ],
    'pages' => $pages,
];
$a = static fn (string $rel): string => theme_asset($theme_id, $rel);
$badgeEnv = MHUTU_APP_ENV === 'staging' ? '<div class="mhutu-staging" role="alert">STAGING — TIDAK DAPAT DILIHAT MESIN CARI</div>' : '';
$pageTitle = $title;
$bodyAttrs = 'data-shell="admin" data-page="mhutu" data-breadcrumb="Beranda &gt; ' . e($title) . '"';
require __DIR__ . '/head.php';
?>
<a class="skip-link" href="#main-content">Langsung ke konten</a>

<!-- ═══ Sidebar ═══ -->
<aside class="sidebar" aria-label="Navigasi utama">
  <div class="sidebar-brand">
    <a class="mhutu-brand" href="<?= e(admin_url('/')) ?>" aria-label="Beranda admin">
      <div class="brand-icon"><img src="/assets/img/logo-mhutu.svg" alt="" width="18" height="18"></div>
      <div class="brand-name">MHUTU <small>v<?= e(MHUTU_VERSION) ?></small></div>
    </a>
  </div>
  <nav class="sidebar-nav">
<?php foreach (theme_nav_groups() as $g):
    $gActive = false;
    foreach ($g['items'] as $it) {
        if ($active === $it['path']) {
            $gActive = true;
        }
    }
    if (count($g['items']) < 3): ?>
    <div class="nav-group">
      <div class="nav-label"><?= e($g['label']) ?></div>
<?php   foreach ($g['items'] as $it): ?>
      <a href="<?= e(admin_url($it['path'])) ?>" class="nav-link<?= $active === $it['path'] ? ' active' : '' ?>"<?= $active === $it['path'] ? ' aria-current="page"' : '' ?>><?= icon_svg($it['icon'], 'icon') ?><span class="nav-text"><?= e($it['label']) ?></span></a>
<?php   endforeach; ?>
    </div>
<?php   else: ?>
    <div class="nav-group">
      <div class="nav-tree<?= $gActive ? ' open has-active' : '' ?>">
        <button type="button" class="nav-link nav-toggle" aria-expanded="<?= $gActive ? 'true' : 'false' ?>"><?= icon_svg($g['icon'], 'icon') ?><span class="nav-text"><?= e($g['label']) ?></span><?= icon_svg('chevron', 'nav-chev') ?></button>
        <div class="nav-sub"><div class="nav-sub-inner">
<?php     foreach ($g['items'] as $it): ?>
          <a class="nav-sublink<?= $active === $it['path'] ? ' active' : '' ?>" href="<?= e(admin_url($it['path'])) ?>"<?= $active === $it['path'] ? ' aria-current="page"' : '' ?>><?= e($it['label']) ?></a>
<?php     endforeach; ?>
        </div></div>
      </div>
    </div>
<?php   endif;
endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="avatar"><?= e($initials) ?><span class="online"></span></div>
      <div class="sidebar-user-info">
        <div class="name"><?= e($me['name']) ?></div>
        <div class="role"><?= e($me['role']) ?></div>
      </div>
      <button class="more-btn" type="button" aria-label="Menu akun"><?= icon_svg('dots', 'ic-dots') ?></button>
    </div>
  </div>
</aside>

<!-- ═══ Topbar ═══ -->
<header class="topbar">
  <div class="topbar-left">
    <button class="sidebar-toggle" type="button" aria-label="Buka / ciutkan menu" aria-controls="sidebar" aria-expanded="false"><?= icon_svg('menu', '') ?></button>
    <nav class="breadcrumb" aria-label="Jejak lokasi"><a href="<?= e(admin_url('/')) ?>">Beranda</a><span class="sep" aria-hidden="true">›</span><span class="current" aria-current="page"><?= e($title) ?></span></nav>
  </div>
  <div class="search-box">
    <?= icon_svg('search', 's-icon') ?>
    <input type="text" placeholder="Cari modul / perintah…" aria-label="Buka palet perintah">
    <kbd>Ctrl K</kbd>
  </div>
  <div class="topbar-right">
    <a class="tb-btn tb-docs" href="<?= e(u('/')) ?>" target="_blank" rel="noopener" title="Lihat situs publik"><?= icon_svg('external') ?><span>Situs</span></a>
    <form class="tb-logout" method="post" action="<?= e(admin_url('/logout')) ?>" title="Keluar dari panel"><?= csrf_field() ?><button class="tb-btn" type="submit" aria-label="Keluar dari panel"><?= icon_svg('lock') ?></button></form>
    <button class="tb-btn theme-toggle" type="button" title="Mode gelap / terang" aria-label="Ganti mode terang / gelap" aria-pressed="false">
      <?= icon_svg('sun', 'theme-icon-light') ?>
      <?= icon_svg('moon', 'theme-icon-dark') ?>
    </button>
    <button class="tb-avatar" type="button" aria-label="Menu akun" aria-haspopup="menu" aria-expanded="false"><?= e($initials) ?></button>
  </div>
</header>

<!-- ═══ Konten ═══ -->
<main class="main" id="main-content" tabindex="-1">
  <div class="page-wrapper">
    <div class="page-header">
      <div class="page-header-row">
        <div>
          <div class="page-pretitle"><?= e(setting('site_name')) ?> · <?= e(MHUTU_CODENAME) ?></div>
          <h1 class="page-title"><?= e($title) ?></h1>
        </div>
      </div>
    </div>
    <?= $badgeEnv ?>
    <div class="content"><?= $content ?></div>
    <footer class="footer">
      <span>&copy; <?= date('Y') ?> <?= e(setting('legal_entity')) ?> · MHUTU v<?= MHUTU_VERSION ?></span>
      <span>tema <a href="https://github.com/ColorlibHQ/gentelella" target="_blank" rel="noopener">Gentelella</a> v<?= e($theme['version']) ?> · <a href="https://github.com/ColorlibHQ/gentelella/blob/master/LICENSE.txt" target="_blank" rel="noopener">MIT</a></span>
    </footer>
  </div>
</main>

<script type="application/json" id="gentelella-shell-config"><?= theme_json($shellConfig) ?></script>
<script src="<?= e($a('theme.js')) ?>"></script>
<script type="module" src="<?= e($a('vendor/gentelella/js/main-v4-Db97wKXf.js')) ?>"></script>
</body>
</html>
