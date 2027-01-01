<?php /** MHUTU — Detail paket */ ?>
<section class="section page-top">
  <div class="container detail-grid">
    <div class="reveal">
      <p class="section-eyebrow"><?= e(str_replace('_', ' ', strtoupper((string)$pkg['type']))) ?></p>
      <h1 class="section-title"><?= e(tf($pkg, 'name')) ?></h1>
      <p class="section-sub"><?= e(tf($pkg, 'description')) ?></p>
      <div class="detail-facts">
        <div class="fact"><?= icon_svg('clock') ?> <div><strong><?= (int)$pkg['durationDays'] ?> <?= e(t('days')) ?></strong><span><?= e(t('fact_duration')) ?></span></div></div>
        <div class="fact"><?= icon_svg('plane') ?> <div><strong><?= e($pkg['airline'] ?: '—') ?></strong><span><?= e(t('fact_airline')) ?></span></div></div>
        <div class="fact"><?= icon_svg('kaaba') ?> <div><strong><?= e($pkg['hotelMakkah'] ?: '—') ?></strong><span><?= e(t('fact_hotel_makkah')) ?></span></div></div>
        <div class="fact"><?= icon_svg('moon') ?> <div><strong><?= e($pkg['hotelMadinah'] ?: '—') ?></strong><span><?= e(t('fact_hotel_madinah')) ?></span></div></div>
      </div>
      <div class="price-box">
        <span class="price-label"><?= e(t('fact_from')) ?></span>
        <span class="price-num-lg"><?= e(money((int)$pkg['publishedPriceAmount'])) ?></span>
        <span class="price-note"><?= e(t('price_note')) ?></span>
      </div>
      <div class="hero-cta">
        <a class="btn btn-lg" href="<?= e(wa_link(setting('wa_number'), t('wa_ask_package', ['nama' => tf($pkg, 'name')]))) ?>" target="_blank" rel="noopener">WhatsApp <?= icon_svg('phone', 'ic-inline') ?></a>
        <a class="btn btn-lg btn-ghost" href="#kloter"><?= e(t('cta_departures')) ?></a>
      </div>
    </div>
    <aside class="detail-side reveal d1">
      <h3><?= e(t('includes_title')) ?></h3>
      <ul class="mini-list big">
        <?php foreach (['inc_visa', 'inc_ticket', 'inc_hotel', 'inc_meals', 'inc_manasik', 'inc_guide', 'inc_kit', 'inc_ziarah'] as $k): ?>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t($k)) ?></li>
        <?php endforeach; ?>
      </ul>
    </aside>
  </div>
</section>

<section class="section section-alt" id="kloter">
  <div class="container">
    <h2 class="section-title reveal"><?= e(t('departures_title')) ?></h2>
    <div class="grid-3">
      <?php foreach (($departures ?? []) as $d): ?>
        <div class="card-dep reveal">
          <span class="dep-code"><?= e($d['code']) ?></span>
          <span class="dep-date"><?= icon_svg('plane', 'ic-mini') ?> <?= tanggal_id_hijri($d['departureDate'], ' ') ?></span>
          <span class="dep-seats"><?= e(t('seats_left')) ?>: <strong><?= max(0, (int)$d['capacity'] - (int)$d['reserved']) ?></strong> / <?= (int)$d['capacity'] ?></span>
          <a class="btn btn-sm" href="<?= e(wa_link(setting('wa_number'), t('wa_ask_departure', ['kode' => $d['code']]))) ?>" target="_blank" rel="noopener"><?= e(t('cta_book_wa')) ?></a>
        </div>
      <?php endforeach; ?>
      <?php if (empty($departures)): ?>
        <div class="alert-soft"><?= e(t('departures_empty')) ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
