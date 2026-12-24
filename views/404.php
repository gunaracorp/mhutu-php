<?php /** MHUTU — 404 */ ?>
<section class="section page-top center">
  <div class="container narrow">
    <div class="notfound reveal">
      <span class="nf-code">404</span>
      <h1><?= e(t('404_title')) ?></h1>
      <p><?= e(t('404_sub')) ?></p>
      <div class="hero-cta">
        <a class="btn" href="<?= e(u('/')) ?>"><?= e(t('nav_home')) ?></a>
        <a class="btn btn-ghost" href="<?= e(u('/paket')) ?>"><?= e(t('nav_packages')) ?></a>
      </div>
    </div>
  </div>
</section>
