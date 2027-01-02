<?php /** MHUTU Admin — Dashboard */ $s = $stats ?? []; ?>
<div class="cards">
  <div class="kpi gold"><div class="kpi-l">Jamaah Aktif</div><div class="kpi-n"><?= (int)($s['pilgrims'] ?? 0) ?></div><div class="kpi-s">tercatat di sistem</div></div>
  <div class="kpi blue"><div class="kpi-l">Booking Konfirmasi</div><div class="kpi-n"><?= (int)($s['bookings'] ?? 0) ?></div><div class="kpi-s">kloter aktif: <?= (int)($s['kloter_open'] ?? 0) ?></div></div>
  <div class="kpi gold"><div class="kpi-l">Penjualan (Net)</div><div class="kpi-n"><?= e(money((int)($s['penjualan'] ?? 0))) ?></div><div class="kpi-s">status confirmed+completed</div></div>
  <div class="kpi green"><div class="kpi-l">Dana Terkumpul</div><div class="kpi-n"><?= e(money((int)($s['terkumpul'] ?? 0))) ?></div><div class="kpi-s">pembayaran terekonsiliasi</div></div>
  <div class="kpi red"><div class="kpi-l">Komisi Terakrual</div><div class="kpi-n"><?= e(money((int)($s['komisi_accrued'] ?? 0))) ?></div><div class="kpi-s">agen aktif: <?= (int)($s['agents'] ?? 0) ?></div></div>
  <div class="kpi"><div class="kpi-l">Invoice Lunas</div><div class="kpi-n"><?= (int)($s['invoice_lunas'] ?? 0) ?>/<?= (int)($s['invoice_total'] ?? 0) ?></div><div class="kpi-s">event audit: <?= (int)($s['audit_events'] ?? 0) ?></div></div>
</div>

<div class="panel">
  <h2>Pengadaan & Amanah Berbukti <span class="step-tag">BATCH 5</span></h2>
  <?php $p5 = $proc5 ?? []; ?>
  <div class="cards">
    <div class="kpi blue"><div class="kpi-l">PO Terbuka</div><div class="kpi-n"><?= (int)($p5['po_terbuka'] ?? 0) ?></div><div class="kpi-s">dari <?= (int)($p5['po_total'] ?? 0) ?> PO</div></div>
    <div class="kpi green"><div class="kpi-l">Faktur Cocok</div><div class="kpi-n"><?= (int)($p5['inv_cocok'] ?? 0) ?></div><div class="kpi-s">3-way match penuh</div></div>
    <div class="kpi red"><div class="kpi-l">Faktur Selisih</div><div class="kpi-n"><?= (int)($p5['inv_selisih'] ?? 0) ?></div><div class="kpi-s">diblokir dari pembayaran</div></div>
    <div class="kpi gold"><div class="kpi-l">Dokumen Vault</div><div class="kpi-n"><?= (int)($p5['vault_total'] ?? 0) ?></div><div class="kpi-s">hash SHA-256 terjaga</div></div>
    <div class="kpi red"><div class="kpi-l">Stok Rendah</div><div class="kpi-n"><?= (int)($p5['stok_low'] ?? 0) ?></div><div class="kpi-s">item ≤ titik pesan</div></div>
  </div>
  <p class="hint">
    <a href="<?= e(admin_url('/vault')) ?>">Vault Dokumen</a> ·
    <a href="<?= e(admin_url('/pembelian')) ?>">Pembelian & 3-Way Match</a> ·
    <a href="<?= e(admin_url('/gudang')) ?>">Gudang & Inventori</a> ·
    <a href="<?= e(admin_url('/gudang/opname')) ?>">Stock Opname</a>
  </p>
</div>

<div class="panel">
  <h2>Portal Jamaah Terhubung <span class="step-tag">BATCH 6</span></h2>
  <?php $p6 = $portal6 ?? []; ?>
  <div class="cards">
    <div class="kpi blue"><div class="kpi-l">OTP 24 Jam</div><div class="kpi-n"><?= (int)($p6['req24'] ?? 0) ?></div><div class="kpi-s">permintaan kode masuk</div></div>
    <div class="kpi green"><div class="kpi-l">Masuk Sukses</div><div class="kpi-n"><?= (int)($p6['ok24'] ?? 0) ?></div><div class="kpi-s">verifikasi OTP OK</div></div>
    <div class="kpi red"><div class="kpi-l">Gagal / Terkunci</div><div class="kpi-n"><?= (int)($p6['fail24'] ?? 0) ?></div><div class="kpi-s">5x salah = kode dikunci</div></div>
    <div class="kpi gold"><div class="kpi-l">OTP Aktif</div><div class="kpi-n"><?= (int)($p6['aktif'] ?? 0) ?></div><div class="kpi-s">menunggu diverifikasi</div></div>
  </div>
  <p class="hint">
    <a href="<?= e(admin_url('/portal-log')) ?>">Monitor Portal Jamaah</a> ·
    <a href="<?= e(admin_url('/pengaturan')) ?>">Kanal OTP (demo / WhatsApp gateway)</a>
  </p>
