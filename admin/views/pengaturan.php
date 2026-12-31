<?php /** MHUTU Admin — Pengaturan */ ?>
<?php if ($saved ?? false): ?><div class="alert ok">Pengaturan tersimpan. Perubahan langsung tampil di situs publik.</div><?php endif; ?>
<form method="post" action="<?= e(admin_url('/pengaturan')) ?>">
  <?= csrf_field() ?>
  <div class="grid-2">
    <div class="panel">
      <h2>Identitas Situs</h2>
      <div class="form">
        <label>Nama situs<input name="site_name" value="<?= e(setting('site_name')) ?>"></label>
        <label>Nama panjang<input name="site_long" value="<?= e(setting('site_long')) ?>"></label>
        <label>Tagline ID<input name="tagline_id" value="<?= e(setting('tagline_id')) ?>"></label>
        <label>Tagline EN<input name="tagline_en" value="<?= e(setting('tagline_en')) ?>"></label>
        <label>Tagline AR (dir RTL)<input name="tagline_ar" dir="rtl" value="<?= e(setting('tagline_ar')) ?>"></label>
        <label>Bahasa default
          <select name="default_lang">
            <?php foreach (['id' => 'Indonesia', 'en' => 'English', 'ar' => 'العربية'] as $v => $lbl): ?>
              <option value="<?= $v ?>" <?= setting('default_lang') === $v ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
    </div>
    <div class="panel">
      <h2>Kontak & Sosial</h2>
      <div class="form">
        <label>Telepon<input name="phone" value="<?= e(setting('phone')) ?>"></label>
        <label>WhatsApp (62…)<input name="wa_number" value="<?= e(setting('wa_number')) ?>"></label>
        <label>Email<input name="email" value="<?= e(setting('email')) ?>"></label>
        <label>Alamat<input name="address" value="<?= e(setting('address')) ?>"></label>
        <div class="form-row">
          <label>Instagram<input name="instagram" value="<?= e(setting('instagram')) ?>"></label>
          <label>Facebook<input name="facebook" value="<?= e(setting('facebook')) ?>"></label>
          <label>TikTok<input name="tiktok" value="<?= e(setting('tiktok')) ?>"></label>
          <label>YouTube<input name="youtube" value="<?= e(setting('youtube')) ?>"></label>
        </div>
      </div>
    </div>
    <div class="panel">
      <h2>Statistik Landing & SEO</h2>
      <div class="form">
        <div class="form-row">
          <label>Stat: jamaah<input name="stat_pilgrims" inputmode="numeric" value="<?= e(setting('stat_pilgrims')) ?>"></label>
          <label>Stat: agen<input name="stat_agents" inputmode="numeric" value="<?= e(setting('stat_agents')) ?>"></label>
          <label>Stat: paket<input name="stat_packages" inputmode="numeric" value="<?= e(setting('stat_packages')) ?>"></label>
        </div>
        <label>GA4 Measurement ID<input name="ga4_id" placeholder="G-XXXXXXX" value="<?= e(setting('ga4_id')) ?>"></label>
        <label>Google Search Console verifikasi<input name="gsc_verification" value="<?= e(setting('gsc_verification')) ?>"></label>
        <label>Kunci API publik (kosong = terbuka rate-limited)<input name="api_key" value="<?= e(setting('api_key')) ?>"></label>
      </div>
    </div>
    <div class="panel">
      <h2>Perilaku Sistem</h2>
      <div class="form">
        <label>Mode pemeliharaan
          <select name="maintenance">
            <option value="0" <?= setting('maintenance') !== '1' ? 'selected' : '' ?>>Nonaktif</option>
            <option value="1" <?= setting('maintenance') === '1' ? 'selected' : '' ?>>AKTIF (publik melihat halaman pemeliharaan)</option>
          </select>
        </label>
        <label>Audit trail rantai hash
          <select name="audit_chain_on">
            <option value="1" <?= setting('audit_chain_on') === '1' ? 'selected' : '' ?>>AKTIF (disarankan)</option>
            <option value="0" <?= setting('audit_chain_on') !== '1' ? 'selected' : '' ?>>Nonaktif</option>
          </select>
        </label>
        <label>Portal jamaah publik
          <select name="portal_public_on">
            <option value="1" <?= setting('portal_public_on') === '1' ? 'selected' : '' ?>>AKTIF</option>
            <option value="0" <?= setting('portal_public_on') !== '1' ? 'selected' : '' ?>>Nonaktif</option>
          </select>
        </label>
        <label>Kanal OTP portal (Batch 6)
          <select name="portal_otp_channel">
            <option value="demo" <?= setting('portal_otp_channel', 'demo') !== 'wa' ? 'selected' : '' ?>>DEMO — kode tampil di halaman verifikasi</option>
            <option value="wa" <?= setting('portal_otp_channel') === 'wa' ? 'selected' : '' ?>>WhatsApp gateway</option>
          </select>
        </label>
        <label>URL gateway WhatsApp (POST JSON {phone, message})
          <input name="wa_gateway_url" placeholder="https://gateway-contoh.id/kirim" value="<?= e(setting('wa_gateway_url')) ?>">
        </label>
        <p class="hint">Mode DEMO hanya untuk masa uji/demo — produksi WAJIB pakai gateway WhatsApp dengan pepper <code>otp_pepper</code> unik di <code>config.php</code>.</p>
        <p class="hint">Versi aplikasi: <strong>MHUTU v<?= MHUTU_VERSION ?> (<?= e(MHUTU_CODENAME) ?>)</strong> · PHP <?= PHP_VERSION ?> · driver DB <?= e(db_driver()) ?></p>
      </div>
    </div>
  </div>
  <div style="margin-top:18px"><button class="btn" type="submit">SIMPAN SEMUA PENGATURAN</button></div>
</form>
