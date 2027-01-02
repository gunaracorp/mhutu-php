<?php /** MHUTU Admin — Faktur (cetak) */ ?>
<div class="invoice-doc">
  <div class="inv-head">
    <div>
      <h3>MHUTU</h3>
      <div class="hint"><?= e(setting('site_long')) ?></div>
      <div class="hint"><?= e(setting('address')) ?> · <?= e(setting('phone')) ?> · <?= e(setting('email')) ?></div>
    </div>
    <div style="text-align:end">
      <div class="chip gold" style="font-size:13px;padding:6px 16px">INVOICE</div>
      <div class="mono" style="margin-top:10px;font-size:15px"><strong><?= e($inv['number']) ?></strong></div>
      <div class="hint">Diterbitkan: <?= e(tanggal_id($inv['issuedAt'])) ?></div>
      <div class="hint">Jatuh tempo: <?= e(tanggal_id($inv['dueAt'])) ?></div>
    </div>
  </div>

  <div style="display:flex;justify-content:space-between;gap:20px;margin-bottom:22px;font-size:14px">
    <div>
      <strong>Untuk booking</strong>
      <div class="mono"><?= e($inv['bookingCode'] ?? '—') ?></div>
      <div class="hint">Kloter: <?= e($inv['depCode'] ?? '—') ?> · Paket: <?= e($inv['pkgName'] ?? '—') ?></div>
    </div>
    <div style="text-align:end">
      <span class="chip <?= $inv['status'] === 'paid' ? 'ok' : 'warn' ?>" style="font-size:12px"><?= e(str_replace('_', ' ', (string)$inv['status'])) ?></span>
    </div>
  </div>

  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>#</th><th>Deskripsi</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Jumlah</th></tr>
      <?php foreach ($lines as $l): ?>
        <tr>
          <td><?= (int)$l['lineNo'] ?></td>
          <td><?= e($l['description']) ?></td>
          <td class="num"><?= (int)$l['quantity'] ?></td>
          <td class="num"><?= e(money((int)$l['unitPriceAmount'])) ?></td>
          <td class="num"><?= e(money((int)$l['lineTotalAmount'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div style="max-width:340px;margin-inline-start:auto;margin-top:18px">
    <dl class="fact-list">
      <div><dt>Subtotal</dt><dd><?= e(money((int)$inv['subtotalAmount'])) ?></dd></div>
      <div><dt>Diskon</dt><dd>−<?= e(money((int)$inv['discountAmount'])) ?></dd></div>
      <div><dt><strong>Total</strong></dt><dd><strong><?= e(money((int)$inv['totalAmount'])) ?></strong></dd></div>
      <div><dt>Dibayar</dt><dd class="ok"><?= e(money($paid ?? 0)) ?></dd></div>
      <div><dt>Sisa</dt><dd class="<?= ((int)$inv['totalAmount'] - ($paid ?? 0)) > 0 ? 'warn' : 'ok' ?>"><strong><?= e(money((int)$inv['totalAmount'] - ($paid ?? 0))) ?></strong></dd></div>
    </dl>
  </div>

  <p class="hint" style="margin-top:26px">Dokumen dihasilkan MHUTU v<?= MHUTU_VERSION ?> pada <?= e(date('d-m-Y H:i')) ?> WIB. Pembayaran via transfer terverifikasi sistem rekonsiliasi.</p>
  <button class="btn no-print" style="margin-top:14px" onclick="window.print()">Cetak</button>
  <?php $invId = (int)$inv['id']; // satu bacaan untuk dua tautan (PDF & edit) — jumlah bacaan variabel templat tak bertambah
  ?>
  <a class="btn btn-ghost no-print" style="margin-top:14px;margin-inline-start:8px" href="<?= e(admin_url('/invoice/' . $invId . '/pdf')) ?>">Unduh PDF</a>
  <?php if ($inv['status'] === 'issued' && (int)($paid ?? 0) === 0): ?>
    <a class="btn btn-ghost no-print" style="margin-top:14px;margin-inline-start:8px" href="<?= e(admin_url('/invoice/' . $invId . '/edit')) ?>">Edit Garis Invoice</a>
  <?php endif; ?>
</div>
