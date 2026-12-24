<?php /** MHUTU — Header navigasi */ ?>
<header class="site-header" id="siteHeader">
  <div class="container nav-wrap">
    <a class="brand" href="<?= e(u('/')) ?>">
      <img src="/assets/img/logo-mhutu.svg" alt="MHUTU" class="brand-logo" width="42" height="42">
      <span class="brand-name">MHUTU<span class="brand-dot">.</span></span>
    </a>
    <nav class="nav" id="mainNav" aria-label="Navigasi utama">
      <a href="<?= e(u('/')) ?>" class="<?= active_nav('/') && $GLOBALS['__route_path'] === '/' ? 'on' : '' ?>"><?= e(t('nav_home')) ?></a>
      <a href="<?= e(u('/paket')) ?>" class="<?= active_nav('/paket') ? 'on' : '' ?>"><?= e(t('nav_packages')) ?></a>
      <a href="<?= e(u('/portal')) ?>" class="<?= active_nav('/portal') ? 'on' : '' ?>"><?= e(t('nav_portal')) ?></a>
      <a href="<?= e(u('/tentang')) ?>" class="<?= active_nav('/tentang') ? 'on' : '' ?>"><?= e(t('nav_about')) ?></a>
      <a href="<?= e(u('/faq')) ?>" class="<?= active_nav('/faq') ? 'on' : '' ?>">FAQ</a>
      <a href="<?= e(u('/kontak')) ?>" class="<?= active_nav('/kontak') ? 'on' : '' ?>"><?= e(t('nav_contact')) ?></a>
      <a href="/admin" class="btn btn-sm btn-outline"><?= e(t('nav_admin')) ?></a>
      <span class="lang-switch">
        <?php foreach (MHUTU_LANGS as $l): ?>
          <a href="<?= e(lang_switch_url($l)) ?>" class="<?= $l === $lang ? 'on' : '' ?>"><?= strtoupper($l) ?></a>
        <?php endforeach; ?>
      </span>
    </nav>
    <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false"><span></span><span></span><span></span></button>
  </div>
</header>
