<?php /** MHUTU Admin — Daftar agen (dengan portal target vs realisasi, Batch 4) */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:16px">
    <form method="get" action="<?= e(admin_url('/agen')) ?>" style="display:flex;gap:8px;flex:1;max-width:440px">
      <input name="q" placeholder="Cari nama / kode agen…" value="<?= e($f['q'] ?? '') ?>" style="flex:1;padding:9px 13px;border:1.5px solid #d8ccae;border-radius:10px">
      <button class="btn btn-sm" type="submit">Cari</button>
    </form>
    <a class="btn btn-sm" href="<?= e(admin_url('/agen/new')) ?>">+ Agen Baru</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Kode</th><th>Nama</th><th>Telepon</th><th>Mode Komisi</th><th>Rate</th><th>Target vs Realisasi (YTD)</th><th>PPh 23</th><th>Status</th><th></th></tr>
      <?php foreach ($d['rows'] as $r): $dash = agent_dashboard_data((int)$r['id']); ?>
        <tr>
          <td class="mono"><?= e($r['code']) ?></td>
          <td><strong><?= e($r['displayName']) ?></strong></td>
          <td><?= e($r['phone'] ?: '—') ?></td>
          <td><span class="chip info"><?= e($r['commissionMode']) ?></span></td>
          <td class="num"><?= $r['commissionMode'] === 'fixed' ? e(money((int)$r['commissionFixedAmount'])) . '/bk' : (int)$r['commissionRateBps'] / 100 . '%' ?></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px;min-width:170px">
              <div style="background:#e8ecf2;border-radius:999px;height:8px;min-width:60px;flex:1;max-width:110px">
                <div style="background:<?= ($dash['pct'] ?? 0) >= 100 ? 'var(--ok)' : 'var(--gold)' ?>;height:8px;border-radius:999px;width:<?= min(100, (int)($dash['pct'] ?? 0)) ?>%"></div>
              </div>
              <span class="hint"><?= (int)($dash['pct'] ?? 0) ?>%</span>
            </div>
            <span class="hint" style="display:block"><?= e(money($dash['sales'] ?? 0)) ?> / <?= e(money((int)$r['annualTargetAmount'])) ?></span>
          </td>
          <td class="num"><?= (int)$r['taxBps'] / 100 ?>%</td>
          <td><span class="chip <?= $r['status'] === 'aktif' ? 'ok' : 'gray' ?>"><?= e($r['status']) ?></span></td>
          <td style="display:flex;gap:6px">
            <a class="btn btn-sm" href="<?= e(admin_url('/agen/downline/' . $r['id'])) ?>">Downline</a>
            <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/agen/edit/' . $r['id'])) ?>">Ubah</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="9" class="hint">Belum ada agen.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
