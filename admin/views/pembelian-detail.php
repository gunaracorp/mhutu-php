<?php /** MHUTU Admin — Detail PO: GR, faktur, 3-way match board, pembayaran (Batch 5) */
$matchChip = function (string $s): string {
    $cls = $s === 'cocok' ? 'ok' : ($s === 'parsial' ? 'warn' : 'err');
    return '<span class="chip ' . $cls . '">' . e($s) . '</span>';
};
$cur = (string)$po['currency'];
$fmt = fn(int|float|null $n): string => $cur === 'IDR' ? money((int)$n) : number_format((float)$n, 0, ',', '.') . ' ' . $cur;
?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0"><?= e($po['number']) ?> — <?= e($po['supplierName'] ?? '—') ?> <span class="step-tag">BATCH 5</span></h2>
      <p class="hint" style="margin:6px 0 0">
        <?= e(mb_substr((string)$po['serviceDesc'], 0, 120)) ?>
        <?php if (!empty($po['evidenceNote'])): ?> · bukti: <?= e(mb_substr((string)$po['evidenceNote'], 0, 90)) ?><?php endif; ?>
        · status <strong><?= e($po['status']) ?></strong>
        <?= $po['fulfilledAt'] ? ' · terpenuhi ' . e(tanggal_id($po['fulfilledAt'])) : '' ?>
        <?= $po['promisedAt'] ? ' · janji kirim ' . e(tanggal_id($po['promisedAt'])) : '' ?>
      </p>
    </div>
    <a class="btn btn-ghost" href="<?= e(admin_url('/pembelian')) ?>">← Daftar PO</a>
  </div>
</div>

<?php if ($msg !== null): ?>
  <div class="alert <?= in_array((string)$msg, ['gr_ok', 'inv_ok', 'match_ok', 'pay_ok'], true) ? 'ok' : 'err' ?>">
    <?= in_array((string)$msg, ['gr_ok', 'inv_ok', 'match_ok', 'pay_ok'], true)
      ? (['gr_ok' => 'Goods Receipt tercatat — stok item terikat ikut bertambah.', 'inv_ok' => 'Faktur supplier tercatat — 3-way match otomatis dijalankan.', 'match_ok' => '3-way match dijalankan ulang.', 'pay_ok' => 'Pembayaran supplier tercatat + jurnal otomatis (utang turun, bank/kas turun).'][$msg] ?? '')
      : e((string)$msg) ?>
  </div>
<?php endif; ?>

<div class="panel">
  <h2>1 · Garis PO & Penerimaan</h2>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Uraian</th><th>Item</th><th class="num">Qty PO</th><th class="num">Harga Satuan</th><th class="num">Nilai</th><th class="num">Diterima</th></tr>
      <?php foreach ($lines as $l): ?>
        <tr>
          <td><strong><?= e($l['description']) ?></strong></td>
          <td class="hint"><?= $l['itemSku'] ? e($l['itemSku'] . ' — ' . $l['itemName']) : 'jasa / tanpa item' ?></td>
          <td class="num"><?= (int)$l['qty'] ?></td>
          <td class="num"><?= e($fmt((int)$l['unitPriceAmount'])) ?></td>
          <td class="num"><?= e($fmt((int)$l['qty'] * (int)$l['unitPriceAmount'])) ?></td>
          <td class="num">
            <?php $diterima = (int)($grQty[(int)$l['id']] ?? 0); ?>
            <span class="chip <?= $diterima >= (int)$l['qty'] ? 'ok' : ($diterima > 0 ? 'warn' : 'gray') ?>"><?= $diterima ?>/<?= (int)$l['qty'] ?></span>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($lines === []): ?><tr><td colspan="6" class="hint">PO ini tanpa garis (PO jasa lama) — alur 3-way match butuh PO bergaris.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint">Total PO: <strong><?= e($fmt((int)$po['amount'])) ?></strong> (<?= $po['currency'] ?>)</p>
</div>

