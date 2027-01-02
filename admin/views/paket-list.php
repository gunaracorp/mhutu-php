<?php /** MHUTU Admin — Daftar paket */ ?>
<div class="panel">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
    <h2 style="margin:0">Katalog Paket</h2>
    <a class="btn btn-sm" href="<?= e(admin_url('/paket/new')) ?>">+ Paket Baru</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>Kode</th><th>Nama</th><th>Tipe</th><th>Durasi</th><th>Harga</th><th>Hotel Makkah</th><th>Status</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="mono"><?= e($r['code']) ?></td>
          <td><strong><?= e($r['name']) ?></strong></td>
          <td><span class="chip info"><?= e(str_replace('_', ' ', (string)$r['type'])) ?></span></td>
          <td><?= (int)$r['durationDays'] ?> hari</td>
          <td class="num"><?= e(money((int)$r['publishedPriceAmount'])) ?></td>
          <td><?= e($r['hotelMakkah'] ?: '—') ?></td>
          <td><span class="chip <?= $r['status'] === 'published' ? 'ok' : 'gray' ?>"><?= e($r['status']) ?></span></td>
          <td><a class="btn btn-sm" href="<?= e(admin_url('/paket/edit/' . $r['id'])) ?>">Ubah</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows)): ?><tr><td colspan="8" class="hint">Belum ada paket.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
