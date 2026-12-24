<?php /** MHUTU Admin — Kurs manual & revaluasi valas (Batch 2) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Kurs & Revaluasi Valas <span class="step-tag">BATCH 2</span></h2>
  <p class="hint" style="margin:6px 0 0">
    Kurs <strong>manual terdokumentasi</strong> (SAR/USD/lainnya) + revaluasi eksposur PO supplier valas
    dengan jurnal otomatis. Sumber kurs WAJIB dicatat (mis. "BI mid 25/12" atau nilai kontrak) —
    prinsip <em>explainable accounting</em> MHUTU.
  </p>
</div>

<?php if (!empty($saved)): ?><div class="alert ok">Kurs tersimpan dan masuk riwayat.</div><?php endif; ?>
<?php if (!empty($err)): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
<?php if (!empty($rerr)): ?><div class="alert err"><?= e($rerr) ?></div><?php endif; ?>
<?php if (!empty($rok)): ?><div class="alert ok">Revaluasi sukses: <strong><?= e($rok) ?></strong></div><?php endif; ?>

<div class="panel">
  <h2>1 · Catat Kurs Manual</h2>
  <form class="form" method="post" action="<?= e(admin_url('/kurs/save')) ?>" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <?= csrf_field() ?>
    <label style="min-width:130px">Mata uang
      <select name="currency" required>
        <option value="SAR">SAR (Riyal Saudi)</option>
        <option value="USD">USD (Dollar AS)</option>
        <option value="MYR">MYR (Ringgit)</option>
        <option value="EGP">EGP (Pound Mesir)</option>
      </select>
      <span class="hint">Butuh mata uang lain? Pakai halaman ini berulang kali per kode ISO 3 huruf lewat PO — kode bebas 3 huruf.</span>
    </label>
    <label style="min-width:170px">Kurs ke IDR (Rp)<input name="rateToIdr" inputmode="numeric" required placeholder="mis. 4300"></label>
    <label style="min-width:150px">Berlaku per<input type="date" name="asOf" value="<?= date('Y-m-d') ?>" required></label>
    <label style="flex:1;min-width:240px">Sumber / catatan wajib<input name="note" placeholder="mis. BI mid rate 25/12 atau lampiran kontrak PO #12"></label>
    <button class="btn" type="submit">SIMPAN KURS</button>
  </form>
  <div class="tbl-wrap" style="margin-top:16px">
    <table class="tbl">
      <tr><th>Mata Uang</th><th class="num">Kurs ke IDR</th><th>Berlaku per</th><th>Sumber</th><th>Dicatat</th></tr>
      <?php foreach ($rates as $r): ?>
        <tr>
          <td class="mono"><strong><?= e($r['currency']) ?></strong></td>
          <td class="num"><?= e(money_plain((int)$r['rateToIdr'])) ?></td>
          <td><?= e(tanggal_id($r['asOf'])) ?></td>
          <td class="hint"><?= e($r['source'] ?: '—') ?></td>
          <td class="hint"><?= e(tanggal_id($r['createdAt'], true)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($rates === []): ?><tr><td colspan="5" class="hint">Belum ada kurs — catat kurs pertama di atas.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<div class="panel">
  <h2>2 · Eksposur Valas Terbuka (PO Supplier)</h2>
  <?php if ($exposure === []): ?>
    <p class="hint">Belum ada PO supplier ber mata uang asing yang terbuka. Eksposur akan muncul otomatis begitu PO valas dibuat (Batch 5 — 3-way match).</p>
  <?php else: ?>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Mata Uang</th><th class="num">Eksposur</th><th class="num">Kurs Tertimbang PO</th><th class="num">Kurs Terbaru</th><th>Basis Kurs</th><th class="num">Nilai Buku (Rp)</th></tr>
      <?php foreach ($exposure as $x): $delta = (int)$x['rateNew'] - (int)$x['ratePrev']; ?>
        <tr>
          <td class="mono"><strong><?= e($x['currency']) ?></strong></td>
          <td class="num"><?= e(money_plain($x['fx'])) ?> <?= e($x['currency']) ?></td>
          <td class="num"><?= e(money_plain($x['ratePrev'])) ?></td>
          <td class="num"><?= $x['rateNew'] > 0 ? e(money_plain($x['rateNew'])) : '<span class="chip warn">belum ada</span>' ?></td>
          <td class="hint"><?= !empty($x['asOfLatest']) ? e(tanggal_id($x['asOfLatest'])) : '—' ?></td>
          <td class="num"><?= e(money_plain($x['idrBooked'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <?php endif; ?>

  <h2 style="margin-top:20px">3 · Jalankan Revaluasi</h2>
  <p class="hint" style="margin-bottom:10px">Selisih = eksposur × (kurs baru − kurs tertimbang PO). <strong>Positif = rugi kurs</strong> (Dr Beban Lain-lain / Cr Utang Supplier); negatif = laba kurs (Dr Utang Supplier / Cr Pendapatan Lain-lain). Jurnal otomatis seimbang & masuk audit trail.</p>
  <form class="form" method="post" action="<?= e(admin_url('/kurs/reval')) ?>" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <?= csrf_field() ?>
    <label style="min-width:130px">Mata uang
      <select name="currency" required>
        <?php foreach ($exposure as $x): ?>
          <option value="<?= e($x['currency']) ?>"><?= e($x['currency']) ?> (<?= e(money_plain($x['fx'])) ?>)</option>
        <?php endforeach; ?>
        <option value="SAR">SAR</option>
        <option value="USD">USD</option>
      </select>
    </label>
    <label style="min-width:150px">Per tanggal<input type="date" name="asOf" value="<?= date('Y-m-d') ?>" required></label>
    <label style="flex:1;min-width:220px">Label (opsional)<input name="label" placeholder="mis. Revaluasi bulanan Desember"></label>
    <button class="btn" type="submit">REVALUASI & POSTING JURNAL</button>
  </form>
</div>

<div class="panel">
  <h2>4 · Riwayat Revaluasi</h2>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Label</th><th>Per</th><th class="num">Nilai Selisih</th><th>Jurnal</th><th>Status</th><th>Oleh</th></tr>
      <?php foreach ($runs as $run): ?>
        <tr>
          <td><?= e($run['label']) ?></td>
          <td><?= e(tanggal_id($run['asOf'])) ?></td>
          <td class="num"><strong style="color:<?= (int)$run['gainLossAmount'] >= 0 ? 'var(--warn)' : 'var(--ok)' ?>">
            <?= (int)$run['gainLossAmount'] >= 0 ? 'RUGI ' : 'LABA ' ?><?= e(money_plain(abs((int)$run['gainLossAmount']))) ?></strong></td>
          <td class="mono"><?= e($run['journalRef'] ?: '—') ?></td>
          <td><span class="chip <?= $run['status'] === 'completed' ? 'ok' : 'gray' ?>"><?= e($run['status']) ?></span></td>
          <td class="hint"><?= e($run['createdByName'] ?: '—') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($runs === []): ?><tr><td colspan="6" class="hint">Belum ada revaluasi dijalankan.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
