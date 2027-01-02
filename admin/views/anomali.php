<?php /** MHUTU Admin — Deteksi anomali keuangan (Batch 2) */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel" style="border-left:4px solid var(--warn)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Deteksi Anomali <span class="step-tag">BATCH 2</span></h2>
      <p class="hint" style="margin:6px 0 0">
        Pemindaian deterministik 6 pola: pembayaran ganda (referensi sama), pembayaran melebihi tagihan,
        lompatan kurs &gt; 5%, kurs PO meleset, invoice lewat jatuh tempo, jurnal tidak seimbang.
        <strong>Bendera hanyalah peringatan — keputusan akhir tetap manusia.</strong>
      </p>
    </div>
    <form method="post" action="<?= e(admin_url('/anomali/scan')) ?>">
      <?= csrf_field() ?>
      <button class="btn" type="submit">PINDAI SEKARANG</button>
    </form>
  </div>
</div>

<div class="cards">
  <div class="kpi red"><div class="kpi-l">Terbuka</div><div class="kpi-n"><?= (int)$counts['terbuka'] ?></div><div class="kpi-s">belum ditinjau staf</div></div>
  <div class="kpi gold"><div class="kpi-l">Severitas Tinggi</div><div class="kpi-n"><?= (int)$counts['tinggi'] ?></div><div class="kpi-s">terbuka & perlu tindakan cepat</div></div>
  <div class="kpi blue"><div class="kpi-l">Ditinjau</div><div class="kpi-n"><?= (int)$counts['ditinjau'] ?></div><div class="kpi-s">sudah dicek manusia</div></div>
  <div class="kpi green"><div class="kpi-l">Diabaikan</div><div class="kpi-n"><?= (int)$counts['diabaikan'] ?></div><div class="kpi-s">dinyatakan bukan masalah</div></div>
</div>

<?php if ($scanned !== null): ?>
  <div class="alert <?= $scanned > 0 ? 'err' : 'ok' ?>">
    Pemindaian selesai: <strong><?= $scanned ?> bendera baru</strong><?= $scanned === 0 ? ' — tidak ada pola mencurigakan baru.' : '.' ?>
  </div>
<?php endif; ?>

<div class="panel">
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
    <form method="get" action="<?= e(admin_url('/anomali')) ?>" style="display:flex;gap:8px">
      <select name="status" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
        <option value="">semua status</option>
        <?php foreach (['terbuka', 'ditinjau', 'diabaikan'] as $st): ?>
          <option value="<?= $st ?>" <?= ($f['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sev" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
        <option value="">semua severitas</option>
        <?php foreach (['tinggi', 'sedang', 'info'] as $sv): ?>
          <option value="<?= $sv ?>" <?= ($f['sev'] ?? '') === $sv ? 'selected' : '' ?>><?= $sv ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm" type="submit">Filter</button>
    </form>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Jenis</th><th>Severitas</th><th style="min-width:280px">Detail</th><th>Referensi</th><th>Terdeteksi</th><th>Status</th><th style="min-width:150px">Tindakan</th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td class="mono"><strong><?= e($r['kind']) ?></strong></td>
          <td><span class="chip <?= $r['severity'] === 'tinggi' ? 'err' : ($r['severity'] === 'sedang' ? 'warn' : 'info') ?>"><?= e($r['severity']) ?></span></td>
          <td><?= e($r['detail']) ?></td>
          <td class="hint mono"><?= e($r['refType']) ?>#<?= e($r['refId']) ?></td>
          <td class="hint"><?= e(tanggal_id($r['createdAt'], true)) ?></td>
          <td><span class="chip <?= $r['status'] === 'terbuka' ? 'warn' : ($r['status'] === 'ditinjau' ? 'info' : 'gray') ?>"><?= e($r['status']) ?></span>
            <?php if (!empty($r['resolvedBy'])): ?><div class="hint">oleh <?= e($r['resolvedBy']) ?></div><?php endif; ?>
          </td>
          <td>
            <?php if ($r['status'] === 'terbuka'): ?>
              <div style="display:flex;gap:6px;flex-wrap:wrap">
                <form method="post" action="<?= e(admin_url('/anomali/resolve')) ?>" style="margin:0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="status" value="ditinjau">
                  <button class="btn btn-sm" type="submit">Ditinjau</button>
                </form>
                <form method="post" action="<?= e(admin_url('/anomali/resolve')) ?>" style="margin:0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="status" value="diabaikan">
                  <button class="btn btn-sm btn-ghost" type="submit">Diabaikan</button>
                </form>
              </div>
            <?php else: ?>
              <span class="hint">selesai <?= !empty($r['resolvedAt']) ? e(tanggal_id($r['resolvedAt'])) : '—' ?></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="7" class="hint">Tidak ada bendera anomali — keuangan tampak bersih sesuai filter.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">
    Prinsip MHUTU: <em>deteksi otomatis, keputusan manusia, jejak penuh</em>. Bendera TIDAK pernah mengubah data
    keuangan secara otomatis — hanya menandai. Semua tinjauan masuk audit trail tamper-evident.
  </p>
</div>
