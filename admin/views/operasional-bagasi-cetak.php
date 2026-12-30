<?php
/** MHUTU Admin — Cetak massal bag tag QR (halaman penuh, di luar layout admin).
 *  Dipanggil via /admin/operasional/bagasi/cetak/{depId} — $dep & vars dari index.php.
 */
require_once MHUTU_ROOT . '/app/qrcode.php';
$tagsAll = bag_tags_of((int)$dep['id']);
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Cetak Bag Tag — <?= e($dep['code']) ?> — MHUTU</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', system-ui, sans-serif; background: #e8e2d2; padding: 24px; }
  .bar { background: #0d1b2a; color: #c9a227; border-radius: 12px; padding: 14px 20px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
  .bar strong { letter-spacing: 2px; }
  .bar button { background: #c9a227; color: #0d1b2a; border: 0; font-weight: 800; padding: 10px 22px; border-radius: 10px; cursor: pointer; font-size: 14px; }
  .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; max-width: 860px; margin: 0 auto; }
  .tag { background: #fff; border-radius: 14px; border: 2px solid #0d1b2a; padding: 14px; display: flex; gap: 14px; align-items: center; break-inside: avoid; page-break-inside: avoid; }
  .tag img { width: 92px; height: 92px; border-radius: 8px; }
  .tag .nm { font-weight: 900; font-size: 15px; line-height: 1.3; }
  .tag .sub { font-size: 11px; color: #5b5140; margin-top: 3px; }
  .tag .code { font-family: ui-monospace, monospace; font-size: 12px; font-weight: 700; letter-spacing: 1px; margin-top: 6px; display: inline-block; background: #faf6ee; border: 1px dashed #c9a227; border-radius: 6px; padding: 3px 8px; }
  .tag .bd { flex: 1; min-width: 0; }
  .wa { text-align: center; font-size: 11px; color: #5b5140; padding: 8px; border-top: 1px dashed #c9a227; margin-top: 6px; }
  @media print {
    body { background: #fff; padding: 0; }
    .bar { display: none; }
    .grid { max-width: none; gap: 8px; }
    .tag { border-width: 1.5px; }
  }
</style>
</head>
<body>
<div class="bar">
  <div><strong>BAG TAG — <?= e($dep['code']) ?></strong><br>
  <span style="font-size:12px;color:#c2cfdd"><?= count($tagsAll) ?> tag · <?= e($dep['pkgName'] ?? '') ?> · PT MHUTU GLOBAL SISTEM</span></div>
  <button onclick="window.print()">CETAK (<?= count($tagsAll) ?> TAG)</button>
</div>
<div class="grid">
  <?php foreach ($tagsAll as $t): ?>
    <div class="tag">
      <img src="data:image/png;base64,<?= base64_encode(qr_png((string)$t['qrPayload'], 3, 2)) ?>" alt="QR <?= e($t['code']) ?>">
      <div class="bd">
        <div class="nm"><?= e($t['fullName'] ?: '—') ?></div>
        <div class="sub">Kloter <?= e($dep['code']) ?> · paspor <?= e($t['passportMasked'] ?: '—') ?></div>
        <span class="code"><?= e($t['code']) ?></span>
        <div class="wa">Koper milik jamaah MHUTU · scan QR saat muat/keluar bus</div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($tagsAll)): ?>
    <p style="text-align:center;grid-column:1/-1;padding:40px">Belum ada tag pada kloter ini — buat lewat halaman Bagasi QR.</p>
  <?php endif; ?>
</div>
</body>
</html>
