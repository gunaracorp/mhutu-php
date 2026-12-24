<?php /** MHUTU Admin — Form agen */ $r = $row ?? null; ?>
<div class="panel" style="max-width:760px">
  <h2><?= $r ? 'Ubah Agen' : 'Agen Baru' ?></h2>
  <form class="form" method="post" action="<?= e(admin_url('/agen/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($r['id'] ?? 0) ?>">
    <div class="form-row">
      <label>Kode agen<input name="code" required value="<?= e($r['code'] ?? '') ?>" placeholder="AG-004"></label>
      <label>Nama tampilan<input name="displayName" required value="<?= e($r['displayName'] ?? '') ?>"></label>
      <label>Telepon / WA<input name="phone" inputmode="tel" value="<?= e($r['phone'] ?? '') ?>"></label>
    </div>
    <div class="form-row">
      <label>Mode komisi
        <select name="commissionMode">
          <?php foreach (['rate_bps' => 'Persentase (bps)', 'fixed' => 'Nominal tetap', 'tiered' => 'Bertingkat'] as $v => $lbl): ?>
            <option value="<?= $v ?>" <?= ($r['commissionMode'] ?? '') === $v ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Rate (bps — 250 = 2,5%)<input type="number" name="commissionRateBps" min="0" max="2000" value="<?= (int)($r['commissionRateBps'] ?? 250) ?>"></label>
      <label>Nominal tetap (Rp, mode fixed)<input name="commissionFixedAmount" inputmode="numeric" value="<?= e(money_plain((int)($r['commissionFixedAmount'] ?? 0))) ?>"></label>
    </div>
    <div class="form-row">
      <label>Target penjualan tahunan (Rp)<input name="annualTargetAmount" inputmode="numeric" value="<?= e(money_plain((int)($r['annualTargetAmount'] ?? 0))) ?>"></label>
      <label>Potongan PPh 23 (bps — 200 = 2%)<input type="number" name="taxBps" min="0" max="1000" value="<?= (int)($r['taxBps'] ?? 200) ?>"></label>
      <label>NPWP / NIK<input name="npwp" value="<?= e($r['npwp'] ?? '') ?>"></label>
    </div>
    <div class="form-row">
      <label>Status
        <select name="status">
          <?php foreach (['aktif', 'nonaktif'] as $v): ?>
            <option value="<?= $v ?>" <?= ($r['status'] ?? 'aktif') === $v ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <p class="hint">Komisi dihitung dari pembayaran terekonsiliasi (bukan dari booking mentah) — akurat & audit-ready. Tingkat Silver/Gold/Platinum bisa diatur di tabel commission_tiers (roadmap Batch 8 UI).</p>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">SIMPAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/agen')) ?>">Batal</a>
    </div>
  </form>
</div>
