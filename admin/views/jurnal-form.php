<?php /** MHUTU Admin — Posting jurnal double-entry */ $accs = $accounts ?? []; $n = max(4, count($old['accountCode'] ?? [])); ?>
<div class="panel" style="max-width:900px">
  <h2>Posting Jurnal Umum <span class="step-tag">double-entry</span></h2>
  <?php if (!empty($error)): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <p class="hint" style="margin-bottom:14px">Total DEBIT wajib sama dengan total CREDIT — sistem menolak jurnal tidak seimbang. Ini jantung keuangan bukti-audit MHUTU.</p>
  <form class="form" method="post" action="<?= e(admin_url('/jurnal/save')) ?>">
    <?= csrf_field() ?>
    <label>Memo / uraian<input name="memo" required placeholder="Pembayaran DP booking MHU-2026-0001" value="<?= e($old['memo'] ?? '') ?>"></label>
    <table class="tbl">
      <tr><th style="width:42%">Akun</th><th>Debit (Rp)</th><th>Credit (Rp)</th></tr>
      <?php for ($i = 0; $i < $n; $i++): ?>
        <tr>
          <td>
            <select name="accountCode[]" data-mhutu-select>
              <option value="">— pilih akun —</option>
              <?php foreach ($accs as $a): ?>
                <option value="<?= e($a['code']) ?>" <?= ($old['accountCode'][$i] ?? '') === $a['code'] ? 'selected' : '' ?>><?= e($a['code']) ?> — <?= e($a['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><input name="debit[]" inputmode="numeric" placeholder="0" value="<?= e(money_plain((float)($old['debit'][$i] ?? 0) ?: 0)) ?>"></td>
          <td><input name="credit[]" inputmode="numeric" placeholder="0" value="<?= e(money_plain((float)($old['credit'][$i] ?? 0) ?: 0)) ?>"></td>
        </tr>
      <?php endfor; ?>
    </table>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">POSTING JURNAL</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/jurnal')) ?>">Batal</a>
    </div>
  </form>
</div>