</div>

<?php /* ═══ GRAFIK DASHBOARD (v3.5.0) — data dirakit di app/charts.php (JSON), digambar oleh ECharts
       lewat assets/js/charts.js. TANPA JS/ECharts: grafik batang SVG + tabel di bawah tetap tampil. ═══ */
$series = $series ?? [];   // admin_trend_series(): 14 hari kontinu
$bstat = $bstat ?? [];     // admin_booking_status_counts(): status => jumlah
$max = 1;
$adaTrend = false;
foreach ($series as $r) {
    $max = max($max, (int)$r['total'], (int)$r['paid']);
    $adaTrend = $adaTrend || (int)$r['total'] > 0 || (int)$r['paid'] > 0;
}
$bTotal = array_sum($bstat);
$bWarna = ['completed' => 'ok', 'confirmed' => 'ok', 'pending_payment' => 'gold', 'draft' => 'gray', 'cancelled' => 'err', 'other' => 'gray']; // titik fallback
$bItem = $bTotal > 0 ? chart_status_spec($bstat)['data'] : [];
?>
<div class="grid-2">
  <div class="panel">
    <h2>Tren 14 Hari <span class="step-tag">grafik otomatis</span></h2>
    <?php if (!$adaTrend): ?>
      <p class="hint">Belum ada booking atau pembayaran 14 hari terakhir. Buat booking pertama untuk melihat grafik.</p>
    <?php else: ?>
    <div class="chart-wrap">
      <div class="chart-canvas" data-mhutu-chart="trend" data-mhutu-chart-src="chart-trend" role="img" aria-label="Grafik tren nilai booking dan pembayaran 14 hari terakhir" hidden></div>
      <div class="chart-fallback">
        <svg class="chart-svg" viewBox="0 0 560 160" preserveAspectRatio="none" role="img" aria-label="Tren nilai booking 14 hari terakhir (tanpa JavaScript)">
          <defs>
            <linearGradient id="gbar" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#e8c96a"/><stop offset="1" stop-color="#c9a227"/>
            </linearGradient>
          </defs>
          <?php $bw = 560 / max(1, count($series)) - 6; $i = 0;
          foreach ($series as $r): $h = (int)round((int)$r['total'] / $max * 120); $x = $i * (560 / max(1, count($series))) + 3; $y = 140 - $h; ?>
            <rect class="chart-bar" x="<?= $x ?>" y="<?= $y ?>" width="<?= max(6, $bw) ?>" height="<?= max(2, $h) ?>" rx="4" fill="url(#gbar)">
              <title><?= e($r['d']) ?> — nilai booking <?= e(money((int)$r['total'])) ?> (<?= (int)$r['n'] ?> booking) · pembayaran <?= e(money((int)$r['paid'])) ?></title>
              <animate attributeName="height" from="0" to="<?= max(2, $h) ?>" dur=".6s" fill="freeze"/>
              <animate attributeName="y" from="140" to="<?= $y ?>" dur=".6s" fill="freeze"/>
            </rect>
          <?php $i++; endforeach; ?>
          <line x1="0" y1="140.5" x2="560" y2="140.5" stroke="#e8e2d2" stroke-width="1.5"/>
        </svg>
        <p class="hint">Nilai booking per hari (Rp). Arahkan kursor ke batang untuk detail.</p>
      </div>
    </div>
    <details class="chart-data">
      <summary>Data tabel</summary>
      <div class="tbl-wrap">
        <table class="tbl">
          <tr><th>Hari</th><th>Nilai booking</th><th>Booking</th><th>Pembayaran diterima</th></tr>
          <?php foreach ($series as $r): ?>
            <tr><td class="nw"><?= e(tanggal_id($r['d'])) ?></td><td><?= e(money((int)$r['total'])) ?></td><td><?= (int)$r['n'] ?></td><td><?= e(money((int)$r['paid'])) ?></td></tr>
          <?php endforeach; ?>
        </table>
      </div>
    </details>
    <p class="hint">Batang: nilai booking per hari · garis: pembayaran ter-rekonsiliasi per hari (Rp). Grafik interaktif butuh JavaScript — tanpa itu grafik batang di atas tetap tampil.</p>
    <script type="application/json" id="chart-trend"><?= chart_json(chart_trend_spec($series)) ?></script>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h2>Status Booking <span class="step-tag">grafik otomatis</span></h2>
    <?php if ($bTotal === 0): ?>
      <p class="hint">Belum ada booking. Buat booking pertama untuk melihat grafik.</p>
    <?php else: ?>
    <div class="chart-wrap">
      <div class="chart-canvas" data-mhutu-chart="donut" data-mhutu-chart-src="chart-status" role="img" aria-label="Grafik jumlah booking per status" hidden></div>
      <div class="chart-fallback">
        <ul class="chart-legend">
          <?php foreach ($bItem as $d): ?>
            <li><span><span class="dot dot-<?= e($bWarna[$d['key']] ?? 'gray') ?>"></span><?= e($d['name']) ?></span><span><strong><?= (int)$d['value'] ?></strong> · <?= (int)round((int)$d['value'] / $bTotal * 100) ?>%</span></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
    <details class="chart-data">
      <summary>Data tabel</summary>
      <div class="tbl-wrap">
        <table class="tbl">
          <tr><th>Status</th><th>Booking</th><th>Porsi</th></tr>
          <?php foreach ($bItem as $d): ?>
            <tr><td><?= e($d['name']) ?></td><td><?= (int)$d['value'] ?></td><td><?= (int)round((int)$d['value'] / $bTotal * 100) ?>%</td></tr>
          <?php endforeach; ?>
        </table>
      </div>
    </details>
    <p class="hint">Jumlah booking per status — total <?= (int)$bTotal ?> booking.</p>
    <script type="application/json" id="chart-status"><?= chart_json(chart_status_spec($bstat)) ?></script>
    <?php endif; ?>
  </div>
