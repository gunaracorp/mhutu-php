<?php
/**
 * MHUTU — Layout tema "AdminLTE 4" (shell)
 * ═══════════════════════════════════════════════════════════════
 * Shell AdminLTE 4.10.6 — mengikuti markup resmi dist/index.html
 * (app-wrapper · app-header · app-sidebar + treeview · app-main · app-footer),
 * diisi data menu & pengguna MHUTU. Interaksi (treeview, push-menu, filter
 * menu, layar penuh, mode warna, dropdown) dijalankan adminlte.min.js.
 * Dimuat oleh app/theme.php::theme_layout() — jangan akses langsung.
 */
if (!function_exists('theme_layout')) {
    http_response_code(404);
    exit;
}

/** @var string $theme_id id tema aktif — di-extract oleh theme_layout() (app/theme.php) */

$me = $me ?? theme_user();
$title = (string)($title ?? 'Admin');
$meId = (int)($me['id'] ?? 0);
$initials = theme_initials((string)($me['name'] ?? 'Admin'));
$active = theme_nav_active(theme_nav_items(), $cur);
$a = static fn (string $rel): string => theme_asset($theme_id, $rel);
$badgeEnv = MHUTU_APP_ENV === 'staging' ? '<div class="mhutu-staging" role="alert">STAGING — TIDAK DAPAT DILIHAT MESIN CARI</div>' : '';
$pageTitle = $title;
$bodyClass = 'layout-fixed sidebar-expand-lg bg-body-tertiary';
require __DIR__ . '/head.php';
?>
<div class="app-wrapper">

  <!-- ═══ Header ═══ -->
  <nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Ciutkan / buka menu"><?= icon_svg('menu', 'ic ic-shell') ?></a>
        </li>
        <li class="nav-item d-none d-md-inline">
          <a class="nav-link" href="<?= e(u('/')) ?>" target="_blank" rel="noopener" title="Lihat situs publik"><?= icon_svg('external', 'ic ic-shell') ?>&nbsp;Lihat Situs</a>
        </li>
      </ul>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Layar penuh">
            <i data-lte-icon="maximize" class="d-flex"><?= icon_svg('maximize', 'ic ic-shell') ?></i>
            <i data-lte-icon="minimize" class="d-none d-flex"><?= icon_svg('minimize', 'ic ic-shell') ?></i>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link" href="#" id="bd-theme" aria-label="Mode terang / gelap" data-bs-toggle="dropdown" aria-expanded="false">
            <i data-lte-theme-icon="light" class="d-flex"><?= icon_svg('sun', 'ic ic-shell') ?></i>
            <i data-lte-theme-icon="dark" class="d-none d-flex"><?= icon_svg('moon', 'ic ic-shell') ?></i>
            <i data-lte-theme-icon="auto" class="d-none d-flex"><?= icon_svg('contrast', 'ic ic-shell') ?></i>
          </a>
          <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bd-theme" style="--bs-dropdown-min-width: 9rem">
            <li><button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light" aria-pressed="false"><?= icon_svg('sun', 'ic ic-shell me-2') ?>Terang<i class="bi-check-lg ms-auto d-none"><?= icon_svg('check', 'ic ic-shell') ?></i></button></li>
            <li><button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark" aria-pressed="false"><?= icon_svg('moon', 'ic ic-shell me-2') ?>Gelap<i class="bi-check-lg ms-auto d-none"><?= icon_svg('check', 'ic ic-shell') ?></i></button></li>
            <li><button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="auto" aria-pressed="false"><?= icon_svg('contrast', 'ic ic-shell me-2') ?>Otomatis<i class="bi-check-lg ms-auto d-none"><?= icon_svg('check', 'ic ic-shell') ?></i></button></li>
          </ul>
        </li>
        <li class="nav-item dropdown user-menu">
          <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="user-image mhutu-avatar"><?= e($initials) ?></span>
            <span class="d-none d-xl-inline text-nowrap"><?= e($me['name']) ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
            <li class="user-header text-bg-primary">
              <span class="mhutu-avatar mhutu-avatar-lg"><?= e($initials) ?></span>
              <p><?= e($me['name']) ?> — <?= e($me['role']) ?><small>MHUTU v<?= MHUTU_VERSION ?></small></p>
            </li>
            <li class="user-footer">
              <a href="<?= e(admin_url('/pengguna/edit/' . $meId)) ?>" class="btn btn-outline-secondary btn-sm float-start">Profil</a>
              <a href="<?= e(admin_url('/tema')) ?>" class="btn btn-outline-secondary btn-sm float-end">Tampilan &amp; Tema</a>
            </li>
            <li class="user-footer">
              <form method="post" action="<?= e(admin_url('/logout')) ?>" class="float-end"><?= csrf_field() ?><button type="submit" class="btn btn-outline-danger btn-sm">Keluar</button></form>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </nav>

  <!-- ═══ Sidebar ═══ -->
  <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
      <a href="<?= e(admin_url('/')) ?>" class="brand-link">
        <img src="/assets/img/logo-mhutu.svg" alt="MHUTU" class="brand-image opacity-75 shadow">
        <span class="brand-text fw-light">MHUTU</span>
      </a>
    </div>
    <div class="sidebar-search" role="search">
      <label for="sidebar-search-input" class="visually-hidden">Saring menu</label>
      <input type="search" id="sidebar-search-input" class="form-control form-control-sm" placeholder="Saring menu…" autocomplete="off" data-lte-toggle="sidebar-search" data-lte-target="#navigation">
      <p class="fs-7 text-secondary mt-2 mb-0" data-lte-search-empty role="status" hidden>Tidak ada halaman yang cocok.</p>
    </div>
    <div class="sidebar-wrapper">
      <nav class="mt-2" aria-label="Navigasi utama">
        <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">
