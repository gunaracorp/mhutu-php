<?php /** MHUTU Admin — Bus & seat map per kloter (Batch 3) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Bus & Kursi — <span class="mono"><?= e($dep['code']) ?></span></h2>
      <p class="hint" style="margin:6px 0 0">
        <?= e($dep['pkgName'] ?? '') ?> · berangkat <?= e(tanggal_id($dep['departureDate'])) ?> · seat map sederhana per armada
      </p>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional')) ?>">← Papan Operasional</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/rooming/' . (int)$dep['id'])) ?>">Rooming</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/bagasi/' . (int)$dep['id'])) ?>">Bagasi QR</a>
    </div>
  </div>
  <?php
  $nSeat = count(array_filter($matrix, static fn($r) => !empty($r['busNo']) && (int)$r['seatNo'] > 0));
  $fleetN = count($fleet);
  $capTotal = array_sum(array_map(static fn($f) => (int)$f['capacity'], $fleet));
  ?>
  <p class="hint" style="margin-top:10px">
    Armada: <strong><?= $fleetN ?></strong> bus · kapasitas total <strong><?= $capTotal ?></strong> kursi
    · kursi terisi <strong><?= $nSeat ?></strong>/<?= max(count($matrix), 1) ?> jamaah
    · konflik: <strong><?= count($conflicts) ?></strong>
  </p>
  <?php if (!empty($_GET['saved'])): ?>
    <div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">
      <?= (int)$_GET['saved'] ?> data armada/kursi tersimpan — tercatat di audit trail.
    </div>
  <?php endif; ?>
  <?php if (!empty($_GET['err'])): ?>
    <div style="margin-top:10px;background:#fdecea;color:#b3261e;font-weight:800;padding:10px 16px;border-radius:10px"><?= e((string)$_GET['err']) ?></div>
  <?php endif; ?>
</div>

<form method="post" action="<?= e(admin_url('/operasional/bus/save')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">

  <div class="panel">
    <h2>Armada <span class="step-tag"><?= $fleetN ?> bus</span></h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th style="width:90px">Bus</th><th style="min-width:130px">Plat Nomor</th><th style="min-width:180px">Pengemudi</th><th style="width:120px">Kapasitas</th><th>Terisi</th></tr>
        <?php
        $terisi = [];
        foreach ($matrix as $r) {
            if (!empty($r['busNo'])) {
                $terisi[$r['busNo']] = ($terisi[$r['busNo']] ?? 0) + 1;
            }
        }
        $slotBaru = max(0, 2 - $fleetN);
        foreach ($fleet as $busNo => $f): ?>
          <tr>
            <td class="mono"><strong><?= e($busNo) ?></strong></td>
            <td><input name="fleet[<?= e($busNo) ?>][plateNo]" value="<?= e($f['plateNo'] ?? '') ?>" placeholder="B 1234 UMH"></td>
            <td><input name="fleet[<?= e($busNo) ?>][driverName]" value="<?= e($f['driverName'] ?? '') ?>" placeholder="Nama pengemudi"></td>
            <td><input type="number" min="0" max="99" name="fleet[<?= e($busNo) ?>][capacity]" value="<?= (int)($f['capacity'] ?? 0) ?>"></td>
            <td><span class="chip <?= ((int)($f['capacity'] ?? 0) > 0 && ($terisi[$busNo] ?? 0) > (int)$f['capacity']) ? 'err' : 'info' ?>"><?= $terisi[$busNo] ?? 0 ?>/<?= (int)($f['capacity'] ?? 0) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php for ($i = 0; $i < $slotBaru; $i++): ?>
          <tr>
            <td class="mono"><strong><?= e('Bus ' . chr(65 + $fleetN + $i)) ?></strong></td>
            <td><input name="fleet[Bus <?= chr(65 + $fleetN + $i) ?>][plateNo]" value="" placeholder="B 5678 UMH"></td>
            <td><input name="fleet[Bus <?= chr(65 + $fleetN + $i) ?>][driverName]" value="" placeholder="Nama pengemudi"></td>
            <td><input type="number" min="0" max="99" name="fleet[Bus <?= chr(65 + $fleetN + $i) ?>][capacity]" value="28"></td>
            <td><span class="hint">baru</span></td>
          </tr>
        <?php endfor; ?>
        <?php if (!$fleet && !$slotBaru): ?>
          <tr><td colspan="5" class="hint">Belum ada armada — isi baris di atas lalu simpan.</td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2>Seat Map</h2>
    <?php if ($fleet): ?>
      <div style="display:flex;gap:18px;flex-wrap:wrap">
        <?php foreach ($fleet as $busNo => $f):
            $cap = (int)$f['capacity'];
            if ($cap <= 0) { continue; }
            $peta = [];
            foreach ($matrix as $r) {
                if (($r['busNo'] ?? '') === $busNo && (int)$r['seatNo'] > 0) {
                    $peta[(int)$r['seatNo']] = $r;
                }
            } ?>
          <div style="border:1px solid var(--line);border-radius:12px;padding:14px;min-width:230px">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
              <strong class="mono">Bus <?= e($busNo) ?></strong>
              <span class="chip <?= count($peta) > $cap ? 'err' : 'info' ?>"><?= count($peta) ?>/<?= $cap ?></span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px">
              <?php for ($s = 1; $s <= $cap; $s++): $occ = $peta[$s] ?? null; ?>
                <div style="border-radius:8px;padding:6px 4px;text-align:center;font-size:10.5px;line-height:1.25;<?= $occ ? 'background:rgba(201,162,39,.22);border:1.5px solid var(--gold);font-weight:700' : 'background:#eef1f5;border:1px solid var(--line);color:#556' ?>" title="<?= $occ ? e($occ['fullName']) . ' · kursi ' . $s : 'Kosong · kursi ' . $s ?>">
                  <?= $s ?><br><?= $occ ? e(mb_strimwidth((string)$occ['fullName'], 0, 12, '…')) : 'kosong' ?>
                </div>
              <?php endfor; ?>
            </div>
            <p class="hint" style="margin-top:8px"><?= e($f['plateNo'] ?: 'plat —') ?> · <?= e($f['driverName'] ?: 'pengemudi —') ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="hint">Daftarkan armada terlebih dulu, simpan, lalu seat map muncul di sini.</p>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h2>Penugasan Kursi <span class="step-tag"><?= count($matrix) ?> jamaah</span></h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>Jamaah</th><th>Kloter/Booking</th><th style="min-width:150px">Bus</th><th style="width:110px">Kursi</th></tr>
        <?php foreach ($matrix as $r): ?>
          <tr>
            <td><strong><?= e($r['fullName']) ?></strong></td>
            <td class="mono"><?= e($r['bookingCode']) ?></td>
            <td>
              <select name="seat[<?= (int)$r['bpId'] ?>][busNo]">
                <option value="">— tanpa bus —</option>
                <?php foreach (array_keys($fleet) as $bn): ?>
                  <option value="<?= e($bn) ?>" <?= ($r['busNo'] ?? '') === $bn ? 'selected' : '' ?>><?= e($bn) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td><input type="number" min="0" max="99" name="seat[<?= (int)$r['bpId'] ?>][seatNo]" value="<?= (int)($r['seatNo'] ?? 0) ?>"></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($matrix)): ?>
          <tr><td colspan="4" class="hint">Belum ada jamaah terdaftar pada kloter ini.</td></tr>
        <?php endif; ?>
      </table>
    </div>
    <div style="margin-top:16px">
      <button class="btn" type="submit">SIMPAN ARMADA + KURSI</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/operasional/bus/' . (int)$dep['id'])) ?>">Reset</a>
    </div>
  </div>
</form>

<?php if ($conflicts): ?>
<div class="panel" style="border-left:4px solid var(--warn)">
  <h2>Deteksi Bentrok Kursi <span class="chip err"><?= count($conflicts) ?></span></h2>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Jenis</th><th>Bus</th><th>Detail</th></tr>
      <?php foreach ($conflicts as $c): ?>
        <tr>
          <td><span class="chip <?= $c['kind'] === 'duplikat' ? 'err' : 'warn' ?>"><?= e($c['kind'] === 'duplikat' ? 'KURSI GANDA' : 'DI LUAR KAPASITAS') ?></span></td>
          <td class="mono"><?= e($c['ref']) ?></td>
          <td><?= e($c['detail']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php endif; ?>
