<?php /** MHUTU Admin — Laporan keuangan & penjualan */ $s = $stats ?? []; $fin = $fin ?? []; ?>
<div class="cards">
  <div class="kpi gold"><div class="kpi-l">Pendapatan</div><div class="kpi-n"><?= e(money($fin['totals']['pendapatan'] ?? 0)) ?></div><div class="kpi-s">akumulasi jurnal</div></div>
  <div class="kpi red"><div class="kpi-l">HPP + Beban</div><div class="kpi-n"><?= e(money(($fin['totals']['hpp'] ?? 0) + ($fin['totals']['beban'] ?? 0))) ?></div><div class="kpi-s">akumulasi jurnal</div></div>
  <div class="kpi green"><div class="kpi-l">Laba (Rugi)</div><div class="kpi-n"><?= e(money($fin['laba'] ?? 0)) ?></div><div class="kpi-s">pendapatan − HPP − beban</div></div>
  <div class="kpi blue"><div class="kpi-l">Aset Neto</div><div class="kpi-n"><?= e(money($fin['totals']['aset'] ?? 0)) ?></div><div class="kpi-s">saldo debit</div></div>
</div>

<div class="panel">
  <h2>Neraca Saldo (dari jurnal posted)</h2>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>Kode</th><th>Akun</th><th>Kategori</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Saldo</th></tr>
      <?php foreach (($fin['accounts'] ?? []) as $r): ?>
        <?php
        $d = (int)$r['debit']; $c = (int)$r['credit'];
        $nb = in_array($r['category'] ?? '', ['aset', 'hpp', 'beban'], true) ? 'D' : 'K';
        $saldo = $nb === 'D' ? $d - $c : $c - $d;
        ?>
        <tr>
          <td class="mono"><?= e($r['accountCode']) ?></td>
          <td><?= e($r['accountName']) ?></td>
          <td><span class="chip gray"><?= e($r['category'] ?? '—') ?></span></td>
          <td class="num"><?= $d > 0 ? e(money_plain($d)) : '—' ?></td>
          <td class="num"><?= $c > 0 ? e(money_plain($c)) : '—' ?></td>
          <td class="num"><strong><?= e(money_plain(max(0, $saldo))) ?></strong></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($fin['accounts'])): ?><tr><td colspan="6" class="hint">Belum ada jurnal posted.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:10px">Debit total wajib = Credit total (double-entry). Angka ini berasal langsung dari tabel journal_lines — tidak bisa "diedit manual" oleh siapa pun.</p>
</div>

<div class="panel">
  <h2>Ringkasan Penjualan & Operasional</h2>
  <div class="grid-3k">
    <dl class="fact-list">
      <div><dt>Jamaah aktif</dt><dd><?= (int)($s['pilgrims'] ?? 0) ?></dd></div>
      <div><dt>Booking konfirmasi</dt><dd><?= (int)($s['bookings'] ?? 0) ?></dd></div>
      <div><dt>Nilai penjualan net</dt><dd><?= e(money((int)($s['penjualan'] ?? 0))) ?></dd></div>
    </dl>
    <dl class="fact-list">
      <div><dt>Dana terkumpul</dt><dd><?= e(money((int)($s['terkumpul'] ?? 0))) ?></dd></div>
      <div><dt>Invoice lunas</dt><dd><?= (int)($s['invoice_lunas'] ?? 0) ?>/<?= (int)($s['invoice_total'] ?? 0) ?></dd></div>
      <div><dt>Komisi terakrual</dt><dd><?= e(money((int)($s['komisi_accrued'] ?? 0))) ?></dd></div>
    </dl>
    <dl class="fact-list">
      <div><dt>Agen aktif</dt><dd><?= (int)($s['agents'] ?? 0) ?></dd></div>
      <div><dt>Kloter terbuka</dt><dd><?= (int)($s['kloter_open'] ?? 0) ?></dd></div>
      <div><dt>Event audit</dt><dd><?= (int)($s['audit_events'] ?? 0) ?></dd></div>
    </dl>
  </div>
</div>
