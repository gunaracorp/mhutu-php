<?php /** MHUTU — Daftar paket */ ?>
<section class="section page-top">
  <div class="container">
    <p class="section-eyebrow reveal"><?= e(t('pkgs_eyebrow')) ?></p>
    <h1 class="section-title reveal"><?= e(t('pkgs_all_title')) ?></h1>
    <p class="section-sub reveal"><?= e(t('pkgs_all_sub')) ?></p>
    <div class="grid-4">
      <?php foreach (($packages ?? []) as $p): ?>
        <a class="card-pkg reveal" href="<?= e(u('/paket/' . $p['slug'])) ?>">
          <span class="pkg-badge"><?= e(str_replace('_', ' ', strtoupper((string)$p['type']))) ?></span>
          <span class="pkg-days"><?= icon_svg('clock', 'ic-mini') ?> <?= (int)$p['durationDays'] ?> <?= e(t('days')) ?></span>
          <h3><?= e(tf($p, 'name')) ?></h3>
          <p class="pkg-desc"><?= e(excerpt_of(tf($p, 'description'), 90)) ?></p>
          <span class="pkg-price"><?= e(money((int)$p['publishedPriceAmount'])) ?></span>
          <span class="pkg-more"><?= e(t('see_detail')) ?> →</span>
        </a>
      <?php endforeach; ?>
      <?php if (empty($packages)): ?>
        <div class="alert-soft"><?= e(t('pkgs_empty')) ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
