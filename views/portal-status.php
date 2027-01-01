<?php /** MHUTU — Portal Jamaah: Langkah 3 — status lengkap (Batch 6) */
require_once MHUTU_ROOT . '/app/qrcode.php'; ?>
<style>
  .portal-head { display:flex; flex-wrap:wrap; gap:14px; align-items:center; justify-content:space-between; margin-bottom:8px; }
  .prog { background:#efe6cf; border-radius:999px; height:12px; overflow:hidden; margin:12px 0 4px; }
  .prog > i { display:block; height:100%; background:linear-gradient(90deg, var(--gold), var(--ok)); border-radius:999px; }
  .prog-lab { font-size:13px; color:var(--ink-soft); display:flex; justify-content:space-between; gap:10px; }
  .pj-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:18px; margin:18px 0; }
  .pj-card { background:#fff; border:1px solid #eadfc4; border-radius:var(--radius); padding:18px 20px; box-shadow:var(--shadow); }
  .pj-card h3 { margin:0 0 6px; font-size:16.5px; }
  .pj-card .muted { color:var(--ink-soft); font-size:13px; }
  .doc-chips { display:flex; flex-wrap:wrap; gap:7px; margin-top:10px; }
  .doc-chip { font-size:11.5px; font-weight:800; border-radius:999px; padding:4px 11px; border:1px solid; }
  .doc-ok { background:#e2f3e8; border-color:#bfe4cb; color:var(--ok); }
  .doc-pend { background:#fff4e3; border-color:#f0dcab; color:#8a5a00; }
  .doc-none { background:#fdecea; border-color:#f3c7c3; color:var(--warn); }
  .tag-row { display:flex; flex-wrap:wrap; gap:7px; margin-top:10px; }
  .bag-tag { font-size:12px; font-weight:800; background:var(--navy-1); color:var(--gold-3); border-radius:8px; padding:4px 10px; letter-spacing:.5px; }
  .st-sec { margin:30px 0 12px; display:flex; align-items:center; gap:12px; }
  .st-sec h2 { margin:0; font-size:21px; }
  .st-sec::after { content:""; flex:1; height:1px; background:linear-gradient(90deg, var(--gold), transparent); }
  .board-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:16px; }
  .board-mini { background:#fff; border:1px solid #eadfc4; border-radius:var(--radius); padding:16px; text-align:center; }
  .board-mini img { width:132px; height:132px; image-rendering:pixelated; }
  .room-tbl { width:100%; border-collapse:collapse; font-size:14px; background:#fff; border-radius:var(--radius); overflow:hidden; box-shadow:var(--shadow); }
  .room-tbl th { background:var(--navy-1); color:var(--gold-3); text-align:start; padding:10px 14px; font-size:12.5px; letter-spacing:1px; }
  .room-tbl td { padding:10px 14px; border-top:1px dashed #e6dcc2; }
</style>
<section class="section page-top">
  <div class="container narrow">

    <div class="portal-head reveal">
      <div>
        <p class="section-eyebrow"><?= e(t('portal_eyebrow')) ?></p>
        <h1 class="section-title" style="font-size:30px"><?= e(t('portal_st_title')) ?></h1>
        <p class="section-sub"><?= e(t('portal_logged_as', ['kode' => (string)$pack['booking']['code'], 'hp' => (string)($_SESSION['portal']['phoneMask'] ?? '')])) ?></p>
      </div>
      <a class="btn-ghost" href="<?= e(u('/portal/logout')) ?>"><?= icon_svg('lock', 'ic-inline') ?> <?= e(t('portal_out')) ?></a>
    </div>

    <div class="card-soft reveal d1" style="text-align:center">
      <span class="badge-status st-<?= e($pack['booking']['status']) ?>"><?= e(strtoupper((string)$pack['booking']['status'])) ?></span>
      <h2 style="margin:12px 0 2px"><?= e((string)$pack['booking']['pkgName']) ?></h2>
      <p class="section-sub" style="margin:0"><?= tanggal_id_hijri((string)$pack['booking']['departureDate'], ' ') ?> · <?= e((string)$pack['booking']['depCode']) ?></p>
      <?php $pct = (int)$pack['booking']['netAmount'] > 0 ? min(100, (int)round($pack['paid'] / (int)$pack['booking']['netAmount'] * 100)) : 0; ?>
      <div class="prog" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"><i style="width:<?= $pct ?>%"></i></div>
      <div class="prog-lab">
        <span><?= e(t('portal_paid')) ?>: <strong><?= e(money((int)$pack['paid'])) ?></strong> (<?= $pct ?>%)</span>
        <span><?= e(t('portal_outstanding')) ?>: <strong class="<?= $pack['outstanding'] > 0 ? '' : 'ok' ?>"><?= e(money((int)$pack['outstanding'])) ?></strong></span>
      </div>
    </div>

    <div class="st-sec reveal"><h2><?= icon_svg('plane', 'ic-mini') ?> <?= e(t('portal_sec_itin')) ?></h2></div>
    <dl class="fact-list reveal">
      <div><dt><?= e(t('portal_package')) ?></dt><dd><?= e((string)$pack['booking']['pkgName']) ?> (<?= e(t('days')) ?>: <?= (int)$pack['booking']['durationDays'] ?>)</dd></div>
      <div><dt><?= e(t('portal_departure')) ?></dt><dd><?= tanggal_id_hijri((string)$pack['booking']['departureDate']) ?> — <?= e((string)$pack['booking']['depCode']) ?></dd></div>
      <div><dt><?= e(t('portal_return')) ?></dt><dd><?= tanggal_id_hijri($pack['booking']['returnDate'] ? (string)$pack['booking']['returnDate'] : null) ?></dd></div>
      <div><dt><?= e(t('portal_hotel_mak')) ?></dt><dd><?= e((string)$pack['booking']['hotelMakkah']) ?></dd></div>
      <div><dt><?= e(t('portal_hotel_mad')) ?></dt><dd><?= e((string)$pack['booking']['hotelMadinah']) ?></dd></div>
      <div><dt><?= e(t('portal_airline')) ?></dt><dd><?= e((string)$pack['booking']['airline']) ?></dd></div>
    </dl>

    <div class="st-sec reveal"><h2><?= icon_svg('users', 'ic-mini') ?> <?= e(t('portal_sec_pilgrim')) ?></h2></div>
    <div class="pj-grid">
      <?php foreach ($pack['pilgrims'] as $pl): ?>
        <div class="pj-card">
          <h3><?= e((string)$pl['fullName']) ?></h3>
          <div class="muted"><?= e($pl['passengerType'] === 'anak' ? t('child') : t('adult')) ?> · <?= e(t('paspor')) ?> <?= e((string)$pl['passportMasked']) ?></div>
          <div class="doc-chips">
            <?php foreach ($pl['docs'] as $d): $stt = (string)$d['status']; ?>
              <span class="doc-chip <?= $stt === 'terverifikasi' ? 'doc-ok' : ($stt === 'belum_ada' || $stt === 'ditolak' ? 'doc-none' : 'doc-pend') ?>">
                <?= e(doc_type_label((string)$d['docType'])) ?>: <?= e(t('doc_' . $stt)) ?>
              </span>
            <?php endforeach; ?>
          </div>
          <?php if ($pl['vaultCount'] > 0): ?>
            <div class="muted" style="margin-top:8px"><?= icon_svg('shield', 'ic-mini') ?> <?= e(t('portal_vault_count', ['n' => (string)$pl['vaultCount']])) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="st-sec reveal"><h2><?= icon_svg('wallet', 'ic-mini') ?> <?= e(t('portal_sec_bill')) ?></h2></div>
    <?php if ($pack['invoices'] === []): ?>
      <div class="alert-soft reveal"><?= e(t('portal_no_invoice')) ?></div>
    <?php else: ?>
      <table class="room-tbl reveal">
        <tr><th><?= e(t('portal_inv_no')) ?></th><th><?= e(t('portal_inv_status')) ?></th><th><?= e(t('portal_total')) ?></th></tr>
        <?php foreach ($pack['invoices'] as $inv): ?>
          <tr>
            <td><strong><?= e((string)$inv['number']) ?></strong></td>
            <td><span class="badge-status st-<?= e($inv['status'] === 'paid' ? 'confirmed' : 'pending_payment') ?>"><?= e(t('inv_' . (string)$inv['status'])) ?></span></td>
            <td><strong><?= e(money((int)$inv['totalAmount'])) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
    <?php if ($pack['receipts'] !== []): ?>
      <table class="room-tbl reveal d1" style="margin-top:14px">
        <tr><th><?= e(t('portal_receipt_no')) ?></th><th><?= e(t('portal_channel')) ?></th><th><?= e(t('portal_amount')) ?></th><th><?= e(t('portal_status')) ?></th></tr>
        <?php foreach ($pack['receipts'] as $r): ?>
          <tr>
            <td><?= e((string)$r['number']) ?></td>
            <td><?= e(strtoupper((string)$r['channel'])) ?></td>
            <td><?= e(money((int)$r['amount'])) ?></td>
            <td><span class="<?= in_array($r['verificationStatus'], ['reconciled', 'pending_reconciliation'], true) ? 'ok' : '' ?>"><?= e(t('rct_' . (string)$r['verificationStatus'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <div class="st-sec reveal"><h2><?= icon_svg('kaaba', 'ic-mini') ?> <?= e(t('portal_sec_room')) ?></h2></div>
    <table class="room-tbl reveal">
      <tr><th><?= e(t('portal_pilgrims')) ?></th><th><?= e(t('portal_room')) ?></th><th><?= e(t('portal_room_type')) ?></th><th><?= e(t('portal_hotel')) ?></th></tr>
      <?php foreach ($pack['pilgrims'] as $pl): ?>
        <tr>
          <td><?= e((string)$pl['fullName']) ?></td>
          <td><strong><?= e($pl['room'] ? (string)$pl['room']['roomNo'] : '—') ?></strong></td>
          <td><?= e($pl['room'] ? (MHUTU_ROOM_LABEL[strtoupper((string)$pl['room']['roomType'])] ?? (string)$pl['room']['roomType']) : '—') ?></td>
          <td><?= e($pl['room'] ? (string)$pl['room']['hotelName'] : t('portal_not_assigned')) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>

    <div class="st-sec reveal"><h2><?= icon_svg('plane', 'ic-mini') ?> <?= e(t('portal_sec_bus')) ?></h2></div>
    <table class="room-tbl reveal">
      <tr><th><?= e(t('portal_pilgrims')) ?></th><th><?= e(t('portal_bus')) ?></th><th><?= e(t('portal_seat')) ?></th><th><?= e(t('portal_plate')) ?></th></tr>
      <?php foreach ($pack['pilgrims'] as $pl): ?>
        <tr>
          <td><?= e((string)$pl['fullName']) ?></td>
          <td><strong><?= e($pl['bus'] ? (string)$pl['bus']['busNo'] : '—') ?></strong></td>
          <td><?= e($pl['bus'] ? (string)$pl['bus']['seatNo'] : '—') ?></td>
          <td><?= e($pl['bus'] ? (string)$pl['bus']['plateNo'] : t('portal_not_assigned')) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>

    <div class="st-sec reveal"><h2><?= icon_svg('box', 'ic-mini') ?> <?= e(t('portal_sec_bag')) ?></h2></div>
    <div class="pj-grid">
      <?php foreach ($pack['pilgrims'] as $pl): ?>
        <div class="pj-card">
          <h3 style="font-size:15px"><?= e((string)$pl['fullName']) ?></h3>
          <?php if ($pl['bags'] === []): ?>
            <div class="muted"><?= e(t('portal_not_assigned')) ?></div>
          <?php else: ?>
            <div class="tag-row">
              <?php foreach ($pl['bags'] as $bg): ?>
                <span class="bag-tag"><?= icon_svg('box', 'ic-mini') ?> <?= e((string)$bg['code']) ?> · <?= e(ucfirst((string)$bg['status'])) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="st-sec reveal"><h2><?= icon_svg('check', 'ic-mini') ?> <?= e(t('portal_sec_board')) ?></h2></div>
    <p class="section-sub reveal"><?= e(t('portal_board_sub')) ?></p>
    <div class="board-grid reveal d1">
      <?php foreach ($pack['pilgrims'] as $pl): ?>
        <div class="board-mini">
          <img src="data:image/png;base64,<?= base64_encode(qr_png((string)$pl['boardPayload'], 3, 2)) ?>" alt="QR <?= e((string)$pl['fullName']) ?>" width="132" height="132">
          <strong><?= e((string)$pl['fullName']) ?></strong>
          <div class="muted"><?= e((string)$pack['booking']['depCode']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="center reveal d2"><a class="btn" href="<?= e(u('/portal/boarding')) ?>" target="_blank" rel="noopener"><?= icon_svg('doc', 'ic-inline') ?> <?= e(t('portal_board_print')) ?></a></p>

    <div class="alert-soft ok reveal d2" style="margin-top:26px">
      <?= icon_svg('phone', 'ic-mini') ?> <?= e(t('portal_help')) ?>
      <a href="<?= e(wa_link(setting('wa_number'), t('wa_ask_booking', ['kode' => (string)$pack['booking']['code']]))) ?>" target="_blank" rel="noopener">WhatsApp</a>
    </div>
  </div>
</section>
