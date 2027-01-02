<?php /** MHUTU Admin — Struktur downline 3 level + portal agen (target vs realisasi) (Batch 4) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Struktur Downline — <strong><?= e($ag['displayName']) ?></strong> <span class="chip gold mono"><?= e($ag['code']) ?></span></h2>
      <p class="hint" style="margin:6px 0 0">
        Mode komisi: <?= e($ag['commissionMode']) ?> ·
        target tahunan <?= e(money((int)$ag['annualTargetAmount'])) ?> ·
        PPh 23 <?= (int)$ag['taxBps'] / 100 ?>% ·
        jaringan hulu-hilir MOU <strong>muhdin.id</strong>
      </p>
    </div>
    <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/agen')) ?>">← Daftar Agen</a>
  </div>
  <?php if (!empty($saved)): ?><div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">Usulan tersimpan — menunggu approval level 1 di menu Permintaan Komisi.</div><?php endif; ?>
  <?php if (!empty($err)): ?><div style="margin-top:10px;background:#fdecea;color:#b3261e;font-weight:800;padding:10px 16px;border-radius:10px"><?= e((string)$err) ?></div><?php endif; ?>
</div>

<div class="cards">
  <div class="kpi gold"><div class="kpi-l">Target Tahunan</div><div class="kpi-n"><?= e(money($dash['target'] ?? 0)) ?></div><div class="kpi-s">annualTargetAmount</div></div>
  <div class="kpi blue"><div class="kpi-l">Realisasi Penjualan YTD</div><div class="kpi-n"><?= e(money($dash['sales'] ?? 0)) ?></div><div class="kpi-s"><?= (int)($dash['pct'] ?? 0) ?>% dari target</div></div>
  <div class="kpi green"><div class="kpi-l">Komisi Terakrual YTD</div><div class="kpi-n"><?= e(money($dash['commissionTotal'] ?? 0)) ?></div><div class="kpi-s"><?= (int)($dash['commissionCount'] ?? 0) ?> transaksi</div></div>
  <div class="kpi"><div class="kpi-l">Tier Saat Ini</div><div class="kpi-n"><?= e($dash['tier']['name'] ?? '—') ?></div><div class="kpi-s">basis kumulatif <?= e(money_plain($dash['basis'] ?? 0)) ?></div></div>
</div>

<div class="panel">
  <h2>Progres Target vs Realisasi <span class="step-tag"><?= (int)($dash['pct'] ?? 0) ?>%</span></h2>
  <div style="background:#e8ecf2;border-radius:999px;height:16px;overflow:hidden">
    <div style="background:<?= (int)($dash['pct'] ?? 0) >= 100 ? 'var(--ok)' : 'linear-gradient(90deg,var(--gold-2),var(--gold))' ?>;height:16px;width:<?= min(100, (int)($dash['pct'] ?? 0)) ?>%;border-radius:999px;transition:width .4s"></div>
  </div>
  <p class="hint" style="margin-top:8px">
    Realisasi dihitung dari penjualan booking berstatus sah tahun berjalan (<?= e(money($dash['sales'] ?? 0)) ?> dari target <?= e(money($dash['target'] ?? 0)) ?>) ·
    downline aktif di bawahnya: <strong><?= (int)($dash['downlineCount'] ?? 0) ?></strong>
  </p>
</div>

<div class="panel">
  <h2>Pohon Jaringan (3 Level)</h2>
  <?php if ($tree): ?>
    <div style="display:flex;flex-direction:column;gap:10px">
      <?php foreach ($tree as $l1): ?>
        <div style="border:1.5px solid var(--gold);border-radius:12px;padding:12px 14px;background:rgba(201,162,39,.06)">
          <strong>L1 · <?= e($l1['displayName']) ?></strong>
          <span class="hint mono"> <?= e($l1['code']) ?></span> · <?= (int)$l1['bps'] ?> bps
          <?php if ($l1['children']): ?>
            <div style="margin:10px 0 0 18px;display:flex;flex-direction:column;gap:8px">
              <?php foreach ($l1['children'] as $l2): ?>
                <div style="border:1px solid var(--line);border-radius:10px;padding:10px 12px">
                  <strong>L2 · <?= e($l2['displayName']) ?></strong>
                  <span class="hint mono"> <?= e($l2['code']) ?></span> · <?= (int)$l2['bps'] ?> bps
                  <?php if ($l2['children']): ?>
                    <div style="margin:8px 0 0 18px;display:flex;flex-direction:column;gap:6px">
                      <?php foreach ($l2['children'] as $l3): ?>
                        <div style="border:1px dashed var(--line);border-radius:8px;padding:8px 10px">
                          <strong>L3 · <?= e($l3['displayName']) ?></strong>
                          <span class="hint mono"> <?= e($l3['code']) ?></span> · <?= (int)$l3['bps'] ?> bps
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="hint">Belum ada downline di bawah agen ini.</p>
  <?php endif; ?>
</div>

<div class="panel">
  <h2>Struktur Milik Agen Ini (sebagai downline)</h2>
  <?php if ($structures): ?>
    <div class="tbl-wrap">
      <table class="tbl" data-mhutu-table>
        <tr><th>Level</th><th>Upline</th><th>Bps</th><th>Status</th></tr>
        <?php foreach ($structures as $s): ?>
          <tr>
            <td><span class="chip info">L<?= (int)$s['level'] ?></span></td>
            <td><?= e($s['uplineName'] ?? '—') ?> <span class="hint mono"><?= e($s['uplineCode'] ?? '') ?></span></td>
            <td class="num"><?= (int)$s['bps'] ?> bps</td>
            <td><?= (int)$s['active'] === 1 ? '<span class="chip ok">AKTIF</span>' : '<span class="chip gray">NONAKTIF</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php else: ?>
    <p class="hint">Agen ini belum tersambung ke jaringan (tidak punya upline).</p>
  <?php endif; ?>
</div>

<?php if ($structures): ?>
<div class="panel">
  <h2>Ajukan Perubahan Struktur</h2>
  <form method="post" action="<?= e(admin_url('/agen/struktur/usulkan')) ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="downlineAgentId" value="<?= (int)$ag['id'] ?>">
    <div class="form-row">
      <label>Jenis perubahan
        <select name="action">
          <option value="change_bps">Ubah bps komisi</option>
          <option value="change_level">Ubah level downline (1–3)</option>
        </select>
      </label>
      <label>bps diusulkan (0–2000)<input type="number" name="proposedBps" min="0" max="2000" value="<?= (int)($structures[0]['bps'] ?? 50) ?>"></label>
      <label>Level diusulkan (1–3)<input type="number" name="proposedLevel" min="1" max="3" value="<?= (int)($structures[0]['level'] ?? 1) ?>"></label>
    </div>
    <label>Alasan (wajib — jejak keputusan approval 2 level)
      <textarea name="reason" rows="3" required placeholder="mis. Performa penjualan Q3 naik 40% sesuai kesepakatan MOU muhdin.id ..."></textarea>
    </label>
    <p class="hint">Alur: usulan → <strong>approval L1</strong> → <strong>approval L2</strong> → diterapkan otomatis ke struktur aktif. Semua tahap tercatat di audit trail.</p>
    <div><button class="btn" type="submit">USULKAN PERUBAHAN</button></div>
  </form>
</div>
<?php endif; ?>
