<?php /** MHUTU Admin — Daftar booking */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:16px">
    <form method="get" action="<?= e(admin_url('/booking')) ?>" style="display:flex;gap:8px;flex:1;max-width:440px">
      <input name="q" placeholder="Cari kode booking…" value="<?= e($f['q'] ?? '') ?>" style="flex:1;padding:9px 13px;border:1.5px solid #d8ccae;border-radius:10px">
      <button class="btn btn-sm" type="submit">Cari</button>
    </form>
    <a class="btn btn-sm" href="<?= e(admin_url('/booking/new')) ?>">+ Booking Baru</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Kode</th><th>Paket</th><th>Kloter</th><th>Agen</th><th>Nilai Net</th><th>Status</th><th>Dibuat</th><th></th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td class="mono"><strong><?= e($r['code']) ?></strong></td>
          <td><?= e($r['pkgName'] ?? '—') ?></td>
          <td><?= e($r['depCode'] ?? '—') ?></td>
          <td><?= e($r['agentName'] ?? 'langsung') ?></td>
          <td class="num"><?= e(money((int)$r['netAmount'])) ?></td>
          <td><span class="chip <?= in_array($r['status'], ['confirmed', 'completed']) ? 'ok' : ($r['status'] === 'cancelled' ? 'err' : 'warn') ?>"><?= e(str_replace('_', ' ', (string)$r['status'])) ?></span></td>
          <td><?= e(tanggal_id($r['createdAt'])) ?></td>
          <td><a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/booking/' . $r['id'])) ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="8" class="hint">Tidak ada booking.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
