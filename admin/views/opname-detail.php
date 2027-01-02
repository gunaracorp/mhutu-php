<?php /** MHUTU Admin — Detail Stock Opname (Batch 5) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Opname <?= e($opn['number']) ?> — <?= e($opn['warehouseCode'] ?? '') ?> <span class="step-tag">BATCH 5</span></h2>
      <p class="hint" style="margin:6px 0 0">
        Tanggal <?= e(tanggal_id($opn['opnameDate'])) ?> · status <?= e($opn['status']) ?> · pencatat <?= e($opn['createdByName'] ?? '—') ?>
        <?php if (!empty($opn['note'])): ?> · <?= e($opn['note']) ?><?php endif; ?>
      </p>
    </div>
    <a class="btn btn-ghost" href="<?= e(admin_url('/gudang/opname')) ?>">← Daftar Opname</a>
  </div>
</div>

<div class="panel">
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>Item</th><th class="num">Saldo Sistem</th><th class="num">Hitungan Fisik</th><th class="num">Selisih</th><th>Penyesuaian</th></tr>
      <?php foreach ($lines as $l): ?>
        <tr>
          <td class="mono"><strong><?= e($l['itemSku'] ?? '?') ?></strong> <span class="hint"><?= e($l['itemName'] ?? '') ?></span></td>
          <td class="num"><?= (int)$l['systemQty'] ?> <?= e($l['itemUnit'] ?? '') ?></td>
          <td class="num"><?= (int)$l['countedQty'] ?> <?= e($l['itemUnit'] ?? '') ?></td>
          <td class="num"><span class="chip <?= (int)$l['diffQty'] === 0 ? 'ok' : ((int)$l['diffQty'] > 0 ? 'info' : 'err') ?>"><?= (int)$l['diffQty'] > 0 ? '+' : '' ?><?= (int)$l['diffQty'] ?></span></td>
          <td class="hint"><?= e($l['note'] ?? '—') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($lines === []): ?><tr><td colspan="5" class="hint">Tidak ada baris opname.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">
    Nilai selisih juga berdampak keuangan: persediaan (1-1500) ikut berubah sesuai harga pokok item —
    penyesuaian tercatat sebagai mutasi PENYESUAIAN dengan saldo akhir eksplisit, bukan pengeditan langsung.
  </p>
</div>
