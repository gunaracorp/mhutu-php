<?php /** MHUTU Admin — Form terbitkan invoice */ ?>
<div class="panel" style="max-width:680px">
  <h2>Terbitkan Invoice</h2>
  <p class="hint" style="margin-bottom:14px">Invoice dibuat otomatis dari nilai net booking (bruto − diskon). Booking draft otomatis menjadi pending_payment.</p>
  <?php if (empty($bookings)): ?>
    <div class="alert warn">Tidak ada booking yang menunggu tagihan. Buat booking dahulu di menu Booking.</div>
  <?php else: ?>
    <form class="form" method="post" action="<?= e(admin_url('/invoice/save')) ?>">
      <?= csrf_field() ?>
      <label>Booking
        <select name="bookingId" required data-mhutu-select>
          <?php foreach ($bookings as $b): ?>
            <option value="<?= (int)$b['id'] ?>"><?= e($b['code']) ?> — <?= e(money((int)$b['netAmount'])) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn" type="submit">TERBITKAN</button>
    </form>
  <?php endif; ?>
</div>
