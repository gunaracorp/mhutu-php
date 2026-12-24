<?php /** MHUTU — FAQ (accordion) */ ?>
<section class="section page-top">
  <div class="container narrow">
    <p class="section-eyebrow reveal">FAQ</p>
    <h1 class="section-title reveal"><?= e(t('faq_title')) ?></h1>
    <div class="faq-list">
      <?php foreach (($faqs ?? []) as $i => $f): ?>
        <details class="faq reveal d<?= $i % 4 ?>" <?= $i === 0 ? 'open' : '' ?>>
          <summary><?= e($f['q_id'] ?? $f['q'] ?? '') ?></summary>
          <p><?= e($f['a_id'] ?? $f['a'] ?? '') ?></p>
        </details>
      <?php endforeach; ?>
    </div>
    <div class="center" style="margin-top:30px">
      <a class="btn" href="<?= e(u('/kontak')) ?>"><?= e(t('faq_more')) ?></a>
    </div>
  </div>
</section>
