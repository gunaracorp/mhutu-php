<?php /** MHUTU Admin — Gudang & inventori + mutasi (Batch 5) */ $msg = $msg ?? null; ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Gudang & Inventori <span class="step-tag">BATCH 5</span></h2>
  <p class="hint" style="margin:6px 0 0">
    Satu pintu untuk semua pergerakan stok: MASUK, KELUAR, MUTASI antar gudang (mencatat dua jejak berpasangan dengan satu nomor referensi),
    dan PENYESUAIAN opname. Stok tidak pernah minus — sistem menolak keluar melebihi saldo. Setiap mutasi menyimpan <code>balanceAfter</code>:
    siapa pun bisa mundur baris demi baris untuk melihat dari mana sebuah angka lahir.
  </p>
</div>

<?php if ($msg !== null): ?>
  <div class="alert <?= in_array((string)$msg, ['mv_ok', 'wh_ok'], true) ? 'ok' : 'err' ?>"><?= e((string)$msg) ?></div>
<?php endif; ?>

<div class="cards">
  <div class="kpi blue"><div class="kpi-l">Item Inventori</div><div class="kpi-n"><?= (int)$data['total'] ?></div><div class="kpi-s">SKU aktif tenant 1</div></div>
  <div class="kpi red"><div class="kpi-l">Stok Rendah</div><div class="kpi-n"><?= (int)$stats['stok_low'] ?></div><div class="kpi-s">≤ titik pesan ulang</div></div>
  <div class="kpi gold"><div class="kpi-l">Gudang</div><div class="kpi-n"><?= count($warehouses) ?></div><div class="kpi-s">terdaftar</div></div>
  <div class="kpi green"><div class="kpi-l">Faktur Cocok</div><div class="kpi-n"><?= (int)$stats['inv_cocok'] ?></div><div class="kpi-s">pengadaan rapi</div></div>
</div>

