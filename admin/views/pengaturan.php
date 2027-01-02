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

<?php /* ═══ EMAIL & SMTP (v3.5.0) — form terpisah, hanya DIREKTUR yang bisa mengubah/menguji ═══ */
$ms = $mailStatus ?? null;
if (is_array($ms)):
  $canMail = (bool)($canMail ?? false);
  $mc = $ms['config'];
  $mode = (string)$ms['mode'];
  $cnt = $ms['counts'];
?>
<?php if (!empty($mailSaved)): ?><div class="alert ok" style="margin-top:18px">Pengaturan email tersimpan. Mode aktif sekarang: <strong><?= e($mode) ?></strong>.</div><?php endif; ?>
<?php if (!empty($mailError)): ?><div class="alert err" style="margin-top:18px"><?= e((string)$mailError) ?></div><?php endif; ?>
<?php if (is_array($mailResult ?? null) && ($mailResult['status'] ?? '') !== ''): $mr = $mailResult; ?>
  <div class="alert <?= $mr['ok'] ? 'ok' : 'err' ?>" style="margin-top:18px">Email uji ke <strong><?= e((string)($mailTestTo ?? '')) ?></strong>: <strong><?= e((string)$mr['status']) ?></strong> · log #<?= (int)$mr['id'] ?>
    <?php if (!empty($mr['error'])): ?> — <?= e((string)$mr['error']) ?><?php endif; ?>
    <?php if (!empty($mr['spool'])): ?><br>Pesan tersimpan di antrean <code><?= e((string)$mr['spool']) ?></code> — pada mode SPOOL tidak ada pengiriman nyata.<?php endif; ?>
  </div>
