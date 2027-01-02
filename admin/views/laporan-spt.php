<?php /** MHUTU Admin — Rekap SPT Masa PPh 23 (Batch 4) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">SPT Masa PPh 23 — Tahun <?= (int)$tahun ?></h2>
      <p class="hint" style="margin:6px 0 0">
        Rekap komisi mitra/agen (termasuk jaringan muhdin.id) dengan potongan PPh 23 per tarif agen (taxBps).
        Ekspor CSV UTF-8 + titik-koma — siap diproses untuk pelaporan DJP. Perubahan tercatat (SPT_EXPORT).
      </p>
    </div>
    <div style="display:flex;gap:8px;align-items:center">
      <form method="get" action="<?= e(admin_url('/laporan/spt-pph23')) ?>">
        <input type="number" name="tahun" value="<?= (int)$tahun ?>" min="2020" max="2100" style="padding:8px 12px;border:1.5px solid #d8ccae;border-radius:10px;width:110px">
        <button class="btn btn-sm btn-ghost" type="submit">Tampilkan</button>
      </form>
      <a class="btn btn-sm btn-ok" href="<?= e(admin_url('/laporan/spt-pph23/export?tahun=' . (int)$tahun)) ?>">EKSPOR CSV</a>
    </div>
  </div>
</div>

<div class="panel">
  <h2>Rekap per Agen <span class="step-tag"><?= count($rows) ?> agen berkomisi</span></h2>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr>
        <th>Kode</th><th>Nama Mitra</th><th>NPWP</th><th>Jumlah<br>Transaksi</th>
        <th>Komisi Bruto</th><th>Tarif</th><th>Potongan PPh 23</th><th>Komisi Netto</th>
      </tr>
      <?php $tBruto = $tPot = $tNet = 0; ?>
      <?php foreach ($rows as $r): $tBruto += $r['bruto']; $tPot += $r['potongan']; $tNet += $r['netto']; ?>
        <tr>
          <td class="mono"><?= e($r['code']) ?></td>
          <td><strong><?= e($r['nama']) ?></strong></td>
          <td class="mono"><?= e($r['npwp']) ?></td>
          <td class="num"><?= (int)$r['jumlahTransaksi'] ?></td>
          <td class="num"><?= e(money($r['bruto'])) ?></td>
          <td class="num"><?= $r['taxBps'] / 100 ?>%</td>
          <td class="num" style="color:var(--warn)"><?= e(money($r['potongan'])) ?></td>
          <td class="num"><strong><?= e(money($r['netto'])) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="hint">Belum ada komisi tahun <?= (int)$tahun ?> — akrual terjadi otomatis saat pembayaran booking via agen direkonsiliasi.</td></tr>
      <?php endif; ?>
      <?php if ($rows): ?>
        <tr>
          <td colspan="4"><strong>TOTAL</strong></td>
          <td class="num"><strong><?= e(money($tBruto)) ?></strong></td>
          <td></td>
          <td class="num"><strong style="color:var(--warn)"><?= e(money($tPot)) ?></strong></td>
          <td class="num"><strong><?= e(money($tNet)) ?></strong></td>
        </tr>
      <?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">
    Catatan kepatuhan: tarif PPh 23 berasal dari data agen (taxBps). Angka ini merupakan
    <strong>rekapitulasi internal</strong> — pembukuan resmi tetap mengikuti bukti potong pajak dan
    peninjauan konsultan pajak Anda sebelum dilaporkan.
  </p>
</div>
