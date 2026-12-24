<?php /** MHUTU Admin — Daftar agen */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:16px">
    <form method="get" action="<?= e(admin_url('/agen')) ?>" style="display:flex;gap:8px;flex:1;max-width:440px">
      <input name="q" placeholder="Cari nama / kode agen…" value="<?= e($f['q'] ?? '') ?>" style="flex:1;padding:9px 13px;border:1.5px solid #d8ccae;border-radius:10px">
      <button class="btn btn-sm" type="submit">Cari</button>
    </form>
    <a class="btn btn-sm" href="<?= e(admin_url('/agen/new')) ?>">+ Agen Baru</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Kode</th><th>Nama</th><th>Telepon</th><th>Mode Komisi</th><th>Rate</th><th>Target Tahunan</th><th>PPh 23</th><th>Status</th><th></th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td class="mono"><?= e($r['code']) ?></td>
          <td><strong><?= e($r['displayName']) ?></strong></td>
          <td><?= e($r['phone'] ?: '—') ?></td>
          <td><span class="chip info"><?= e($r['commissionMode']) ?></span></td>
          <td class="num"><?= $r['commissionMode'] === 'fixed' ? e(money((int)$r['commissionFixedAmount'])) . '/bk' : (int)$r['commissionRateBps'] / 100 . '%' ?></td>
          <td class="num"><?= e(money((int)$r['annualTargetAmount'])) ?></td>
          <td class="num"><?= (int)$r['taxBps'] / 100 ?>%</td>
          <td><span class="chip <?= $r['status'] === 'aktif' ? 'ok' : 'gray' ?>"><?= e($r['status']) ?></span></td>
          <td><a class="btn btn-sm" href="<?= e(admin_url('/agen/edit/' . $r['id'])) ?>">Ubah</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="9" class="hint">Belum ada agen.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
