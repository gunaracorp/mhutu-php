<?php /** MHUTU Admin — Catat pembayaran */ ?>
<div class="panel" style="max-width:760px">
  <h2>Catat Pembayaran Masuk</h2>
  <p class="hint" style="margin-bottom:14px">Sistem otomatis mengalokasikan pembayaran ke invoice (rekonsiliasi), memperbarui status invoice & booking, dan memicu akrual komisi bila booking via agen.</p>
  <?php if (empty($bookings)): ?>
    <div class="alert warn">Tidak ada booking yang menunggu pembayaran.</div>
  <?php else: ?>
    <form class="form" method="post" action="<?= e(admin_url('/pembayaran/save')) ?>">
      <?= csrf_field() ?>
      <label>Booking
        <select name="bookingId" required data-mhutu-select>
          <?php foreach ($bookings as $b): ?>
            <option value="<?= (int)$b['id'] ?>"><?= e($b['code']) ?> — net <?= e(money((int)$b['netAmount'])) ?> (sisa <?= e(money(max(0, (int)$b['sisa']))) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="form-row">
        <label>Jumlah diterima (Rp)<input name="amount" inputmode="numeric" required placeholder="14250000"></label>
        <label>Invoice (opsional)
          <select name="invoiceId" data-mhutu-select>
            <option value="">— alokasi umum —</option>
            <?php foreach (db()->query("SELECT id, number, totalAmount FROM invoices WHERE status IN ('issued','partially_paid') ORDER BY id DESC")->fetchAll() as $iv): ?>
              <option value="<?= (int)$iv['id'] ?>"><?= e($iv['number']) ?> (<?= e(money((int)$iv['totalAmount'])) ?>)</option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="form-row">
        <label>Kanal
          <select name="channel">
            <?php foreach (['transfer_bca', 'va_mandiri', 'tunai', 'gateway'] as $ch): ?>
              <option value="<?= $ch ?>"><?= e(str_replace('_', ' ', $ch)) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Referensi bank/gateway<input name="providerRef" placeholder="BCA 20261225-001"></label>
      </div>
      <label>Catatan<input name="note" placeholder="DP 50% — pelunasan menyusul"></label>
      <button class="btn" type="submit">SIMPAN &amp; REKONSILIASI</button>
    </form>
  <?php endif; ?>
</div>
