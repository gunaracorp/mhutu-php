<?php /** MHUTU — Footer */ ?>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand" href="<?= e(u('/')) ?>">
        <img src="/assets/img/logo-mhutu.svg" alt="MHUTU" width="38" height="38">
        <span class="brand-name">MHUTU<span class="brand-dot">.</span></span>
      </a>
      <p class="footer-tag"><?= e(tf(['name_id' => setting('site_long'), 'name' => setting('site_long')], 'name')) ?></p>
      <p class="footer-desc"><?= e(t('footer_desc')) ?></p>
    </div>
    <div>
      <h4><?= e(t('footer_menu')) ?></h4>
      <a href="<?= e(u('/paket')) ?>"><?= e(t('nav_packages')) ?></a>
      <a href="<?= e(u('/portal')) ?>"><?= e(t('nav_portal')) ?></a>
      <a href="<?= e(u('/faq')) ?>">FAQ</a>
      <a href="<?= e(u('/tentang')) ?>"><?= e(t('nav_about')) ?></a>
      <a href="/admin"><?= e(t('nav_admin')) ?></a>
    </div>
    <div>
      <h4><?= e(t('footer_contact')) ?></h4>
      <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a>
      <a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a>
      <span><?= e(setting('address')) ?></span>
      <?php if (setting('instagram') !== ''): ?><a href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
      <?php if (setting('youtube') !== ''): ?><a href="<?= e(setting('youtube')) ?>" target="_blank" rel="noopener">YouTube</a><?php endif; ?>
    </div>
    <div>
      <h4><?= e(t('footer_trust')) ?></h4>
      <span><?= e(t('footer_trust_audit')) ?></span>
      <span><?= e(t('footer_trust_double')) ?></span>
      <span><?= e(t('footer_trust_policy')) ?></span>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; <?= date('Y') ?> <?= e(setting('site_name')) ?> — <?= e(t('footer_legal')) ?> — <?= e(t('footer_rights')) ?></span>
    <span>MHUTU v<?= MHUTU_VERSION ?> · PHP <?= PHP_VERSION ?> · <?= e(db_driver()) ?></span>
  </div>
</footer>
