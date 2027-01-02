<?php /** MHUTU Admin — Daftar keberangkatan */ ?>
<div class="panel">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
    <h2 style="margin:0">Kloter / Keberangkatan</h2>
    <a class="btn btn-sm" href="<?= e(admin_url('/keberangkatan/new')) ?>">+ Keberangkatan Baru</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>Kode</th><th>Paket</th><th>Berangkat</th><th>Kembali</th><th>Kursi</th><th>Terisi</th><th>Sisa</th><th>Status</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="mono"><?= e($r['code']) ?></td>
          <td><?= e($r['pkgName'] ?? '—') ?><span class="hint"> (<?= e($r['pkgCode'] ?? '') ?>)</span></td>
          <td class="nw"><?= tanggal_id_hijri($r['departureDate'], '') ?></td>
          <td class="nw"><?= tanggal_id_hijri($r['returnDate'], '') ?></td>
          <td class="num"><?= (int)$r['capacity'] ?></td>
          <td class="num"><?= (int)$r['reserved'] ?></td>
          <td class="num"><strong><?= max(0, (int)$r['capacity'] - (int)$r['reserved']) ?></strong></td>
          <td><span class="chip <?= $r['status'] === 'open' ? 'ok' : 'gray' ?>"><?= e($r['status']) ?></span></td>
          <td><a class="btn btn-sm" href="<?= e(admin_url('/keberangkatan/edit/' . $r['id'])) ?>">Ubah</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows)): ?><tr><td colspan="9" class="hint">Belum ada kloter.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
