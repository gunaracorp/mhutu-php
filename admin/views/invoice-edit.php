<?php /** MHUTU Admin — Editor garis invoice multi-baris (Batch 2) */ ?>
<?php if (!empty($denied)): ?>
  <div class="panel" style="max-width:820px;border-left:4px solid var(--warn)">
    <h2>Invoice Terkunci</h2>
    <div class="alert err"><?= e($denied) ?></div>
    <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/invoice')) ?>">← Kembali ke daftar invoice</a>
  </div>
<?php else: ?>
<div class="panel" style="max-width:960px">
  <h2>Edit Garis Invoice <?= e($inv['number']) ?> <span class="step-tag">BATCH 2 · MULTI-BARIS</span></h2>
  <?php if (!empty($error)): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
  <p class="hint" style="margin-bottom:14px">
    Booking #<?= (int)$inv['bookingId'] ?> · status <span class="chip info"><?= e($inv['status']) ?></span>
    · terbayar <strong><?= e(money((int)$paid)) ?></strong>
    · baris dikosongkan = dibuang. Total dihitung ulang otomatis.
  </p>
  <form class="form" method="post" action="<?= e(admin_url('/invoice/edit/save')) ?>" id="invLinesForm">
    <?= csrf_field() ?>
    <input type="hidden" name="invId" value="<?= (int)$inv['id'] ?>">
    <table class="tbl" id="linesTbl">
      <tr><th style="width:46%">Uraian item</th><th style="width:12%">Qty</th><th style="width:22%">Harga satuan (Rp)</th><th style="width:20%">Subtotal</th></tr>
      <?php $n = max(3, count($lines) + 2); for ($i = 0; $i < $n; $i++): $l = $lines[$i] ?? null; ?>
        <tr class="line-row">
          <td><input name="description[]" value="<?= e($l['description'] ?? '') ?>" placeholder="mis. Paket Umrah 9 hari / Handling visa"></td>
          <td><input name="quantity[]" inputmode="numeric" value="<?= $l ? (int)$l['quantity'] : '' ?>" placeholder="1"></td>
          <td><input name="unitPrice[]" inputmode="numeric" value="<?= $l ? e(money_plain((int)$l['unitPriceAmount'])) : '' ?>" placeholder="0"></td>
          <td class="num hint"><?= $l ? e(money_plain((int)$l['lineTotalAmount'])) : '—' ?></td>
        </tr>
      <?php endfor; ?>
    </table>
    <p style="margin:6px 0 14px"><button class="btn btn-sm btn-ghost" type="button" onclick="tambahBaris()">+ Tambah baris</button></p>
    <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px">
      <label style="flex:1;min-width:200px">Pajak (Rp)<input name="taxAmount" inputmode="numeric" value="<?= e(money_plain((int)$inv['taxAmount'])) ?>"></label>
      <label style="flex:1;min-width:200px">Diskon (Rp)<input name="discountAmount" inputmode="numeric" value="<?= e(money_plain((int)$inv['discountAmount'])) ?>"></label>
    </div>
    <div class="alert ok" style="background:#faf7ef;color:#5a4a10;border:1px solid #e5d9b8">
      Total saat ini: <strong><?= e(money((int)$inv['totalAmount'])) ?></strong> — akan dihitung ulang dari garis + pajak − diskon saat disimpan.
    </div>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">SIMPAN GARIS</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/invoice/' . (int)$inv['id'])) ?>">Batal</a>
    </div>
  </form>
</div>
<script>
function tambahBaris() {
  const tbl = document.getElementById('linesTbl');
  const tr = tbl.insertRow(-1);
  tr.className = 'line-row';
  tr.innerHTML = '<td><input name="description[]" placeholder="Uraian item"></td>' +
    '<td><input name="quantity[]" inputmode="numeric" placeholder="1"></td>' +
    '<td><input name="unitPrice[]" inputmode="numeric" placeholder="0"></td>' +
    '<td class="num hint">—</td>';
}
</script>
<?php endif; ?>
