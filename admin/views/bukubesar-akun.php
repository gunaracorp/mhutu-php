<?php /** MHUTU Admin — Buku per Akun (Batch 2): ledger satu akun + saldo berjalan */ ?>
<div class="panel" style="border-left:4px solid var(--info)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Buku Akun <?= e($acc['code']) ?> — <?= e($acc['name']) ?> <span class="step-tag"><?= e($acc['category']) ?></span></h2>
      <p class="hint" style="margin:6px 0 0">Saldo normal: <strong><?= $acc['normalBalance'] === 'D' ? 'DEBIT' : 'CREDIT' ?></strong> — saldo berjalan mengikuti sifat akun ini.</p>
    </div>
    <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/bukubesar')) ?>">← Buku Besar</a>
  </div>
</div>

<div class="panel">
  <form method="get" action="<?= e(admin_url('/bukubesar/akun/' . rawurlencode($acc['code']))) ?>" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:flex-end">
    <label style="display:flex;flex-direction:column;font-size:12px;font-weight:700;gap:4px">Dari
      <input type="date" name="from" value="<?= e($f['from'] ?? '') ?>" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
    </label>
    <label style="display:flex;flex-direction:column;font-size:12px;font-weight:700;gap:4px">Sampai
      <input type="date" name="to" value="<?= e($f['to'] ?? '') ?>" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
    </label>
    <label style="display:flex;flex-direction:column;font-size:12px;font-weight:700;gap:4px">Cari
      <input name="q" placeholder="nomor jurnal / memo…" value="<?= e($f['q'] ?? '') ?>" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px;min-width:180px">
    </label>
    <button class="btn btn-sm" type="submit">Terapkan</button>
    <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/bukubesar/akun/' . rawurlencode($acc['code']))) ?>">Reset</a>
  </form>

  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Tanggal</th><th>Nomor</th><th style="min-width:240px">Uraian</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Saldo Berjalan</th></tr>
      <tr style="background:#faf7ef;font-style:italic">
        <td colspan="3">Saldo awal<?= $f['from'] !== '' ? ' sebelum ' . e(tanggal_id($f['from'])) : '' ?></td>
        <td class="num">—</td>
        <td class="num">—</td>
        <td class="num"><strong><?= e(money_plain($opening)) ?></strong></td>
      </tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e(tanggal_id($r['entryDate'])) ?></td>
          <td class="mono"><?= e($r['entryNo']) ?></td>
          <td><?= e(excerpt_of((string)$r['memo'], 80)) ?></td>
          <td class="num"><?= (int)$r['debit'] > 0 ? e(money_plain((int)$r['debit'])) : '—' ?></td>
          <td class="num"><?= (int)$r['credit'] > 0 ? e(money_plain((int)$r['credit'])) : '—' ?></td>
          <td class="num"><strong><?= e(money_plain((int)$r['saldo'])) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($rows === []): ?>
        <tr><td colspan="6" class="hint">Belum ada mutasi akun ini pada rentang filter.</td></tr>
      <?php endif; ?>
      <?php if ($rows !== []): ?>
        <tr style="background:#faf7ef;font-weight:800">
          <td colspan="5">SALDO AKHIR</td>
          <td class="num"><?= e(money_plain($saldoAkhir)) ?></td>
        </tr>
      <?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">
    Rumus saldo: akun debit-normal → saldo += debit − credit; akun credit-normal → saldo += credit − debit.
    Maksimum 800 mutasi per tampilan — gunakan filter tanggal untuk akun sibuk.
  </p>
</div>
