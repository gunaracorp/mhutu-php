<?php /** MHUTU Admin — Detail jamaah */ ?>
<div class="grid-2">
  <div class="panel">
    <h2>Biodata</h2>
    <dl class="fact-list">
      <div><dt>Nama lengkap</dt><dd><?= e($row['fullName']) ?></dd></div>
      <div><dt>Jenis kelamin</dt><dd><?= e($row['gender'] ?: '—') ?></dd></div>
      <div><dt>Tanggal lahir</dt><dd><?= e(tanggal_id($row['birthDate'])) ?></dd></div>
      <div><dt>Telepon</dt><dd><?= e($row['phone'] ?: '—') ?></dd></div>
      <div><dt>Email</dt><dd><?= e($row['email'] ?: '—') ?></dd></div>
      <div><dt>Paspor</dt><dd class="mono"><?= e($row['passportMasked'] ?: '—') ?> · exp <?= e(tanggal_id($row['passportExpiry'])) ?></dd></div>
      <div><dt>Kontak darurat</dt><dd><?= e($row['emergencyContact'] ?: '—') ?></dd></div>
      <div><dt>Status</dt><dd><span class="chip ok"><?= e($row['recordStatus']) ?></span></dd></div>
    </dl>
    <div style="display:flex;gap:10px;margin-top:18px">
      <a class="btn btn-sm" href="<?= e(admin_url('/jamaah/edit/' . $row['id'])) ?>">Ubah</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/jamaah')) ?>">Kembali</a>
    </div>
  </div>
  <div>
    <div class="panel">
      <h2>Dokumen</h2>
      <div class="tbl-wrap">
        <table class="tbl">
          <tr><th>Jenis</th><th>Status</th><th>Exp.</th></tr>
          <?php foreach ($docs as $d): ?>
            <tr>
              <td><?= e(str_replace('_', ' ', (string)$d['docType'])) ?></td>
              <td><span class="chip <?= $d['status'] === 'terverifikasi' ? 'ok' : ($d['status'] === 'ditolak' ? 'err' : 'warn') ?>"><?= e($d['status']) ?></span></td>
              <td><?= e(tanggal_id($d['expiryDate'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
    <div class="panel">
      <h2>Riwayat Booking</h2>
      <div class="tbl-wrap">
        <table class="tbl">
          <tr><th>Kode</th><th>Paket</th><th>Kloter</th><th>Nilai</th><th>Status</th></tr>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td class="mono"><?= e($b['code']) ?></td>
              <td><?= e($b['pkgName']) ?></td>
              <td><?= e($b['depCode']) ?></td>
              <td class="num"><?= e(money((int)$b['netAmount'])) ?></td>
              <td><span class="chip info"><?= e($b['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($bookings === []): ?><tr><td colspan="5" class="hint">Belum ada booking.</td></tr><?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>
