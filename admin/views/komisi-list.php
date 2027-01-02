<?php /** MHUTU Admin — Daftar komisi */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
    <h2 style="margin:0">Komisi Agen</h2>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/komisi/tier')) ?>">Tier</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/komisi/permintaan')) ?>">Permintaan Struktur</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/laporan/spt-pph23')) ?>">SPT PPh 23</a>
    </div>
    <form method="get" action="<?= e(admin_url('/komisi')) ?>">
      <select name="status" onchange="this.form.submit()" style="padding:8px 12px;border:1.5px solid #d8ccae;border-radius:10px">
        <option value="">Semua status</option>
        <?php foreach (['accrued' => 'Terakrual', 'paid' => 'Dibayar', 'cancelled' => 'Batal'] as $v => $lbl): ?>
          <option value="<?= $v ?>" <?= ($f['status'] ?? '') === $v ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>Nomor</th><th>Agen</th><th>Booking</th><th>Tier / Jaringan</th><th>Basis</th><th>Rate</th><th>Komisi</th><th>Setelah PPh (est)</th><th>Status</th><th>Aksi</th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td class="mono"><?= e($r['number']) ?></td>
          <td><strong><?= e($r['agentName'] ?? '—') ?></strong></td>
          <td class="mono"><?= e($r['bookingCode'] ?? '—') ?></td>
          <td>
            <?php if (!empty($r['tierName'])): ?>
              <span class="chip <?= str_starts_with((string)$r['tierName'], 'Downline') ? 'info' : 'gold' ?>"><?= e($r['tierName']) ?></span>
            <?php else: ?><span class="hint">rate agen</span><?php endif; ?>
          </td>
          <td class="num"><?= e(money((int)$r['basisAmount'])) ?></td>
          <td class="num"><?= (int)$r['rateBps'] / 100 ?>%</td>
          <td class="num"><strong><?= e(money((int)$r['amount'])) ?></strong></td>
          <td class="num"><?= e(money((int)round((int)$r['amount'] * 0.98))) ?></td>
          <td><span class="chip <?= $r['status'] === 'paid' ? 'ok' : ($r['status'] === 'cancelled' ? 'err' : 'warn') ?>"><?= e($r['status']) ?></span></td>
          <td>
            <?php if ($r['status'] === 'accrued'): ?>
              <form method="post" action="<?= e(admin_url('/komisi/pay')) ?>" onsubmit="return confirm('Tandai komisi ini sudah dibayar?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-ok btn-sm" type="submit">Tandai Dibayar</button>
              </form>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="10" class="hint">Belum ada komisi.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
