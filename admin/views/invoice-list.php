<?php /** MHUTU Admin — Daftar invoice */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:16px">
    <form method="get" action="<?= e(admin_url('/invoice')) ?>" style="display:flex;gap:8px;flex:1;max-width:440px">
      <input name="q" placeholder="Cari nomor invoice…" value="<?= e($f['q'] ?? '') ?>" style="flex:1;padding:9px 13px;border:1.5px solid #d8ccae;border-radius:10px">
      <button class="btn btn-sm" type="submit">Cari</button>
    </form>
    <a class="btn btn-sm" href="<?= e(admin_url('/invoice/new')) ?>">+ Terbitkan Invoice</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Nomor</th><th>Booking</th><th>Bruto</th><th>Diskon</th><th>Total</th><th>Jatuh Tempo</th><th>Status</th><th></th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td class="mono"><strong><?= e($r['number']) ?></strong></td>
          <td class="mono"><?= e($r['bookingCode'] ?? '—') ?></td>
          <td class="num"><?= e(money((int)$r['subtotalAmount'])) ?></td>
          <td class="num"><?= e(money((int)$r['discountAmount'])) ?></td>
          <td class="num"><strong><?= e(money((int)$r['totalAmount'])) ?></strong></td>
          <td><?= e(tanggal_id($r['dueAt'])) ?></td>
          <td><span class="chip <?= $r['status'] === 'paid' ? 'ok' : ($r['status'] === 'void' ? 'err' : 'warn') ?>"><?= e(str_replace('_', ' ', (string)$r['status'])) ?></span></td>
          <td class="nw"><a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/invoice/' . $r['id'])) ?>">Cetak</a> <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/invoice/' . (int)$r['id'] . '/pdf')) ?>">PDF</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="8" class="hint">Tidak ada invoice.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
