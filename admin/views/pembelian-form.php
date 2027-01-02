<?php /** MHUTU Admin — PO baru bergaris (Batch 5) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">PO Baru Bergaris <span class="step-tag">BATCH 5</span></h2>
  <p class="hint" style="margin:6px 0 0">
    Nilai PO dihitung sistem: <strong>Σ(qty × harga satuan)</strong> — tidak bisa diketik manual, tidak bisa "dibulatkan diam-diam".
    Tautkan garis ke item inventori agar barang yang diterima (GR) otomatis masuk stok gudang. Garis kosong diabaikan.
  </p>
</div>

<div class="panel">
  <form class="form" method="post" action="<?= e(admin_url('/pembelian/save')) ?>">
    <?= csrf_field() ?>
    <h2>1 · Kepala PO</h2>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <label style="min-width:240px">Supplier
        <select name="supplierId" required data-mhutu-select>
          <?php foreach ($suppliers as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= e($s['code']) ?> — <?= e($s['displayName']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label style="min-width:110px">Mata uang
        <select name="currency">
          <option value="IDR">IDR</option>
          <option value="SAR">SAR</option>
          <option value="USD">USD</option>
        </select>
      </label>
      <label style="min-width:170px">Janji kirim (opsional)<input type="date" name="promisedAt"></label>
      <label style="flex:1;min-width:240px">Uraian layanan / barang<input name="serviceDesc" placeholder="mis. Kit jamaah kloter Januari 2027" required></label>
      <label style="flex:1;min-width:240px">Bukti / lampiran (opsional)<input name="evidenceNote" placeholder="mis. penawaran email 20/12 — lampiran vault"></label>
    </div>

    <h2 style="margin-top:18px">2 · Garis PO</h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th style="min-width:260px">Uraian garis</th><th style="min-width:210px">Item inventori (opsional)</th><th class="num" style="width:110px">Qty</th><th class="num" style="width:160px">Harga satuan</th></tr>
        <?php for ($i = 0; $i < 5; $i++): ?>
          <tr>
            <td><input name="desc[]" placeholder="<?= $i === 0 ? 'mis. Kit Umrah Standar' : 'garis ' . ($i + 1) . ' (opsional)' ?>"></td>
            <td>
              <select name="item[]" style="width:100%" data-mhutu-select>
                <option value="0">— tanpa item (jasa) —</option>
                <?php foreach ($items as $it): ?>
                  <option value="<?= (int)$it['id'] ?>"><?= e($it['sku']) ?> — <?= e($it['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td><input name="qty[]" inputmode="numeric" placeholder="0"></td>
            <td><input name="unit[]" inputmode="numeric" placeholder="0"></td>
          </tr>
        <?php endfor; ?>
      </table>
    </div>
    <p class="hint">Catatan: qty & harga memakai format polos tanpa titik/koma ribuan (mis. 50 dan 150000).</p>
    <button class="btn" type="submit" style="margin-top:8px">SIMPAN PO</button>
    <a class="btn btn-ghost" href="<?= e(admin_url('/pembelian')) ?>">Batal</a>
  </form>
</div>
