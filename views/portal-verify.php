<?php /** MHUTU — Portal Jamaah: Langkah 2 — verifikasi OTP (Batch 6) */ ?>
<section class="section page-top">
  <div class="container narrow">
    <p class="section-eyebrow reveal"><?= e(t('portal_eyebrow')) ?></p>
    <h1 class="section-title reveal"><?= e(t('portal_verify_title')) ?></h1>
    <p class="section-sub reveal"><?= e(t('portal_verify_sub', ['hp' => (string)($ctx['masked'] ?? '')])) ?></p>

    <div class="portal-steps reveal">
      <span class="done"><?= e(t('portal_step1')) ?></span>
      <span class="on"><?= e(t('portal_step2')) ?></span>
      <span><?= e(t('portal_step3')) ?></span>
    </div>

    <?php if (isset($err) && $err): ?>
      <div class="alert-soft warn reveal"><?= icon_svg('alert', 'ic-mini') ?> <?= e($err) ?></div>
    <?php endif; ?>

    <?php if (!empty($demo)): ?>
      <div class="alert-soft ok reveal">
        <strong>MODE DEMO</strong> — <?= e(t('portal_demo_code')) ?>:
        <span class="demo-code"><?= e($demo) ?></span>
      </div>
    <?php endif; ?>

    <form class="portal-form card-soft reveal d1" method="post" action="<?= e(u('/portal/verify')) ?>">
      <?= csrf_field() ?>
      <label><?= e(t('portal_otp_label')) ?><input name="otp" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="••••••" autocomplete="one-time-code" class="otp-input"></label>
      <button class="btn" type="submit"><?= icon_svg('check', 'ic-inline') ?> <?= e(t('portal_verify_btn')) ?></button>
      <p class="hint"><?= e(t('portal_otp_exp')) ?></p>
    </form>

    <p class="reveal d2 center"><a class="btn-ghost" href="<?= e(u('/portal')) ?>">← <?= e(t('portal_resend')) ?></a></p>
  </div>
</section>
