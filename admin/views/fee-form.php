<?php /** MHUTU Admin — Form aturan fee channel + kalkulator (Batch 2) */
$isCalc = !empty($kalkulator);
$channels = ['transfer_bca', 'va_mandiri', 'va_bni', 'va_bri', 'tunai', 'gateway'];
?>
<?php if ($isCalc): ?>
  <div class="panel" style="max-width:760px;border-left:4px solid var(--info)">
    <h2>Kalkulator Fee — <?= e($row['channel'] ?? '—') ?></h2>
    <form class="form" method="get" action="<?= e(admin_url('/fee/kalkulator')) ?>" style="display:flex;gap:10px;align-items:flex-end">
      <input type="hidden" name="feeId" value="<?= (int)($row['id'] ?? 0) ?>">
      <label style="flex:1">Nominal transfer (Rp)<input name="amount" inputmode="numeric" value="<?= e(money_plain((int)($calcAmount ?? 0)) ?: '') ?>" placeholder="mis. 10.000.000"></label>
      <button class="btn" type="submit">HITUNG</button>
    </form>
    <?php if (!empty($calc)): ?>
      <div class="cards" style="margin-top:16px">
        <div class="kpi blue"><div class="kpi-l">Nominal Kotor</div><div class="kpi-n" style="font-size:19px"><?= e(money($calc['gross'])) ?></div></div>
        <div class="kpi red"><div class="kpi-l">Fee Channel</div><div class="kpi-n" style="font-size:19px"><?= e(money($calc['fee'])) ?></div><div class="kpi-s"><?= (int)($row['feeBps'] ?? 0) / 100 ?>% + <?= e(money((int)($row['fixedFeeAmount'] ?? 0))) ?></div></div>
        <div class="kpi green"><div class="kpi-l">Diterima Bersih</div><div class="kpi-n" style="font-size:19px"><?= e(money($calc['net'])) ?></div><div class="kpi-s">masuk kas dalam <?= (int)($row['settlementDays'] ?? 0) ?> hari</div></div>
      </div>
    <?php endif; ?>
    <p style="margin-top:16px"><a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/fee')) ?>">← Daftar aturan fee</a></p>
  </div>
<?php else: ?>
<div class="panel" style="max-width:820px">
  <h2><?= !empty($row['id']) ? 'Ubah Aturan Fee' : 'Aturan Fee Baru' ?> <span class="step-tag">fee = bps + tetap</span></h2>
  <?php if (!empty($error)): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <p class="hint" style="margin-bottom:14px">Contoh: VA Mandiri fee Rp4.000 tetap → bps 0, tetap 4.000. Gateway 2,9% + Rp2.500 → bps 290, tetap 2.500.</p>
  <form class="form" method="post" action="<?= e(admin_url('/fee/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($row['id'] ?? 0) ?>">
    <label>Channel pembayaran
      <select name="channel" required>
        <?php foreach ($channels as $ch): ?>
          <option value="<?= e($ch) ?>" <?= ($old['channel'] ?? $row['channel'] ?? '') === $ch ? 'selected' : '' ?>><?= e($ch) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div style="display:flex;gap:16px;flex-wrap:wrap">
      <label style="flex:1;min-width:180px">Fee variabel (bps)<input name="feeBps" inputmode="numeric" value="<?= e((string)($old['feeBps'] ?? $row['feeBps'] ?? 0)) ?>" placeholder="290 = 2,9%"></label>
      <label style="flex:1;min-width:180px">Fee tetap (Rp)<input name="fixedFeeAmount" inputmode="numeric" value="<?= e(money_plain((float)($old['fixedFeeAmount'] ?? $row['fixedFeeAmount'] ?? 0)) ?: '0') ?>"></label>
      <label style="flex:1;min-width:180px">Settlement (hari)<input name="settlementDays" inputmode="numeric" value="<?= e((string)($old['settlementDays'] ?? $row['settlementDays'] ?? 1)) ?>"></label>
    </div>
    <label style="display:flex;gap:8px;align-items:center">
      <input type="checkbox" name="active" value="1" <?= (int)($old['active'] ?? $row['active'] ?? 1) ? 'checked' : '' ?>> Aturan aktif
    </label>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">SIMPAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/fee')) ?>">Batal</a>
    </div>
  </form>
</div>
<?php endif; ?>