<?php endif; ?>
<div class="grid-2" style="margin-top:18px">
  <div class="panel">
    <h2>Email &amp; SMTP</h2>
    <p class="hint">PHPMailer <code><?= e((string)$ms['lib']) ?></code> di-vendor · mode aktif: <strong><?= e($mode) ?></strong>
      <?php if ($mode === 'smtp'): ?> · pengirim <code><?= e((string)$mc['from']) ?></code> · server <code><?= e((string)$mc['host']) ?>:<?= (int)$mc['port'] ?> (<?= e((string)$mc['secure']) ?>)</code><?php endif; ?>
      <?php if (!empty($mc['pass_set'])): ?> · sandi <?= !empty($mc['pass_env']) ? 'dari env <code>MHUTU_SMTP_PASS</code>' : 'tersimpan di pengaturan' ?><?php endif; ?></p>
    <?php if (!$canMail): ?><div class="alert warn">Hanya DIREKTUR yang boleh mengubah atau menguji pengaturan email — Anda hanya dapat melihat status.</div><?php endif; ?>
    <form method="post" action="<?= e(admin_url('/pengaturan/email')) ?>">
      <?= csrf_field() ?>
      <div class="form">
        <label>Mode pengiriman
          <select name="mail_mode"<?= $canMail ? '' : ' disabled' ?>>
            <?php foreach (mail_modes() as $v => $lbl): ?>
              <option value="<?= e($v) ?>"<?= setting('mail_mode') === $v ? ' selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="form-row">
          <label>Host SMTP<input name="smtp_host" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.contoh.id" autocomplete="off"<?= $canMail ? '' : ' disabled' ?>></label>
          <label>Port<input name="smtp_port" inputmode="numeric" value="<?= e(setting('smtp_port')) ?>" placeholder="587 / 465 / 25" autocomplete="off"<?= $canMail ? '' : ' disabled' ?>></label>
          <label>Keamanan
            <select name="smtp_secure"<?= $canMail ? '' : ' disabled' ?>>
              <?php foreach (['tls' => 'STARTTLS (587)', 'ssl' => 'SMTPS (465)', 'none' => 'tanpa enkripsi (hanya uji lokal!)'] as $v => $lbl): ?>
                <option value="<?= e($v) ?>"<?= setting('smtp_secure', 'tls') === $v ? ' selected' : '' ?>><?= e($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div class="form-row">
          <label>Pengguna SMTP<input name="smtp_user" value="<?= e(setting('smtp_user')) ?>" autocomplete="off"<?= $canMail ? '' : ' disabled' ?>></label>
          <label>Sandi SMTP — kosong = tidak diubah; lebih aman lewat env
            <input type="password" name="smtp_pass" value="" autocomplete="new-password"<?= !empty($mc['pass_set']) ? ' placeholder="•••••••• (sudah tersimpan)"' : '' ?><?= $canMail ? '' : ' disabled' ?>></label>
        </div>
        <div class="form-row">
          <label>Alamat pengirim<input name="mail_from" value="<?= e(setting('mail_from')) ?>" placeholder="<?= e(setting('email')) ?>" autocomplete="off"<?= $canMail ? '' : ' disabled' ?>></label>
          <label>Nama pengirim<input name="mail_from_name" value="<?= e(setting('mail_from_name')) ?>" placeholder="<?= e(setting('site_name')) ?>" autocomplete="off"<?= $canMail ? '' : ' disabled' ?>></label>
        </div>
        <p class="hint">Kosong = memakai alamat kontak (email) dan nama situs di atas. Sandi yang tersimpan di pengaturan tersimpan polos di tabel <code>settings</code> — untuk produksi gunakan <code>MHUTU_SMTP_PASS</code> lewat environment, <code>SetEnv</code>, atau berkas <code>env_file</code> (lihat <code>docs/EMAIL.md</code>).</p>
      </div>
      <?php if ($canMail): ?><div style="margin-top:12px"><button class="btn" type="submit">SIMPAN PENGATURAN EMAIL</button></div><?php endif; ?>
    </form>
  </div>
  <div class="panel">
    <h2>Kirim Email Uji</h2>
    <p class="hint">Mengikuti mode aktif: <strong>SPOOL</strong> → pesan ditulis ke <code>data/mail-spool</code>, <em>tidak</em> terkirim; <strong>SMTP</strong> → terkirim ke server di samping. Tiap percobaan tercatat di bawah dan di audit trail.</p>
    <form method="post" action="<?= e(admin_url('/pengaturan/email-uji')) ?>">
      <?= csrf_field() ?>
      <div class="form">
        <label>Kirim ke alamat<input type="email" name="to" required value="<?= e((string)($mailTestTo ?? '')) ?>" placeholder="nama@contoh.id" autocomplete="off"<?= $canMail ? '' : ' disabled' ?>></label>
      </div>
      <?php if ($canMail): ?><div style="margin-top:12px"><button class="btn" type="submit">KIRIM EMAIL UJI</button></div><?php endif; ?>
    </form>
    <h2 style="margin-top:22px">Catatan Pengiriman</h2>
    <p class="hint">30 hari: terkirim <strong><?= (int)($cnt['sent'] ?? 0) ?></strong> · antrean <strong><?= (int)($cnt['spooled'] ?? 0) ?></strong> · mati <strong><?= (int)($cnt['off'] ?? 0) ?></strong> · gagal <strong><?= (int)($cnt['failed'] ?? 0) ?></strong></p>
    <div class="tbl-wrap">
      <table class="tbl" data-mhutu-table>
        <tr><th>Waktu</th><th>Penerima</th><th>Subjek</th><th>Mode</th><th>Status</th><th>Keterangan</th></tr>
        <?php foreach (($mailLog ?? []) as $l): ?>
          <tr>
            <td class="nw"><?= e(tanggal_id((string)$l['createdAt'], true)) ?></td>
            <td><?= e((string)$l['toEmail']) ?></td>
            <td><?= e((string)$l['subject']) ?></td>
            <td><?= e((string)$l['mode']) ?></td>
            <td><span class="chip <?= $l['status'] === 'sent' ? 'ok' : ($l['status'] === 'failed' ? 'err' : 'warn') ?>"><?= e(str_replace('_', ' ', (string)$l['status'])) ?></span></td>
            <td class="hint"><?= e((string)($l['error'] ?? $l['spoolPath'] ?? '')) ?><?= !empty($l['relatedType']) ? ' · ' . e((string)$l['relatedType']) . ' #' . (int)$l['relatedId'] : '' ?> · <?= e((string)($l['senderName'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (($mailLog ?? []) === []): ?><tr><td colspan="6" class="hint">Belum ada catatan pengiriman.</td></tr><?php endif; ?>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>