<?php if ($lines !== []): ?>
<div class="panel">
  <h2>2 · Terima Barang (Goods Receipt)</h2>
  <div style="display:flex;gap:18px;flex-wrap:wrap">
    <form class="form" method="post" action="<?= e(admin_url('/pembelian/' . (int)$po['id'] . '/gr')) ?>" style="flex:1;min-width:320px">
      <?= csrf_field() ?>
      <table class="tbl" style="width:auto">
        <tr><th>Garis</th><th class="num">Sisa</th><th class="num" style="width:110px">Terima sekarang</th></tr>
        <?php foreach ($lines as $l): $sisa = (int)$l['qty'] - (int)($grQty[(int)$l['id']] ?? 0); ?>
          <tr>
            <td><?= e(mb_substr((string)$l['description'], 0, 40)) ?></td>
            <td class="num"><?= $sisa ?></td>
            <td><input name="grqty[<?= (int)$l['id'] ?>]" inputmode="numeric" placeholder="0" value="<?= $sisa > 0 ? '' : '0' ?>"></td>
          </tr>
        <?php endforeach; ?>
      </table>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px">
        <label style="min-width:150px">Tanggal terima<input type="date" name="receivedAt" value="<?= date('Y-m-d') ?>"></label>
        <label style="flex:1;min-width:200px">Catatan<input name="note" placeholder="mis. kontainer kedua, surat jalan #A-11"></label>
        <button class="btn" type="submit">TERIMA BARANG</button>
      </div>
    </form>
    <div style="flex:1;min-width:300px">
      <h3 style="margin:0 0 8px">Riwayat GR</h3>
      <div class="tbl-wrap">
        <table class="tbl">
          <tr><th>Nomor</th><th>Tanggal</th><th class="num">Qty</th><th>Pencatat</th></tr>
          <?php foreach ($grs as $g): ?>
            <tr>
              <td class="mono"><strong><?= e($g['number']) ?></strong></td>
              <td><?= e(tanggal_id($g['receivedAt'])) ?></td>
              <td class="num"><?= (int)$g['totalQty'] ?></td>
              <td class="hint"><?= e($g['createdByName'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($grs === []): ?><tr><td colspan="4" class="hint">Belum ada penerimaan barang.</td></tr><?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="panel">
  <h2>3 · Faktur Supplier & 3-Way Match</h2>
  <div style="display:flex;gap:18px;flex-wrap:wrap">
    <form class="form" method="post" action="<?= e(admin_url('/pembelian/' . (int)$po['id'] . '/invoice')) ?>" style="flex:1;min-width:320px">
      <?= csrf_field() ?>
      <table class="tbl" style="width:auto">
        <tr><th>Uraian garis (harus persis = garis PO)</th><th class="num" style="width:90px">Qty</th><th class="num" style="width:140px">Jumlah</th></tr>
        <?php foreach ($lines as $l): ?>
          <tr>
            <td><input name="desc[]" value="<?= e($l['description']) ?>"></td>
            <td><input name="qty[]" inputmode="numeric" placeholder="<?= (int)$l['qty'] ?>"></td>
            <td><input name="amount[]" inputmode="numeric" placeholder="<?= (int)$l['qty'] * (int)$l['unitPriceAmount'] ?>"></td>
          </tr>
        <?php endforeach; ?>
      </table>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px">
        <label style="min-width:190px">Nomor faktur supplier<input name="number" placeholder="kosongkan = otomatis SINV"></label>
        <label style="min-width:150px">Tanggal faktur<input type="date" name="invoiceDate" value="<?= date('Y-m-d') ?>"></label>
        <label style="flex:1;min-width:180px">Catatan<input name="note" placeholder="mis. faktur asli difoto — masuk vault"></label>
        <button class="btn" type="submit">CATAT FAKTUR + MATCH</button>
      </div>
    </form>
    <div style="flex:1.4;min-width:420px">
      <?php foreach ($invoices as $iv): ?>
        <?php $ivLines = supplier_invoice_lines((int)$iv['id']); ?>
        <div class="card" style="margin-bottom:12px;padding:14px">
          <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px">
            <div>
              <strong class="mono"><?= e($iv['number']) ?></strong>
              <span class="hint">· <?= e(tanggal_id($iv['invoiceDate'])) ?> · <?= count($ivLines) ?> garis · <?= e($fmt((int)$iv['amount'])) ?></span>
            </div>
            <div><?= $iv['matchStatus'] ? $matchChip((string)$iv['matchStatus']) : '<span class="hint">belum dimatch</span>' ?>
              <span class="chip <?= $iv['status'] === 'dibayar' ? 'ok' : ($iv['status'] === 'dibayar_sebagian' ? 'warn' : 'info') ?>"><?= e($iv['status']) ?></span>
            </div>
          </div>
          <?php if (!empty($iv['matchDetail'])): ?>
            <?php $d = json_decode((string)$iv['matchDetail'], true); ?>
            <div class="tbl-wrap" style="margin-top:10px">
              <table class="tbl">
                <tr><th>Garis Faktur</th><th class="num">Faktur</th><th class="num">PO</th><th class="num">Diterima</th><th>Status</th><th style="min-width:220px">Alasan</th></tr>
                <?php foreach (($d['lines'] ?? []) as $dl): ?>
                  <tr>
                    <td><?= e((string)($dl['uraian'] ?? '')) ?></td>
                    <td class="num"><?= (int)($dl['fakturQty'] ?? 0) ?></td>
                    <td class="num"><?= $dl['poQty'] !== null ? (int)$dl['poQty'] : '—' ?></td>
                    <td class="num"><?= $dl['diterima'] !== null ? (int)$dl['diterima'] : '—' ?></td>
                    <td><span class="chip <?= ($dl['status'] ?? '') === 'cocok' ? 'ok' : (($dl['status'] ?? '') === 'parsial' ? 'warn' : 'err') ?>"><?= e((string)($dl['status'] ?? '?')) ?></span></td>
                    <td class="hint"><?= e((string)($dl['alasan'] ?? '')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </table>
            </div>
            <p class="hint" style="margin:8px 0 0">
              Verdict: <strong><?= e(strtoupper((string)($d['verdict'] ?? '?'))) ?></strong>
              · total faktur <?= e($fmt((int)($d['totals']['faktur'] ?? 0))) ?>
              · total PO <?= e($fmt((int)($d['totals']['po'] ?? 0))) ?>
              · diterima <?= e((string)($d['totals']['diterima'] ?? 0)) ?> unit
              · dicek <?= e((string)($d['checkedAt'] ?? '')) ?>
            </p>
          <?php endif; ?>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
            <form method="post" action="<?= e(admin_url('/pembelian/invoice/match')) ?>" style="margin:0">
              <?= csrf_field() ?>
              <input type="hidden" name="invoiceId" value="<?= (int)$iv['id'] ?>">
              <button class="btn btn-sm btn-ghost" type="submit">Jalankan Ulang Match</button>
            </form>
          </div>
          <form class="form" method="post" action="<?= e(admin_url('/pembelian/invoice/pay')) ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;margin-top:8px">
            <?= csrf_field() ?>
            <input type="hidden" name="invoiceId" value="<?= (int)$iv['id'] ?>">
            <?php $sisa = (int)$iv['amount'] - (int)$iv['paidAmount']; ?>
            <label style="min-width:160px">Bayar (sisa <?= e($fmt($sisa)) ?>)<input name="amount" inputmode="numeric" value="<?= $sisa > 0 ? (string)$sisa : '' ?>" placeholder="0" <?= $iv['matchStatus'] === 'selisih' || $sisa <= 0 ? 'disabled' : '' ?>></label>
            <label style="min-width:140px">Metode
              <select name="method">
                <option value="transfer_bca">Transfer BCA</option>
                <option value="tunai">Tunai</option>
              </select>
            </label>
            <label style="min-width:140px">Tanggal<input type="date" name="paidAt" value="<?= date('Y-m-d') ?>"></label>
            <button class="btn btn-sm" type="submit" <?= $iv['matchStatus'] === 'selisih' || $sisa <= 0 ? 'disabled' : '' ?>>BAYAR SUPPLIER</button>
            <?php if ($iv['matchStatus'] === 'selisih'): ?><span class="hint">faktur SELISIH diblokir dari pembayaran</span><?php endif; ?>
          </form>
          <?php $pays = supplier_invoice_payments((int)$iv['id']); ?>
          <?php if ($pays !== []): ?>
            <div class="tbl-wrap" style="margin-top:8px">
              <table class="tbl">
                <tr><th>Pembayaran</th><th>Tanggal</th><th class="num">Jumlah</th><th>Metode</th><th>Jurnal</th></tr>
                <?php foreach ($pays as $py): ?>
                  <tr>
                    <td class="mono"><?= e($py['number']) ?></td>
                    <td><?= e(tanggal_id($py['paidAt'])) ?></td>
                    <td class="num"><?= e($fmt((int)$py['amount'])) ?></td>
                    <td><?= e($py['method']) ?></td>
                    <td class="hint mono"><?= e($py['journalNumber'] ?? '—') ?></td>
                  </tr>
                <?php endforeach; ?>
              </table>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if ($invoices === []): ?><p class="hint">Belum ada faktur supplier untuk PO ini.</p><?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>
