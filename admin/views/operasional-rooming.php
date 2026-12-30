<?php /** MHUTU Admin — Rooming: penugasan kamar per kloter (Batch 3) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Rooming — <span class="mono"><?= e($dep['code']) ?></span></h2>
      <p class="hint" style="margin:6px 0 0">
        <?= e($dep['pkgName'] ?? '') ?> · berangkat <?= e(tanggal_id($dep['departureDate'])) ?>
        · hotel Makkah: <?= e($dep['hotelMakkah'] ?: '—') ?> · hotel Madinah: <?= e($dep['hotelMadinah'] ?: '—') ?>
      </p>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional')) ?>">← Papan Operasional</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/checklist/' . (int)$dep['id'])) ?>">Checklist</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/bus/' . (int)$dep['id'])) ?>">Bus & Kursi</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/bagasi/' . (int)$dep['id'])) ?>">Bagasi QR</a>
      <a class="btn btn-sm" href="<?= e(admin_url('/operasional/manifest/' . (int)$dep['id'])) ?>">Manifest →</a>
    </div>
  </div>
  <?php $nAlloc = count(array_filter($matrix, static fn($r) => !empty($r['roomNo']))); ?>
  <p class="hint" style="margin-top:10px">
    <strong><?= $nAlloc ?></strong>/<?= count($matrix) ?> jamaah sudah punya kamar
    · konflik kamar: <strong><?= count($conflicts) ?></strong>
    · kapasitas: Single 1 · Double 2 · Triple 3 · Quad 4
  </p>
  <?php if (!empty($_GET['saved'])): ?>
    <div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">
      <?= (int)$_GET['saved'] ?> penugasan kamar tersimpan — tercatat di audit trail.
    </div>
  <?php endif; ?>
  <?php if (!empty($_GET['err'])): ?>
    <div style="margin-top:10px;background:#fdecea;color:#b3261e;font-weight:800;padding:10px 16px;border-radius:10px"><?= e((string)$_GET['err']) ?></div>
  <?php endif; ?>
</div>

<?php if ($conflicts): ?>
<div class="panel" style="border-left:4px solid var(--warn)">
  <h2>Deteksi Bentrok Kapasitas <span class="chip err"><?= count($conflicts) ?></span></h2>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Jenis</th><th>Lokasi</th><th>Detail</th></tr>
      <?php foreach ($conflicts as $c): ?>
        <tr>
          <td><span class="chip <?= $c['kind'] === 'kapasitas' ? 'err' : 'warn' ?>"><?= e($c['kind'] === 'kapasitas' ? 'MELEBIHI KAPASITAS' : 'TIPE CAMPUR') ?></span></td>
          <td class="mono"><?= e($c['ref']) ?></td>
          <td><?= e($c['detail']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php endif; ?>

<form method="post" action="<?= e(admin_url('/operasional/rooming/save')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">
  <div class="panel">
    <h2>Penugasan Kamar <span class="step-tag"><?= count($matrix) ?> jamaah</span></h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr>
          <th>Jamaah</th>
          <th>Booking</th>
          <th style="min-width:170px">Hotel</th>
          <th style="min-width:110px">Kamar</th>
          <th style="min-width:130px">Tipe</th>
          <th>Bag Tag</th>
        </tr>
        <?php foreach ($matrix as $r): ?>
          <tr>
            <td>
              <strong><?= e($r['fullName']) ?></strong>
              <?php if (!empty($r['roomNo'])): ?><span class="chip ok"><?= e($r['roomNo']) ?></span><?php endif; ?>
              <span class="hint" style="display:block"><?= e($r['gender'] === 'F' ? 'Wanita' : 'Pria') ?> · paspor <?= e($r['passportMasked'] ?: '—') ?></span>
            </td>
            <td>
              <span class="mono"><?= e($r['bookingCode']) ?></span>
              <span class="hint" style="display:block"><?= e($r['bookingStatus']) ?></span>
            </td>
            <td>
              <input name="room[<?= (int)$r['bpId'] ?>][hotelName]" value="<?= e($r['hotelName'] ?: ($dep['hotelMakkah'] ?? '')) ?>" placeholder="Nama hotel">
            </td>
            <td><input name="room[<?= (int)$r['bpId'] ?>][roomNo]" value="<?= e($r['roomNo'] ?? '') ?>" placeholder="mis. 518"></td>
            <td>
              <select name="room[<?= (int)$r['bpId'] ?>][roomType]">
                <option value="">— pilih —</option>
                <?php foreach (MHUTU_ROOM_LABEL as $t => $lbl): ?>
                  <option value="<?= e($t) ?>" <?= ($r['roomType'] ?? '') === $t ? 'selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <?php if (!empty($r['bagCode'])): ?>
                <span class="chip gray mono"><?= e($r['bagCode']) ?></span>
              <?php else: ?>
                <span class="hint">belum dibuat</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($matrix)): ?>
          <tr><td colspan="6" class="hint">Belum ada jamaah terdaftar pada kloter ini.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    <div style="margin-top:16px">
      <button class="btn" type="submit">SIMPAN SEKALIAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/operasional/rooming/' . (int)$dep['id'])) ?>">Reset</a>
    </div>
  </div>
</form>

<div class="panel">
  <h2>Rekap Penghuni per Kamar</h2>
  <?php
  $byRoom = [];
  foreach ($matrix as $r) {
      if (!empty($r['roomNo'])) {
          $key = trim((string)$r['hotelName']) . ' · ' . $r['roomNo'];
          $byRoom[$key][] = $r;
      }
  }
  ?>
  <?php if ($byRoom): ?>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>Kamar</th><th>Tipe</th><th>Penghuni</th><th>Status</th></tr>
        <?php foreach ($byRoom as $key => $list): ?>
          <?php
          $tipe = $list[0]['roomType'] ?? '';
          $cap = MHUTU_ROOM_CAP[$tipe] ?? 0;
          $mix = count(array_unique(array_column($list, 'roomType'))) > 1;
          $over = $cap > 0 && count($list) > $cap;
          ?>
          <tr>
            <td class="mono"><?= e($key) ?></td>
            <td><?= e(MHUTU_ROOM_LABEL[$tipe] ?? ($tipe ?: '—')) ?></td>
            <td><?= e(implode(', ', array_column($list, 'fullName'))) ?></td>
            <td>
              <?php if ($over): ?><span class="chip err">LEBIH <?= count($list) ?>/<?= $cap ?></span>
              <?php elseif ($mix): ?><span class="chip warn">TIPE CAMPUR</span>
              <?php else: ?><span class="chip ok"><?= count($list) ?>/<?= $cap ?: count($list) ?></span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php else: ?>
    <p class="hint">Belum ada penugasan kamar — isi tabel di atas lalu SIMPAN SEKALIAN.</p>
  <?php endif; ?>
</div>
