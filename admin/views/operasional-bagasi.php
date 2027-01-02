<?php /** MHUTU Admin — Bagasi QR: generate tag, scan in/out, cetak massal (Batch 3) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Bagasi QR — <span class="mono"><?= e($dep['code']) ?></span></h2>
      <p class="hint" style="margin:6px 0 0">
        Tag koper jamaah dengan QR <span class="mono">mhutu-bag-v1</span> — scan muat/keluar via kamera HP (BarcodeDetector) atau input manual.
      </p>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional')) ?>">← Papan Operasional</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/rooming/' . (int)$dep['id'])) ?>">Rooming</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/bus/' . (int)$dep['id'])) ?>">Bus & Kursi</a>
      <a class="btn btn-sm" target="_blank" href="<?= e(admin_url('/operasional/bagasi/cetak/' . (int)$dep['id'])) ?>">CETAK TAG MASSAL</a>
    </div>
  </div>
  <p class="hint" style="margin-top:10px">
    Tag: <strong><?= count($tags) ?></strong>
    · dibuat <strong><?= (int)($stats['dibuat'] ?? 0) ?></strong>
    · dimuat <strong><?= (int)($stats['dimuat'] ?? 0) ?></strong>
    · dikeluarkan <strong><?= (int)($stats['dikeluarkan'] ?? 0) ?></strong>
    · total scan masuk/keluar: <?= (int)($stats['scan_in'] ?? 0) ?>/<?= (int)($stats['scan_out'] ?? 0) ?>
  </p>
  <?php if (isset($_GET['generated'])): ?>
    <div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">
      <?= (int)$_GET['generated'] ?> bag tag baru dibuat — tercatat di audit trail.
    </div>
  <?php endif; ?>
  <?php if (!empty($_GET['scanned'])): ?>
    <div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">
      Tag <?= e((string)$_GET['scanned']) ?> berhasil dipindai — status diperbarui.
    </div>
  <?php endif; ?>
  <?php if (!empty($_GET['err'])): ?>
    <div style="margin-top:10px;background:#fdecea;color:#b3261e;font-weight:800;padding:10px 16px;border-radius:10px"><?= e((string)$_GET['err']) ?></div>
  <?php endif; ?>
  <?php if ($hasil): ?>
    <div style="margin-top:10px;background:<?= $hasil['ok'] ? '#e2f3e8' : '#fdecea' ?>;color:<?= $hasil['ok'] ? '#1e7a46' : '#b3261e' ?>;font-weight:800;padding:10px 16px;border-radius:10px">
      <?= $hasil['ok'] ? 'HASIL SCAN: ' : 'SCAN DITOLAK: ' ?><?= e($hasil['msg']) ?>
    </div>
  <?php endif; ?>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Buat Tag</h2>
    <form method="post" action="<?= e(admin_url('/operasional/bagasi/generate')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">
      <p class="hint" style="margin-bottom:12px">Membuat tag hanya untuk jamaah yang belum punya tag (idempoten — tag lama tidak disentuh).</p>
      <button class="btn" type="submit">GENERATE TAG BAGASI</button>
    </form>
  </div>
  <div class="panel">
    <h2>Pindai Bagasi</h2>
    <form method="post" action="<?= e(admin_url('/operasional/bagasi/scan')) ?>" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">
      <div class="form-row">
        <label>Kode Tag (scan/foto QR atau ketik)<input name="code" id="bagCode" required placeholder="BT-26-XXXXXX" autocomplete="off"></label>
        <label>Aksi
          <select name="kind">
            <option value="in">MUAT (masuk ke bus)</option>
            <option value="out">KELUAR (turun dari bus)</option>
          </select>
        </label>
        <label>Catatan<input name="note" placeholder="opsional — posisi, kendala"></label>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="btn" type="submit">PROSES SCAN</button>
        <button class="btn btn-ghost" type="button" id="bagCamBtn">SCAN KAMERA</button>
      </div>
      <video id="bagCam" style="display:none;width:100%;max-width:320px;border-radius:12px;margin-top:10px" playsinline></video>
      <p class="hint" id="bagCamMsg"></p>
    </form>
    <script>
    (function () {
      var btn = document.getElementById('bagCamBtn');
      if (!btn) return;
      var video = document.getElementById('bagCam'), msg = document.getElementById('bagCamMsg'), input = document.getElementById('bagCode');
      var stream = null, loop = null;
      btn.addEventListener('click', function () {
        if (!('BarcodeDetector' in window)) {
          msg.textContent = 'Kamera QR butuh BarcodeDetector API (Chrome/Android). Pakai input manual.';
          return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (s) {
          stream = s;
          video.srcObject = s;
          video.style.display = 'block';
          video.play();
          var det = new BarcodeDetector();
          loop = setInterval(function () {
            det.detect(video).then(function (codes) {
              if (codes && codes.length) {
                input.value = codes[0].rawValue.split('|')[1] || codes[0].rawValue;
                msg.textContent = 'QR terbaca: ' + input.value;
                clearInterval(loop);
              }
            }).catch(function () {});
          }, 500);
        }).catch(function () {
          msg.textContent = 'Kamera tidak dapat diakses — pakai input manual.';
        });
      });
    })();
    </script>
  </div>
</div>

<div class="panel">
  <h2>Daftar Tag <span class="step-tag"><?= count($tags) ?> tag</span></h2>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>Kode</th><th>Jamaah</th><th>Status</th><th>Scan Terakhir</th><th>Waktu</th></tr>
      <?php foreach ($tags as $t): ?>
        <tr>
          <td class="mono"><strong><?= e($t['code']) ?></strong></td>
          <td><?= e($t['fullName'] ?: '—') ?></td>
          <td>
            <?php if ($t['status'] === 'dimuat'): ?><span class="chip ok">DIMUAT</span>
            <?php elseif ($t['status'] === 'dikeluarkan'): ?><span class="chip gray">DIKELUARKAN</span>
            <?php else: ?><span class="chip info">DIBUAT</span><?php endif; ?>
          </td>
          <td>
            <?php if ($t['lastScan']): ?>
              <span class="chip <?= $t['lastScan'] === 'in' ? 'ok' : 'gray' ?>"><?= $t['lastScan'] === 'in' ? 'MUAT' : 'KELUAR' ?></span>
            <?php else: ?><span class="hint">—</span><?php endif; ?>
          </td>
          <td class="hint"><?= e(tanggal_id($t['lastScanAt'], true)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($tags)): ?>
        <tr><td colspan="5" class="hint">Belum ada tag — klik GENERATE TAG BAGASI. Tag menempel pada setiap jamaah kloter (1 jamaah = 1 tag).</td></tr>
      <?php endif; ?>
    </table>
  </div>
</div>