</div>

<?php if ($adaTrend || $bTotal > 0): /* ECharts HANYA di halaman dashboard; defer menjamin urutan eksekusi */ ?>
<script src="/assets/vendor/echarts/echarts.min.js?v=6.1.0" defer></script>
<script src="/assets/js/charts.js?v=<?= MHUTU_ASSET_VER ?>" defer></script>
<?php endif; ?>
  <div class="panel">
    <h2>Integritas Audit Trail</h2>
    <?php $chain = $chain ?? ['ok' => true, 'checked' => 0, 'total' => 0]; ?>
    <?php if ($chain['ok']): ?>
      <span class="chain-ok"><?= icon_svg('shield', 'ic-mini') ?> RANTAI HASH UTUH — <?= (int)$chain['checked'] ?>/<?= (int)$chain['total'] ?> event terverifikasi</span>
    <?php else: ?>
      <span class="chain-bad"><?= icon_svg('lock', 'ic-mini') ?> RANTAI HASH TERPUTUS di event #<?= (int)$chain['broken_at'] ?> — segera investigasi!</span>
    <?php endif; ?>
    <p class="hint" style="margin-top:12px">Setiap aksi admin di-hash SHA-256 berantai (baris n+1 berisi hash baris n). Mengubah catatan lama akan memutus rantai dan langsung terdeteksi — bukti audit siap untuk auditor eksternal.</p>
    <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/audit')) ?>" style="margin-top:14px">Buka Audit Trail</a>
  </div>

<div class="panel">
  <h2>Aktivitas Terbaru</h2>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Waktu</th><th>Aktor</th><th>Peran</th><th>Aksi</th><th>Objek</th><th>Ringkasan</th></tr>
      <?php foreach (($auditBaru ?? []) as $a): ?>
        <tr>
          <td class="mono"><?= e($a['occurredAt']) ?></td>
          <td><?= e($a['actorName']) ?></td>
          <td><span class="chip gray"><?= e($a['actorRole']) ?></span></td>
          <td><span class="chip gold"><?= e($a['actionCode']) ?></span></td>
          <td><?= e($a['subjectType']) ?>#<?= e($a['subjectId'] ?? '-') ?></td>
          <td><?= e($a['summary']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($auditBaru)): ?><tr><td colspan="6" class="hint">Belum ada aktivitas.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
