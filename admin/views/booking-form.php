<?php /** MHUTU Admin — Form booking */ $r = $row ?? null; ?>
<div class="panel" style="max-width:860px">
  <h2><?= $r ? 'Ubah Booking ' . e($r['code']) : 'Booking Baru' ?></h2>
  <form class="form" method="post" action="<?= e(admin_url('/booking/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($r['id'] ?? 0) ?>">
    <div class="form-row">
      <label>Kloter (harga ikut paket)
        <select name="departureId" required data-mhutu-select>
          <?php foreach ($deps as $dep): ?>
            <option value="<?= (int)$dep['id'] ?>" <?= (int)($r['departureId'] ?? 0) === (int)$dep['id'] ? 'selected' : '' ?>>
              <?= e($dep['code']) ?> — <?= e($dep['pkgName']) ?> (<?= e(money((int)$dep['publishedPriceAmount'])) ?>/jamaah)
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Agen (opsional)
        <select name="agentId" data-mhutu-select>
          <option value="">— Langsung (tanpa agen) —</option>
          <?php foreach ($agents as $ag): ?>
            <option value="<?= (int)$ag['id'] ?>" <?= (int)($r['agentId'] ?? 0) === (int)$ag['id'] ? 'selected' : '' ?>>
              <?= e($ag['displayName']) ?> (<?= $ag['commissionMode'] === 'fixed' ? e(money((int)$ag['commissionFixedAmount'])) . '/booking' : (int)$ag['commissionRateBps'] / 100 . '%' ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <label>Jamaah (Ctrl/⌘+klik untuk pilih banyak)
      <select name="pilgrims[]" multiple size="6" required data-mhutu-select>
        <?php foreach ($pilgrims as $pl): ?>
          <option value="<?= (int)$pl['id'] ?>" <?= in_array((int)$pl['id'], $selected, true) ? 'selected' : '' ?>><?= e($pl['fullName']) ?> — <?= e($pl['phone'] ?: 'tanpa telepon') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="form-row">
      <label>Diskon (Rp)<input name="discount" inputmode="numeric" value="<?= e(money_plain((int)($r['discountAmount'] ?? 0))) ?>"></label>
      <?php if ($r): ?>
        <label>Status
          <select name="status">
            <?php foreach (['draft' => 'Draft', 'pending_payment' => 'Menunggu Bayar', 'confirmed' => 'Konfirmasi', 'cancelled' => 'Batal', 'completed' => 'Selesai'] as $v => $lbl): ?>
              <option value="<?= $v ?>" <?= ($r['status'] ?? '') === $v ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      <?php endif; ?>
    </div>
    <p class="hint">Nilai booking dihitung otomatis: harga paket × jumlah jamaah − diskon. Setelah booking pending_payment, terbitkan invoice lalu catat pembayaran.</p>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">SIMPAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/booking')) ?>">Batal</a>
    </div>
  </form>
</div>
