<?php /** MHUTU Admin — Jurnal umum */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:16px">
    <form method="get" action="<?= e(admin_url('/jurnal')) ?>" style="display:flex;gap:8px;flex:1;max-width:440px">
      <input name="q" placeholder="Cari nomor / memo jurnal…" value="<?= e($f['q'] ?? '') ?>" style="flex:1;padding:9px 13px;border:1.5px solid #d8ccae;border-radius:10px">
      <button class="btn btn-sm" type="submit">Cari</button>
    </form>
    <a class="btn btn-sm" href="<?= e(admin_url('/jurnal/new')) ?>">+ Posting Jurnal</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Nomor</th><th>Tanggal</th><th>Memo</th><th>Sumber</th><th>Status</th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <?php $lines = journal_lines_of((int)$r['id']); $tot = array_sum(array_map(fn($l) => (int)$l['debit'], $lines)); ?>
        <tr>
          <td class="mono"><strong><?= e($r['number']) ?></strong></td>
          <td><?= e(tanggal_id($r['entryDate'])) ?></td>
          <td>
            <?= e($r['memo']) ?>
            <?php if ($lines !== []): ?>
              <div class="hint mono" style="margin-top:4px"><?= e(implode(' · ', array_map(fn($l) => $l['accountCode'] . ' ' . ($l['debit'] > 0 ? 'D ' . money_plain((int)$l['debit']) : 'K ' . money_plain((int)$l['credit'])), $lines))) ?></div>
            <?php endif; ?>
          </td>
          <td><span class="chip info"><?= e($r['source']) ?></span></td>
          <td><span class="chip ok"><?= e($r['status']) ?> · <?= e(money($tot)) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="5" class="hint">Belum ada jurnal.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
