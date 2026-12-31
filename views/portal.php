<?php /** MHUTU — Portal Jamaah: Langkah 1 — minta OTP (Batch 6) */ ?>
<section class="section page-top">
  <div class="container narrow">
    <p class="section-eyebrow reveal"><?= e(t('portal_eyebrow')) ?></p>
    <h1 class="section-title reveal"><?= e(t('portal_title')) ?></h1>
    <p class="section-sub reveal"><?= e(t('portal_sub')) ?></p>

    <div class="portal-steps reveal">
      <span class="on"><?= e(t('portal_step1')) ?></span>
      <span><?= e(t('portal_step2')) ?></span>
      <span><?= e(t('portal_step3')) ?></span>
    </div>

    <?php if (isset($err) && $err): ?>
      <div class="alert-soft warn reveal"><?= icon_svg('alert', 'ic-mini') ?> <?= e($err) ?></div>
    <?php elseif (isset($_GET['keluar']) && $_GET['keluar'] === '1'): ?>
      <div class="alert-soft ok reveal"><?= icon_svg('check', 'ic-mini') ?> <?= e(t('portal_logout_ok')) ?></div>
    <?php endif; ?>

    <form class="portal-form card-soft reveal d1" method="post" action="<?= e(u('/portal/otp')) ?>">
      <?= csrf_field() ?>
      <label><?= e(t('portal_code')) ?><input name="code" required placeholder="MHU-2026-0001" autocomplete="off" value=""></label>
      <label><?= e(t('portal_phone')) ?><input name="phone" required inputmode="tel" placeholder="08xxxxxxxxxx" autocomplete="tel"></label>
      <button class="btn" type="submit"><?= icon_svg('lock', 'ic-inline') ?> <?= e(t('portal_otp_btn')) ?></button>
      <p class="hint"><?= e(t('portal_otp_privacy')) ?></p>
      <?php if (($channel ?? 'demo') === 'demo'): ?>
        <p class="hint demo-note"><?= e(t('portal_demo_note')) ?></p>
      <?php endif; ?>
    </form>

    <div class="portal-features reveal d2">
      <div class="card-soft"><span class="pf-ic"><?= icon_svg('doc') ?></span><strong><?= e(t('portal_feat_doc')) ?></strong><span><?= e(t('portal_feat_doc_d')) ?></span></div>
      <div class="card-soft"><span class="pf-ic"><?= icon_svg('wallet') ?></span><strong><?= e(t('portal_feat_bill')) ?></strong><span><?= e(t('portal_feat_bill_d')) ?></span></div>
      <div class="card-soft"><span class="pf-ic"><?= icon_svg('kaaba') ?></span><strong><?= e(t('portal_feat_room')) ?></strong><span><?= e(t('portal_feat_room_d')) ?></span></div>
      <div class="card-soft"><span class="pf-ic"><?= icon_svg('box') ?></span><strong><?= e(t('portal_feat_qr')) ?></strong><span><?= e(t('portal_feat_qr_d')) ?></span></div>
    </div>
  </div>
</section>
