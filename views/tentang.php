<?php /** MHUTU — Tentang */ ?>
<section class="section page-top">
  <div class="container narrow">
    <p class="section-eyebrow reveal"><?= e(t('about_eyebrow')) ?></p>
    <h1 class="section-title reveal"><?= e(t('about_title')) ?></h1>
    <p class="section-sub reveal"><?= e(t('about_p1')) ?></p>
    <div class="about-body reveal d1">
      <p><?= e(t('about_p2')) ?></p>
      <p><?= e(t('about_p3')) ?></p>
      <p><?= e(t('about_p4')) ?></p>
    </div>
    <div class="grid-3">
      <div class="card-feature reveal"><?= icon_svg('shield', 'card-ic') ?><h3><?= e(t('about_v1_t')) ?></h3><p><?= e(t('about_v1_d')) ?></p></div>
      <div class="card-feature reveal d1"><?= icon_svg('kaaba', 'card-ic') ?><h3><?= e(t('about_v2_t')) ?></h3><p><?= e(t('about_v2_d')) ?></p></div>
      <div class="card-feature reveal d2"><?= icon_svg('chart', 'card-ic') ?><h3><?= e(t('about_v3_t')) ?></h3><p><?= e(t('about_v3_d')) ?></p></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container narrow">
    <p class="section-eyebrow reveal"><?= e(t('legal_eyebrow')) ?></p>
    <h2 class="section-title reveal" style="font-size:clamp(26px,4vw,40px)"><?= e(t('legal_title')) ?></h2>
    <p class="section-sub reveal"><?= e(t('legal_p')) ?></p>
    <div class="grid-3">
      <div class="card-feature reveal">
        <?= icon_svg('bank', 'card-ic') ?>
        <h3><?= e(t('legal_pt_t')) ?></h3>
        <p><?= e(t('legal_pt_d')) ?></p>
        <span class="chip gold" style="margin-top:10px;display:inline-block"><?= e(setting('legal_entity', 'PT MHUTU GLOBAL SISTEM')) ?></span>
      </div>
      <div class="card-feature reveal d1">
        <?= icon_svg('users', 'card-ic') ?>
        <h3><?= e(t('legal_mou_t')) ?></h3>
        <p><?= e(t('legal_mou_d')) ?></p>
        <span class="chip ok" style="margin-top:10px;display:inline-block">MoU — <?= e(setting('mou_partner', 'muhdin.id')) ?></span>
      </div>
      <div class="card-feature reveal d2">
        <?= icon_svg('plane', 'card-ic') ?>
        <h3><?= e(t('legal_arofah_t')) ?></h3>
        <p><?= e(t('legal_arofah_d')) ?></p>
        <span class="chip info" style="margin-top:10px;display:inline-block"><?= e(setting('partner_arofah', 'arofahajj.com')) ?></span>
      </div>
    </div>
  </div>
</section>
