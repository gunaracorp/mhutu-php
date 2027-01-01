<?php /** MHUTU — Portal Jamaah: Boarding Pass cetak (Batch 6) — halaman mandiri tanpa layout */ 
require_once MHUTU_ROOT . '/app/qrcode.php';
?><!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>" <?= is_rtl() ? 'dir="rtl"' : '' ?>>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e(t('portal_board_title')) ?> — <?= e((string)$pack['booking']['code']) ?></title>
<style>
  :root { --navy:#0d1b2a; --gold:#c9a227; --cream:#faf6ee; --ink:#1a1410; --ok:#1e7a46; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'Segoe UI', system-ui, -apple-system, sans-serif; background:var(--cream); color:var(--ink); padding:24px 12px 60px; }
  .toolbar { max-width:880px; margin:0 auto 18px; display:flex; gap:10px; justify-content:flex-end; }
  .toolbar .no-print { display:flex; gap:10px; }
  .tb-btn { background:var(--navy); color:#f4e9d8; border:0; border-radius:10px; padding:10px 18px; font-weight:800; font-size:14px; cursor:pointer; text-decoration:none; }
  .tb-btn.gold { background:var(--gold); color:var(--navy); }
  .bpass { max-width:880px; margin:0 auto 20px; background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 14px 44px rgba(13,27,42,.14); display:flex; flex-wrap:wrap; }
  .bp-main { flex:1 1 480px; padding:22px 26px; }
  .bp-strip { flex:0 0 220px; background:linear-gradient(160deg, var(--navy), #1b3a5b); color:#f4e9d8; padding:22px 18px; text-align:center; display:flex; flex-direction:column; align-items:center; gap:8px; }
  .bp-strip img { width:150px; height:150px; image-rendering:pixelated; background:#fff; padding:8px; border-radius:10px; }
  .bp-brand { display:flex; align-items:center; gap:10px; border-bottom:2px solid var(--gold); padding-bottom:12px; margin-bottom:14px; }
  .bp-logo { width:38px; height:38px; border-radius:50%; background:var(--navy); color:var(--gold); display:grid; place-items:center; font-weight:900; font-size:15px; }
  .bp-brand strong { font-size:18px; letter-spacing:2px; color:var(--navy); }
  .bp-brand span { font-size:11px; color:#5b5140; display:block; letter-spacing:1px; }
  .bp-title { font-size:11px; letter-spacing:3px; color:var(--gold); font-weight:900; margin-bottom:4px; }
  .bp-name { font-size:22px; font-weight:900; color:var(--navy); line-height:1.15; }
  .bp-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(120px, 1fr)); gap:10px 18px; margin-top:14px; }
  .bp-cell .l { font-size:10.5px; letter-spacing:1.5px; color:#5b5140; font-weight:800; text-transform:uppercase; }
  .bp-cell .v { font-size:14.5px; font-weight:800; color:var(--navy); }
  .bp-foot { margin-top:14px; font-size:11px; color:#5b5140; border-top:1px dashed #e0d5bc; padding-top:10px; }
  .bp-check { color:var(--ok); font-weight:800; }
  small.hijri { display:block; font-size:12px; font-weight:600; color:#5b5140; opacity:1; white-space:nowrap; }
  @media print {
    body { background:#fff; padding:0; }
    .toolbar { display:none; }
    .bpass { box-shadow:none; border:1.5px solid #d8ccae; break-inside:avoid; margin-bottom:14px; }
  }
</style>
<script src="/assets/js/hijri.js?v=<?= MHUTU_ASSET_VER ?>" defer></script>
</head>
<body>
<div class="toolbar no-print">
  <div class="no-print">
    <a class="tb-btn" href="<?= e(u('/portal/status')) ?>">← <?= e(t('portal_st_title')) ?></a>
    <button class="tb-btn gold" onclick="window.print()"><?= e(t('portal_print_btn')) ?></button>
  </div>
</div>

<?php foreach ($pack['pilgrims'] as $i => $pl): ?>
  <article class="bpass">
    <div class="bp-main">
      <div class="bp-brand">
        <div class="bp-logo">M</div>
        <div>
          <strong>MHUTU</strong>
          <span>PT MHUTU GLOBAL SISTEM</span>
        </div>
      </div>
      <div class="bp-title"><?= e(t('portal_board_title')) ?> · <?= e((string)$pack['booking']['depCode']) ?></div>
      <div class="bp-name"><?= e((string)$pl['fullName']) ?></div>
      <div class="bp-grid">
        <div class="bp-cell"><div class="l"><?= e(t('portal_code')) ?></div><div class="v"><?= e((string)$pack['booking']['code']) ?></div></div>
        <div class="bp-cell"><div class="l"><?= e(t('portal_departure')) ?></div><div class="v"><?= tanggal_id_hijri((string)$pack['booking']['departureDate'], '') ?></div></div>
        <div class="bp-cell"><div class="l"><?= e(t('portal_hotel_mak')) ?></div><div class="v"><?= e(mb_substr((string)$pack['booking']['hotelMakkah'], 0, 22)) ?></div></div>
        <div class="bp-cell"><div class="l"><?= e(t('portal_room')) ?></div><div class="v"><?= e($pl['room'] ? (string)$pl['room']['roomNo'] : '—') ?><?= $pl['bus'] ? ' · ' . e((string)$pl['bus']['busNo']) . ' / ' . e((string)$pl['bus']['seatNo']) : '' ?></div></div>
        <div class="bp-cell"><div class="l"><?= e(t('portal_sec_bag')) ?></div><div class="v"><?= e($pl['bags'] !== [] ? (string)$pl['bags'][0]['code'] : '—') ?></div></div>
        <div class="bp-cell"><div class="l"><?= e(t('paspor')) ?></div><div class="v"><?= e((string)$pl['passportMasked']) ?></div></div>
      </div>
      <div class="bp-foot">
        <span class="bp-check">✓</span> <?= e(t('portal_board_note')) ?> —
        <?= e(t('portal_board_check')) ?> · <?= e(date('d/m/Y H:i')) ?>
      </div>
    </div>
    <div class="bp-strip">
      <img src="data:image/png;base64,<?= base64_encode(qr_png((string)$pl['boardPayload'], 4, 2)) ?>" alt="QR <?= e((string)$pl['fullName']) ?>">
      <strong style="font-size:13px; letter-spacing:1px"><?= e((string)$pl['fullName']) ?></strong>
      <span style="font-size:11px; opacity:.8"><?= e((string)$pack['booking']['pkgName']) ?></span>
      <span style="font-size:10px; opacity:.65; margin-top:6px">mhutu.web.id</span>
    </div>
  </article>
<?php endforeach; ?>
</body>
</html>