<div class="panel">
  <h2>1 · Mutasi Stok</h2>
  <form class="form" method="post" action="<?= e(admin_url('/gudang/mutasi')) ?>" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <?= csrf_field() ?>
    <label style="min-width:220px">Item
      <select name="itemId" required data-mhutu-select>
        <?php foreach ($data['rows'] as $it): ?>
          <option value="<?= (int)$it['id'] ?>"><?= e($it['sku']) ?> — <?= e($it['name']) ?> (sisa <?= (int)$it['qtyOnHand'] ?> <?= e($it['unit']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </label>
    <label style="min-width:170px">Jenis
      <select name="kind">
        <option value="KELUAR">KELUAR (kebutuhan jamaah)</option>
        <option value="MASUK">MASUK (retur / produksi)</option>
        <option value="MUTASI">MUTASI antar gudang</option>
      </select>
    </label>
    <label style="min-width:110px">Qty<input name="qty" inputmode="numeric" placeholder="0" required></label>
    <label style="min-width:160px">Gudang
      <select name="warehouseId">
        <?php foreach ($warehouses as $w): ?>
          <option value="<?= (int)$w['id'] ?>"><?= e($w['code']) ?> — <?= e($w['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label style="min-width:160px">Gudang tujuan (mutasi)
      <select name="warehouseTo">
        <option value="0">—</option>
        <?php foreach ($warehouses as $w): ?>
          <option value="<?= (int)$w['id'] ?>"><?= e($w['code']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label style="flex:1;min-width:200px">Catatan<input name="note" placeholder="mis. kit kloter 12 Januari"></label>
    <button class="btn" type="submit">CATAT MUTASI</button>
  </form>
</div>

<div class="panel">
  <h2>2 · Daftar Item</h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
    <form method="get" action="<?= e(admin_url('/gudang')) ?>" style="display:flex;gap:8px">
      <input name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="cari SKU / nama…" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
      <label class="hint" style="align-self:center"><input type="checkbox" name="low" value="1" <?= !empty($f['low']) ? 'checked' : '' ?>> hanya stok rendah</label>
      <button class="btn btn-sm" type="submit">Filter</button>
    </form>
  </div>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>SKU</th><th>Nama Item</th><th>Kategori</th><th class="num">Sisa Stok</th><th class="num">Titik Pesan</th><th class="num">Harga Pokok</th><th>Status</th><th></th></tr>
      <?php foreach ($data['rows'] as $it): ?>
        <tr>
          <td class="mono"><strong><?= e($it['sku']) ?></strong></td>
          <td><?= e($it['name']) ?></td>
          <td class="hint"><?= e($it['category']) ?> · per <?= e($it['unit']) ?></td>
          <td class="num"><span class="chip <?= (int)$it['qtyOnHand'] <= (int)$it['reorderPoint'] ? 'err' : 'ok' ?>"><?= (int)$it['qtyOnHand'] ?></span></td>
          <td class="num"><?= (int)$it['reorderPoint'] ?></td>
          <td class="num"><?= e(money((int)$it['unitCostAmount'])) ?></td>
          <td><span class="chip <?= $it['status'] === 'aktif' ? 'ok' : 'gray' ?>"><?= e($it['status']) ?></span></td>
          <td><a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/gudang?item=' . (int)$it['id'])) ?>">Riwayat</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($data['rows'] === []): ?><tr><td colspan="8" class="hint">Tidak ada item sesuai filter.</td></tr><?php endif; ?>
    </table>
  </div>
  <?php if (!empty($itemMoves)): ?>
    <h3 style="margin-top:14px">Riwayat mutasi item terpilih</h3>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>Waktu</th><th>Jenis</th><th class="num">Qty</th><th class="num">Saldo Akhir</th><th>Gudang</th><th>Referensi</th><th>Catatan</th><th>Aktor</th></tr>
        <?php foreach ($itemMoves as $m): ?>
          <tr>
            <td class="hint"><?= e(tanggal_id($m['occurredAt'], true)) ?></td>
            <td><span class="chip <?= $m['kind'] === 'MASUK' || $m['kind'] === 'MUTASI_MASUK' ? 'ok' : ($m['kind'] === 'PENYESUAIAN' ? 'warn' : 'info') ?>"><?= e($m['kind']) ?></span></td>
            <td class="num"><?= (int)$m['qty'] ?></td>
            <td class="num"><strong><?= (int)$m['balanceAfter'] ?></strong></td>
            <td class="hint"><?= e($m['warehouseCode'] ?? '—') ?></td>
            <td class="hint mono"><?= e($m['refType'] ?? '') ?><?= e($m['refId'] ?? '') ?></td>
            <td class="hint"><?= e(mb_substr((string)($m['note'] ?? ''), 0, 60)) ?></td>
            <td class="hint"><?= e($m['actorName'] ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <h2>3 · Gudang</h2>
  <div style="display:flex;gap:18px;flex-wrap:wrap">
    <div style="flex:1.3;min-width:300px">
      <div class="tbl-wrap">
        <table class="tbl">
          <tr><th>Kode</th><th>Nama</th><th>Status</th><th class="num">Mutasi</th></tr>
          <?php foreach ($warehouses as $w): ?>
            <tr>
              <td class="mono"><strong><?= e($w['code']) ?></strong></td>
              <td><?= e($w['name']) ?></td>
              <td><span class="chip <?= !empty($w['active']) ? 'ok' : 'gray' ?>"><?= !empty($w['active']) ? 'aktif' : 'nonaktif' ?></span></td>
              <td class="num"><?= (int)$w['movementCount'] ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
    <form class="form" method="post" action="<?= e(admin_url('/gudang/warehouse/save')) ?>" style="flex:1;min-width:260px">
      <?= csrf_field() ?>
      <label>Kode gudang<input name="code" placeholder="mis. GDG-JED" required></label>
      <label>Nama gudang<input name="name" placeholder="mis. Gudang Jeddah" required></label>
      <label class="hint"><input type="checkbox" name="active" checked> aktif</label>
      <button class="btn" type="submit">TAMBAH GUDANG</button>
    </form>
  </div>
</div>

<div class="panel">
  <h2>4 · Mutasi Terbaru (semua item)</h2>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Waktu</th><th>Item</th><th>Jenis</th><th class="num">Qty</th><th class="num">Saldo Akhir</th><th>Gudang</th><th>Referensi</th><th>Catatan</th></tr>
      <?php foreach ($movements as $m): ?>
        <tr>
          <td class="hint"><?= e(tanggal_id($m['occurredAt'], true)) ?></td>
          <td class="mono"><?= e($m['itemSku'] ?? '?') ?><div class="hint"><?= e(mb_substr((string)($m['itemName'] ?? ''), 0, 40)) ?></div></td>
          <td><span class="chip <?= $m['kind'] === 'MASUK' || $m['kind'] === 'MUTASI_MASUK' ? 'ok' : ($m['kind'] === 'PENYESUAIAN' ? 'warn' : 'info') ?>"><?= e($m['kind']) ?></span></td>
          <td class="num"><?= (int)$m['qty'] ?></td>
          <td class="num"><strong><?= (int)$m['balanceAfter'] ?></strong></td>
          <td class="hint"><?= e($m['warehouseCode'] ?? '—') ?></td>
          <td class="hint mono"><?= e($m['refType'] ?? '') ?><?= e($m['refId'] ?? '') ?></td>
          <td class="hint"><?= e(mb_substr((string)($m['note'] ?? ''), 0, 60)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($movements === []): ?><tr><td colspan="8" class="hint">Belum ada mutasi stok.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">
    Pembelian barang lewat PO bergaris otomatis menambah stok saat <a href="<?= e(admin_url('/pembelian')) ?>">Goods Receipt</a> dicatat —
    tanpa input ganda. Hitung fisik per gudang di halaman <a href="<?= e(admin_url('/gudang/opname')) ?>">Stock Opname</a>.
  </p>
</div>
