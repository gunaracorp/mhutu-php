<?php /** MHUTU Admin — Operasional Harian (Batch 1): hub semua kloter */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Operasional Harian <span class="step-tag">BATCH 1 + 3</span></h2>
      <p class="hint" style="margin:6px 0 0">Pusat kendali keberangkatan: checklist dokumen, papan kesiapan, manifest berversi, rooming, bus & kursi, bagasi QR, dan ekspor CSV untuk bandara/hotel.</p>
    </div>
  </div>
</div>

<div class="cards">
  <?php
  $totJamaah = 0;
  $totSiap = 0;
  foreach ($sum as $s) {
      $totJamaah += (int)$s['jamaah'];
      $totSiap += (int)$s['jamaah_siap'];
  }
  $totManifest = count(array_filter($sum, static fn($s) => $s['manifest']));
  $totHard = count(array_filter($sum, static fn($s) => $s['hard_fail'] > 0));
  ?>
  <div class="kpi gold"><div class="kpi-l">Kloter Terdaftar</div><div class="kpi-n"><?= count($rows) ?></div><div class="kpi-s">dalam 60 kloter terakhir</div></div>
  <div class="kpi blue"><div class="kpi-l">Jamaah di Kloter</div><div class="kpi-n"><?= $totJamaah ?></div><div class="kpi-s"><?= $totSiap ?> booking sudah confirmed</div></div>
  <div class="kpi green"><div class="kpi-l">Manifest Tersimpan</div><div class="kpi-n"><?= $totManifest ?></div><div class="kpi-s">snapshot berversi + checksum SHA-256</div></div>
  <div class="kpi red"><div class="kpi-l">Blokir Kritis Aktif</div><div class="kpi-n"><?= $totHard ?></div><div class="kpi-s">kloter dengan hard blocker belum siap</div></div>
</div>

<div class="panel">
  <h2>Papan Operasional per Kloter</h2>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr>
        <th>Kloter</th><th>Paket</th><th>Berangkat</th>
        <th>Jamaah</th><th>Dokumen</th><th>Kesiapan</th>
        <th>Manifest</th><th style="min-width:230px">Aksi</th>
      </tr>
      <?php foreach ($rows as $r): $s = $sum[(int)$r['id']] ?? []; ?>
        <tr>
          <td class="mono"><?= e($r['code']) ?></td>
          <td><?= e($r['pkgName'] ?? '—') ?></td>
          <td><?= e(tanggal_id($r['departureDate'])) ?></td>
          <td class="num">
            <strong><?= (int)($s['jamaah'] ?? 0) ?></strong>
            <span class="hint">(<?= (int)($s['jamaah_siap'] ?? 0) ?> siap)</span>
          </td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="background:#e8ecf2;border-radius:999px;height:8px;min-width:70px;flex:1;max-width:110px">
                <div style="background:<?= (int)($s['doc_pct'] ?? 0) >= 100 ? 'var(--ok)' : 'var(--gold)' ?>;height:8px;border-radius:999px;width:<?= min(100, (int)($s['doc_pct'] ?? 0)) ?>%"></div>
              </div>
              <span class="hint"><?= (int)($s['doc_verified'] ?? 0) ?>/<?= (int)($s['doc_need'] ?? 0) ?></span>
            </div>
          </td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div style="background:#e8ecf2;border-radius:999px;height:8px;min-width:70px;flex:1;max-width:110px">
                <div style="background:<?= (int)($s['ready_pct'] ?? 0) >= 100 ? 'var(--ok)' : ((int)($s['ready_pct'] ?? 0) >= 50 ? 'var(--gold)' : 'var(--warn)') ?>;height:8px;border-radius:999px;width:<?= min(100, (int)($s['ready_pct'] ?? 0)) ?>%"></div>
              </div>
              <?php if ((int)($s['hard_fail'] ?? 0) > 0): ?>
                <span class="chip err">hard ×<?= (int)$s['hard_fail'] ?></span>
              <?php else: ?>
                <span class="chip ok"><?= (int)($s['ready_pct'] ?? 0) ?>%</span>
              <?php endif; ?>
            </div>
          </td>
          <td>
            <?php if (!empty($s['manifest'])): ?>
              <span class="chip info">v<?= (int)$s['manifest']['version'] ?></span>
              <span class="hint"><?= e(tanggal_id($s['manifest']['generatedAt'], true)) ?></span>
              <?php if ((int)($s['manifest_conflicts'] ?? 0) > 0): ?>
                <span class="chip warn"><?= (int)$s['manifest_conflicts'] ?> konflik</span>
              <?php endif; ?>
            <?php else: ?>
              <span class="chip gray">belum ada</span>
            <?php endif; ?>
          </td>
          <td style="display:flex;gap:6px;flex-wrap:wrap">
            <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/checklist/' . $r['id'])) ?>">Dokumen</a>
            <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/readiness/' . $r['id'])) ?>">Kesiapan</a>
            <a class="btn btn-sm" href="<?= e(admin_url('/operasional/rooming/' . $r['id'])) ?>">Rooming</a>
            <a class="btn btn-sm" href="<?= e(admin_url('/operasional/bus/' . $r['id'])) ?>">Bus</a>
            <a class="btn btn-sm" href="<?= e(admin_url('/operasional/bagasi/' . $r['id'])) ?>">Bagasi</a>
            <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/manifest/' . $r['id'])) ?>">Manifest</a>
            <a class="btn btn-sm btn-ok" href="<?= e(admin_url('/operasional/export/' . $r['id'])) ?>">CSV</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="hint">Belum ada kloter — buat dulu di menu Keberangkatan.</td></tr>
      <?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">
    Urutan kerja yang disarankan: <strong>Dokumen</strong> (verifikasi berkas jamaah) →
    <strong>Kesiapan</strong> (visa, tiket, hotel, manasik) →
    <strong>Rooming</strong> (kamar &amp; deteksi bentrok kapasitas) →
    <strong>Bus</strong> (armada &amp; seat map) →
    <strong>Bagasi</strong> (tag QR + scan muat/keluar) →
    <strong>Manifest</strong> (snapshot resmi berversi) →
    <strong>CSV</strong> (kirim ke bandara/hotel). Semua aksi tercatat di audit trail tamper-evident.
  </p>
</div>
