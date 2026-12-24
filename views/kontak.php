<?php /** MHUTU — Kontak */ ?>
<section class="section page-top">
  <div class="container narrow">
    <p class="section-eyebrow reveal"><?= e(t('contact_eyebrow')) ?></p>
    <h1 class="section-title reveal"><?= e(t('contact_title')) ?></h1>
    <p class="section-sub reveal"><?= e(t('contact_sub')) ?></p>

    <?php if ($sent ?? false): ?>
      <div class="alert-soft ok reveal"><?= e(t('contact_sent')) ?></div>
    <?php endif; ?>
    <?php if ($error ?? false): ?>
      <div class="alert-soft warn reveal"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="contact-grid">
      <form class="card-soft reveal d1" method="post" action="<?= e(u('/kontak')) ?>">
        <?= csrf_field() ?>
        <label><?= e(t('f_name')) ?><input name="name" required maxlength="100"></label>
        <label><?= e(t('f_email')) ?><input name="email" type="email" maxlength="150"></label>
        <label><?= e(t('f_phone')) ?><input name="phone" inputmode="tel" required maxlength="30"></label>
        <label><?= e(t('f_subject')) ?><input name="subject" maxlength="120"></label>
        <label><?= e(t('f_message')) ?><textarea name="message" rows="5" required maxlength="2000"></textarea></label>
        <button class="btn" type="submit"><?= e(t('f_send')) ?></button>
      </form>
      <aside class="card-soft reveal d2">
        <h3><?= e(t('contact_direct')) ?></h3>
        <div class="fact"><?= icon_svg('phone') ?> <div><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a></div></div>
        <div class="fact"><?= icon_svg('mail') ?> <div><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div></div>
        <div class="fact"><?= icon_svg('pin') ?> <div><?= e(setting('address')) ?></div></div>
        <div class="fact"><?= icon_svg('clock') ?> <div><?= e(t('contact_hours')) ?></div></div>
        <a class="btn" href="<?= e(wa_link(setting('wa_number'), t('wa_greeting'), true)) ?>" target="_blank" rel="noopener">WhatsApp <?= icon_svg('phone', 'ic-inline') ?></a>
      </aside>
    </div>
  </div>
</section>
