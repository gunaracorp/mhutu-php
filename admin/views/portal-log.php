<?php /** MHUTU Admin — Monitor Portal Jamaah OTP (Batch 6) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Portal Jamaah — OTP & Aktivitas <span class="step-tag">BATCH 6</span></h2>
  <p class="hint" style="margin:6px 0 0">
    Jamaah masuk dengan <strong>kode booking + OTP 6 digit</strong>. Kode disimpan sebagai
    <strong>hash SHA-256 + pepper</strong> (tidak pernah polos), sekali pakai, kedaluwarsa 10 menit,
    terkunci setelah 5 kali salah, dan maksimal <strong>5 permintaan per nomor per jam</strong>.
    Kanal kirim: <code><?= e(portal_channel()) === 'wa' ? 'WhatsApp gateway' : 'DEMO (kode tampil di halaman verifikasi)' ?></code> —
    ubah di <a href="<?= e(admin_url('/pengaturan')) ?>">Pengaturan</a>.
  </p>
</div>

<div class="cards">
  <div class="kpi blue"><div class="kpi-l">OTP 24 Jam</div><div class="kpi-n"><?= (int)$stats['req24'] ?></div><div class="kpi-s">permintaan kode</div></div>
  <div class="kpi green"><div class="kpi-l">Masuk Sukses</div><div class="kpi-n"><?= (int)$stats['ok24'] ?></div><div class="kpi-s">verifikasi OK 24 jam</div></div>
  <div class="kpi red"><div class="kpi-l">Gagal / Terkunci</div><div class="kpi-n"><?= (int)$stats['fail24'] ?></div><div class="kpi-s">kecurangan tertangkap audit</div></div>
  <div class="kpi gold"><div class="kpi-l">OTP Aktif</div><div class="kpi-n"><?= (int)$stats['aktif'] ?></div><div class="kpi-s">belum dipakai, belum kedaluwarsa</div></div>
  <div class="kpi"><div class="kpi-l">Total Sejak Aktif</div><div class="kpi-n"><?= (int)$stats['total'] ?></div><div class="kpi-s">seluruh permintaan OTP</div></div>
</div>

<div class="panel">
  <h2>Permintaan OTP Terakhir</h2>
  <table>
    <tr><th>Waktu</th><th>Booking</th><th>Telepon</th><th>Kanal</th><th>Percobaan</th><th>Kedaluwarsa</th><th>Status</th></tr>
    <?php if ($otps === []): ?>
      <tr><td colspan="7" class="hint">Belum ada permintaan OTP.</td></tr>
    <?php endif; ?>
    <?php foreach ($otps as $r): ?>
      <tr>
        <td><?= e(tanggal_id((string)$r['createdAt'], true)) ?></td>
        <td><strong><?= e((string)$r['bookingCode']) ?></strong></td>
        <td><code><?= e(portal_mask_phone((string)$r['phone'])) ?></code></td>
        <td><?= e(strtoupper((string)$r['channel'])) ?></td>
        <td><?= (int)$r['attempts'] ?>/5</td>
        <td><?= e(tanggal_id((string)$r['expiresAt'], true)) ?></td>
        <td><span class="chip <?= $r['state'] === 'aktif' ? 'warn' : ($r['state'] === 'dipakai' ? 'ok' : 'err') ?>"><?= e($r['state']) ?></span></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="panel">
  <h2>Jejak Audit Portal (15 Terakhir)</h2>
  <table>
    <tr><th>Waktu</th><th>Aksi</th><th>Aktor</th><th>Ringkasan</th></tr>
    <?php if ($audits === []): ?>
      <tr><td colspan="4" class="hint">Belum ada aktivitas portal tercatat.</td></tr>
    <?php endif; ?>
    <?php foreach ($audits as $a): ?>
      <tr>
        <td><?= e(tanggal_id((string)$a['occurredAt'], true)) ?></td>
        <td><span class="chip <?= $a['actionCode'] === 'PORTAL_OTP_VERIFY_OK' ? 'ok' : ($a['actionCode'] === 'PORTAL_OTP_REQUEST' ? 'warn' : 'err') ?>"><?= e((string)$a['actionCode']) ?></span></td>
        <td><?= e((string)$a['actorName']) ?> (<?= e((string)$a['actorRole']) ?>)</td>
        <td><?= e((string)$a['summary']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <p class="hint">Seluruh aktivitas portal juga tampil di <a href="<?= e(admin_url('/audit')) ?>">Audit Trail</a> — semuanya masuk rantai hash tamper-evident.</p>
</div>
