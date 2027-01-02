<?php /** MHUTU Admin — Buku Besar (Batch 2): seluruh garis jurnal kronologis */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Buku Besar <span class="step-tag">BATCH 2</span></h2>
  <p class="hint" style="margin:6px 0 0">Semua garis jurnal posted dalam urutan kronologis — sumber kebenaran tunggal keuangan. Klik akun untuk buku per akun dengan saldo berjalan.</p>
</div>

<div class="cards">
  <div class="kpi gold"><div class="kpi-l">Baris Ditampilkan</div><div class="kpi-n"><?= count($rows) ?></div><div class="kpi-s">maks 500 baris per tampilan</div></div>
  <div class="kpi blue"><div class="kpi-l">Total Debit</div><div class="kpi-n" style="font-size:19px"><?= e(money($totD)) ?></div><div class="kpi-s">seluruh akun sesuai filter</div></div>
  <div class="kpi green"><div class="kpi-l">Total Credit</div><div class="kpi-n" style="font-size:19px"><?= e(money($totC)) ?></div><div class="kpi-s"><?= $totD === $totC ? 'seimbang — sehat' : 'berbeda — periksa filter rentang' ?></div></div>
  <div class="kpi red"><div class="kpi-l">Selisih</div><div class="kpi-n" style="font-size:19px"><?= e(money(abs($totD - $totC))) ?></div><div class="kpi-s">idealnya Rp 0 (double-entry)</div></div>
</div>

<div class="panel">
  <form method="get" action="<?= e(admin_url('/bukubesar')) ?>" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:flex-end">
    <label style="display:flex;flex-direction:column;font-size:12px;font-weight:700;gap:4px">Akun
      <select name="akun" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px;min-width:220px" data-mhutu-select>
        <option value="">— semua akun —</option>
        <?php foreach ($accounts as $a): ?>
          <option value="<?= e($a['code']) ?>" <?= ($f['akun'] ?? '') === $a['code'] ? 'selected' : '' ?>><?= e($a['code']) ?> — <?= e($a['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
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
    <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/bukubesar')) ?>">Reset</a>
    <a class="btn btn-sm btn-ok" href="<?= e(admin_url('/bukubesar/export') . '?' . http_build_query(array_filter($f, static fn($v) => $v !== ''))) ?>">Ekspor CSV</a>
  </form>

  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Tanggal</th><th>Nomor</th><th style="min-width:220px">Uraian</th><th>Akun</th><th class="num">Debit</th><th class="num">Credit</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= e(tanggal_id($r['entryDate'])) ?></td>
          <td class="mono"><?= e($r['entryNo']) ?></td>
          <td><?= e(excerpt_of((string)$r['memo'], 70)) ?></td>
          <td class="mono"><?= e($r['accountCode']) ?> <span class="hint"><?= e($r['accountName']) ?></span></td>
          <td class="num"><?= (int)$r['debit'] > 0 ? e(money_plain((int)$r['debit'])) : '—' ?></td>
          <td class="num"><?= (int)$r['credit'] > 0 ? e(money_plain((int)$r['credit'])) : '—' ?></td>
          <td><a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/bukubesar/akun/' . rawurlencode($r['accountCode']))) ?>">Buku Akun</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($rows === []): ?>
        <tr><td colspan="7" class="hint">Tidak ada garis jurnal sesuai filter — longgarkan rentang tanggal.</td></tr>
      <?php endif; ?>
      <?php if ($rows !== []): ?>
        <tr style="background:#faf7ef;font-weight:800">
          <td colspan="4">TOTAL (<?= count($rows) ?> baris)</td>
          <td class="num"><?= e(money_plain($totD)) ?></td>
          <td class="num"><?= e(money_plain($totC)) ?></td>
          <td></td>
        </tr>
      <?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">Setiap posting jurnal WAJIB seimbang (debit = credit) — dijaga di form Jurnal Umum. Buku besar adalah turunan baca-saja dari <span class="mono">journal_lines</span>; tidak ada pengeditan manual, hanya bukti-audit.</p>
</div>
