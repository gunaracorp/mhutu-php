<?php /** MHUTU Admin — Pembelian & supplier 3-way match (Batch 5) */ $msg = $msg ?? null; ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Pembelian & Supplier <span class="step-tag">BATCH 5</span></h2>
      <p class="hint" style="margin:6px 0 0">
        Setiap pengeluaran ke supplier dijaga <strong>3-way match</strong>: PO bergaris → barang diterima (GR) → faktur supplier.
        Ketiganya dicocokkan otomatis per garis dengan <em>alasan yang bisa dibaca manusia</em> — faktur yang lebih mahal dari PO
        atau belum lengkap diterima <strong>tidak bisa dianggap rapi begitu saja</strong>. Faktur berstatus SELISIH diblokir dari pembayaran.
      </p>
    </div>
    <a class="btn" href="<?= e(admin_url('/pembelian/new')) ?>"><?= icon_svg('plus') ?> PO BARU BERGARIS</a>
  </div>
</div>

<?php if ($msg !== null): ?>
  <div class="alert <?= $msg === 'ok' || $msg === 'gr_ok' || $msg === 'inv_ok' ? 'ok' : 'err' ?>">
    <?= e((string)$msg) === 'ok' ? 'PO tersimpan.' : (e((string)$msg) === 'gr_ok' ? 'Goods Receipt tercatat — stok item terikat ikut bertambah.' : (e((string)$msg) === 'inv_ok' ? 'Faktur supplier tercatat — 3-way match otomatis dijalankan.' : (string)$msg)) ?>
  </div>
<?php endif; ?>

<div class="cards">
  <div class="kpi blue"><div class="kpi-l">PO Terbuka</div><div class="kpi-n"><?= (int)$stats['po_terbuka'] ?></div><div class="kpi-s">dari <?= (int)$stats['po_total'] ?> PO total</div></div>
  <div class="kpi green"><div class="kpi-l">Faktur Cocok</div><div class="kpi-n"><?= (int)$stats['inv_cocok'] ?></div><div class="kpi-s">tiga bukti sepakat</div></div>
  <div class="kpi gold"><div class="kpi-l">Faktur Parsial</div><div class="kpi-n"><?= (int)$stats['inv_parsial'] ?></div><div class="kpi-s">penerimaan belum penuh</div></div>
  <div class="kpi red"><div class="kpi-l">Faktur Selisih</div><div class="kpi-n"><?= (int)$stats['inv_selisih'] ?></div><div class="kpi-s">wajib diluruskan dulu</div></div>
</div>

<div class="panel">
  <h2>Daftar PO Supplier</h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
    <form method="get" action="<?= e(admin_url('/pembelian')) ?>" style="display:flex;gap:8px">
      <select name="status" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
        <option value="">semua status</option>
        <?php foreach (['sent', 'confirmed', 'fulfilled', 'dibatalkan'] as $stt): ?>
          <option value="<?= e($stt) ?>" <?= ($f['status'] ?? '') === $stt ? 'selected' : '' ?>><?= e($stt) ?></option>
        <?php endforeach; ?>
      </select>
      <input name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="cari nomor PO…" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
      <button class="btn btn-sm" type="submit">Filter</button>
    </form>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Nomor PO</th><th>Supplier</th><th>Uraian</th><th class="num">Nilai</th><th class="num">Garis</th><th>Status</th><th>3-Way Match</th><th>Jatuh Tempo</th></tr>
      <?php foreach ($data['rows'] as $r): ?>
        <tr>
          <td class="mono"><a href="<?= e(admin_url('/pembelian/' . (int)$r['id'])) ?>"><strong><?= e($r['number']) ?></strong></a></td>
          <td><?= e($r['supplierName'] ?? '—') ?><div class="hint"><?= e($r['supplierCode'] ?? '') ?> · <?= e($r['currency']) ?></div></td>
          <td><?= e(mb_substr((string)$r['serviceDesc'], 0, 60)) ?></td>
          <td class="num"><?= e($r['currency'] === 'IDR' ? money((int)$r['amount']) : number_format((float)$r['amount'], 0, ',', '.') . ' ' . $r['currency']) ?></td>
          <td class="num"><?= (int)$r['lineCount'] ?> garis · <?= (int)$r['grCount'] ?> GR</td>
          <td><span class="chip <?= $r['status'] === 'fulfilled' ? 'ok' : ($r['status'] === 'dibatalkan' ? 'gray' : 'info') ?>"><?= e($r['status']) ?></span></td>
          <td>
            <?php $ms = array_filter(explode(',', (string)($r['matchStatuses'] ?? '')), fn($x) => $x !== ''); ?>
            <?php if ($ms === []): ?><span class="hint">belum ada faktur</span><?php else: ?>
              <?php foreach ($ms as $msv): ?>
                <span class="chip <?= $msv === 'cocok' ? 'ok' : ($msv === 'parsial' ? 'warn' : 'err') ?>"><?= e($msv) ?></span>
              <?php endforeach; ?>
            <?php endif; ?>
          </td>
          <td class="hint"><?= $r['promisedAt'] ? e(tanggal_id($r['promisedAt'])) : '—' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($data['rows'] === []): ?><tr><td colspan="8" class="hint">Belum ada PO — buat PO bergaris pertama untuk mengaktifkan 3-way match.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">
    Prinsip pembelian MHUTU: <em>tanpa PO bergaris tidak ada faktur yang bisa dicocokkan; tanpa cocok tidak ada pembayaran yang berani</em>.
    Klik nomor PO untuk membuka papan lengkap: garis PO, penerimaan barang, faktur + penjelasan match per garis, dan pembayaran.
  </p>
</div>
