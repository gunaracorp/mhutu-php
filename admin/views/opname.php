<?php /** MHUTU Admin — Stock Opname (Batch 5) */ $msg = $msg ?? null; ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Stock Opname <span class="step-tag">BATCH 5</span></h2>
  <p class="hint" style="margin:6px 0 0">
    Hitung fisik per gudang, sistem bandingkan dengan saldo buku, dan <strong>selisih otomatis menjadi PENYESUAIAN berjejak</strong>
    (bukan edit diam-diam). Angka buku lama tetap terlihat di baris opname: sistem, fisik, selisih — tiga angka jujur berdampingan.
  </p>
</div>

<?php if ($msg !== null): ?>
  <div class="alert <?= $msg === 'ok' ? 'ok' : 'err' ?>"><?= $msg === 'ok' ? 'Opname tersimpan — selisih dipesuaikan dengan jejak mutasi.' : e((string)$msg) ?></div>
<?php endif; ?>

<div class="panel">
  <h2>1 · Opname Baru</h2>
  <form class="form" method="post" action="<?= e(admin_url('/gudang/opname/save')) ?>">
    <?= csrf_field() ?>
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <label style="min-width:220px">Gudang
        <select name="warehouseId">
          <?php foreach ($warehouses as $w): ?>
            <option value="<?= (int)$w['id'] ?>"><?= e($w['code']) ?> — <?= e($w['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label style="flex:1;min-width:240px">Catatan<input name="note" placeholder="mis. opname akhir bulan — tim A"></label>
    </div>
    <div class="tbl-wrap" style="margin-top:12px">
      <table class="tbl">
        <tr><th>Item</th><th class="num">Saldo Sistem</th><th class="num" style="width:150px">Hitungan Fisik</th></tr>
        <?php foreach ($items as $it): ?>
          <tr>
            <td class="mono"><strong><?= e($it['sku']) ?></strong> <span class="hint"><?= e($it['name']) ?></span></td>
            <td class="num"><?= (int)$it['qtyOnHand'] ?> <?= e($it['unit']) ?></td>
            <td><input name="counted[<?= (int)$it['id'] ?>]" inputmode="numeric" value="<?= (int)$it['qtyOnHand'] ?>"></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($items === []): ?><tr><td colspan="3" class="hint">Belum ada item inventori.</td></tr><?php endif; ?>
      </table>
    </div>
    <p class="hint">Kosongkan biarkan angka sistem bila item tidak dihitung. Angka fisik = jumlah nyata di rak (boleh minus tidak).</p>
    <button class="btn" type="submit" style="margin-top:8px">SIMPAN OPNAME</button>
  </form>
</div>

<div class="panel">
  <h2>2 · Riwayat Opname</h2>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Nomor</th><th>Gudang</th><th>Tanggal</th><th class="num">Item Dihitung</th><th class="num">Selisih</th><th>Status</th><th>Pencatat</th><th></th></tr>
      <?php foreach ($data['rows'] as $r): ?>
        <tr>
          <td class="mono"><strong><?= e($r['number']) ?></strong></td>
          <td><?= e($r['warehouseCode'] ?? '—') ?> <span class="hint"><?= e($r['warehouseName'] ?? '') ?></span></td>
          <td><?= e(tanggal_id($r['opnameDate'])) ?></td>
          <td class="num"><?= (int)$r['lineCount'] ?></td>
          <td class="num"><span class="chip <?= (int)$r['diffCount'] > 0 ? 'warn' : 'ok' ?>"><?= (int)$r['diffCount'] ?></span></td>
          <td><span class="chip <?= $r['status'] === 'selesai' ? 'ok' : 'info' ?>"><?= e($r['status']) ?></span></td>
          <td class="hint"><?= e($r['createdByName'] ?? '—') ?></td>
          <td><a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/gudang/opname/' . (int)$r['id'])) ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($data['rows'] === []): ?><tr><td colspan="8" class="hint">Belum ada opname — lakukan opname pertama di atas.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
