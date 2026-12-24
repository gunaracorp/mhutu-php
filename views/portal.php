<?php /** MHUTU — Portal Jamaah: cek status booking */ ?>
<section class="section page-top">
  <div class="container narrow">
    <p class="section-eyebrow reveal"><?= e(t('portal_eyebrow')) ?></p>
    <h1 class="section-title reveal"><?= e(t('portal_title')) ?></h1>
    <p class="section-sub reveal"><?= e(t('portal_sub')) ?></p>

    <form class="portal-form card-soft reveal d1" method="get" action="<?= e(u('/portal')) ?>">
      <label><?= e(t('portal_code')) ?><input name="code" required placeholder="MHU-2026-0001" value="<?= e($_GET['code'] ?? '') ?>"></label>
      <label><?= e(t('portal_phone')) ?><input name="phone" required inputmode="tel" placeholder="08xxxxxxxxxx" value="<?= e($_GET['phone'] ?? '') ?>"></label>
      <button class="btn" type="submit"><?= icon_svg('eye', 'ic-inline') ?> <?= e(t('portal_check_btn')) ?></button>
      <p class="hint"><?= e(t('portal_privacy')) ?></p>
    </form>

    <?php if (isset($result) && $result !== null): ?>
      <div class="portal-result card-soft reveal">
        <span class="badge-status st-<?= e($result['status']) ?>"><?= e(strtoupper((string)$result['status'])) ?></span>
        <h2><?= e(t('portal_result_title')) ?></h2>
        <dl class="fact-list">
          <div><dt><?= e(t('portal_code')) ?></dt><dd><?= e($result['code']) ?></dd></div>
          <div><dt><?= e(t('portal_package')) ?></dt><dd><?= e($result['pkgName'] ?? '—') ?></dd></div>
          <div><dt><?= e(t('portal_departure')) ?></dt><dd><?= e(tanggal_id($result['departureDate'])) ?> (<?= e($result['depCode'] ?? '') ?>)</dd></div>
          <div><dt><?= e(t('portal_pilgrims')) ?></dt><dd><?= e(implode(', ', $result['jamaah'] ?? [])) ?></dd></div>
          <div><dt><?= e(t('portal_total')) ?></dt><dd><?= e(money((int)$result['netAmount'])) ?></dd></div>
          <div><dt><?= e(t('portal_paid')) ?></dt><dd class="ok"><?= e(money((int)$result['paidAmount'])) ?></dd></div>
          <div><dt><?= e(t('portal_outstanding')) ?></dt><dd class="<?= (int)$result['outstanding'] > 0 ? 'warn' : 'ok' ?>"><?= e(money((int)$result['outstanding'])) ?></dd></div>
        </dl>
        <p><?= icon_svg('clock', 'ic-mini') ?> <?= e($result['pkgName'] ?? '') ?> · <?= (int)($result['durationDays'] ?? 0) ?> <?= e(t('days')) ?> · <?= e($result['hotelMakkah'] ?? '') ?></p>
        <a class="btn" href="<?= e(wa_link(setting('wa_number'), t('wa_ask_booking', ['kode' => $result['code']]))) ?>" target="_blank" rel="noopener">WhatsApp <?= icon_svg('phone', 'ic-inline') ?></a>
      </div>
    <?php elseif (isset($_GET['code']) && $_GET['code'] !== ''): ?>
      <div class="alert-soft warn reveal"><?= e(t('portal_not_found')) ?></div>
    <?php endif; ?>
  </div>
</section>