<?php foreach (theme_nav_groups() as $g):
    $gActive = false;
    foreach ($g['items'] as $it) {
        if ($active === $it['path']) {
            $gActive = true;
        }
    }
    if (count($g['items']) < 3): foreach ($g['items'] as $it): ?>
          <li class="nav-item"><a href="<?= e(admin_url($it['path'])) ?>" class="nav-link<?= $active === $it['path'] ? ' active' : '' ?>"<?= $active === $it['path'] ? ' aria-current="page"' : '' ?>><span class="nav-icon"><?= icon_svg($it['icon'], 'ic ic-nav') ?></span><p><?= e($it['label']) ?></p></a></li>
<?php     endforeach; else: ?>
          <li class="nav-item<?= $gActive ? ' menu-open' : '' ?>">
            <a href="#" class="nav-link<?= $gActive ? ' active' : '' ?>"><span class="nav-icon"><?= icon_svg($g['icon'], 'ic ic-nav') ?></span><p><?= e($g['label']) ?><i class="nav-arrow bi bi-chevron-right"><?= icon_svg('chevron', 'ic ic-arrow') ?></i></p></a>
            <ul class="nav nav-treeview">
<?php     foreach ($g['items'] as $it): ?>
              <li class="nav-item"><a href="<?= e(admin_url($it['path'])) ?>" class="nav-link<?= $active === $it['path'] ? ' active' : '' ?>"<?= $active === $it['path'] ? ' aria-current="page"' : '' ?>><span class="nav-icon"><?= icon_svg($it['icon'], 'ic ic-nav') ?></span><p><?= e($it['label']) ?></p></a></li>
<?php     endforeach; ?>
            </ul>
          </li>
<?php   endif;
endforeach; ?>
        </ul>
      </nav>
      <div class="px-3 pb-2 small opacity-75">v<?= MHUTU_VERSION ?> · <?= e(MHUTU_CODENAME) ?><br>tema AdminLTE <?= e($theme['version']) ?></div>
    </div>
  </aside>

  <!-- ═══ Konten ═══ -->
  <main class="app-main">
    <div class="app-content-header">
      <div class="container-fluid">
        <div class="row">
          <div class="col-sm-6"><h1 class="mb-0 fs-3"><?= e($title) ?></h1></div>
          <div class="col-sm-6">
            <nav aria-label="Jejak lokasi"><ol class="breadcrumb float-sm-end mb-0"><li class="breadcrumb-item"><a href="<?= e(admin_url('/')) ?>">Beranda</a></li><li class="breadcrumb-item active" aria-current="page"><?= e($title) ?></li></ol></nav>
          </div>
        </div>
      </div>
    </div>
    <div class="app-content">
      <div class="container-fluid">
        <?= $badgeEnv ?>
        <div class="content"><?= $content ?></div>
      </div>
    </div>
  </main>

  <!-- ═══ Footer ═══ -->
  <footer class="app-footer">
    <div class="float-end d-none d-sm-inline">Bootstrap <?= e($theme['vendor']['bootstrap'] ?? '') ?> · PHP <?= e(PHP_VERSION) ?></div>
    <strong>&copy; <?= date('Y') ?> <?= e(setting('legal_entity')) ?></strong> · MHUTU v<?= MHUTU_VERSION ?> · tema <a href="https://adminlte.io" target="_blank" rel="noopener">AdminLTE</a> (MIT)
  </footer>
</div>

<script src="<?= e($a('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e($a('vendor/adminlte/adminlte.min.js')) ?>"></script>
</body>
</html>
