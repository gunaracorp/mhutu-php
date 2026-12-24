<?php /** MHUTU Admin — Checklist dokumen jamaah per kloter (Batch 1) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Checklist Dokumen — <span class="mono"><?= e($dep['code']) ?></span></h2>
      <p class="hint" style="margin:6px 0 0">
        <?= e($dep['pkgName'] ?? '') ?> · berangkat <?= e(tanggal_id($dep['departureDate'])) ?> ·
        <?= count($pilgrims) ?> jamaah terdaftar
      </p>
    </div>
    <div style="display:flex;gap:6px">
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional')) ?>">← Papan Operasional</a>
      <a class="btn btn-sm" href="<?= e(admin_url('/operasional/readiness/' . (int)$dep['id'])) ?>">Kesiapan Kloter →</a>
    </div>
  </div>
  <?php if (!empty($_GET['saved'])): ?>
    <div style="margin-top:12px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">
      <?= (int)$_GET['saved'] ?> status dokumen berhasil disimpan dan tercatat di audit trail.
    </div>
  <?php endif; ?>
</div>

<?php if (empty($pilgrims)): ?>
  <div class="panel">
    <p class="hint">Belum ada jamaah di kloter ini. Tambahkan lewat menu Booking dengan memilih kloter ini.</p>
  </div>
<?php else: ?>
  <?php
  $req = doc_types_required();
  // statistik per jenis dokumen
  $stat = [];
  foreach ($req as $t) {
      $stat[$t] = ['terverifikasi' => 0, 'diajukan' => 0, 'belum_ada' => 0];
  }
  $matrix = [];
  foreach ($pilgrims as $p) {
      foreach ($docs[(int)$p['id']] ?? [] as $d) {
          $matrix[(int)$p['id']][$d['docType']] = $d;
          if (isset($stat[$d['docType']])) {
              $stat[$d['docType']][$d['status']] = ($stat[$d['docType']][$d['status']] ?? 0) + 1;
          }
      }
  }
  $statusChip = [
      'terverifikasi' => '<span class="chip ok">Terverifikasi</span>',
      'diajukan'      => '<span class="chip warn">Diajukan</span>',
      'belum_ada'     => '<span class="chip gray">Belum ada</span>',
  ];
  ?>
  <div class="panel">
    <h2>Ringkasan per Jenis Dokumen</h2>
    <div class="cards" style="margin-bottom:0">
      <?php foreach ($req as $t): ?>
        <div class="kpi <?= $stat[$t]['terverifikasi'] === count($pilgrims) ? 'green' : 'red' ?>">
          <div class="kpi-l"><?= e(doc_type_label($t)) ?></div>
          <div class="kpi-n"><?= $stat[$t]['terverifikasi'] ?>/<?= count($pilgrims) ?></div>
          <div class="kpi-s"><?= $stat[$t]['diajukan'] ?> diajukan · <?= $stat[$t]['belum_ada'] ?> belum ada</div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="panel">
    <h2>Matriks Verifikasi</h2>
    <p class="hint" style="margin-top:-6px;margin-bottom:14px">Ubah status langsung di sel, lalu klik SIMPAN SEKALIAN — setiap perubahan tercatat di audit trail. Status <em>Terverifikasi</em> otomatis mencatat waktu verifikasi.</p>
    <form method="post" action="<?= e(admin_url('/operasional/checklist/save')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">
      <div class="tbl-wrap">
        <table class="tbl">
          <tr>
            <th style="min-width:180px">Jamaah</th>
            <th>Booking</th>
            <th>Paspor</th>
            <?php foreach ($req as $t): ?><th style="min-width:130px"><?= e(doc_type_label($t)) ?></th><?php endforeach; ?>
          </tr>
          <?php foreach ($pilgrims as $p): ?>
            <tr>
              <td>
                <strong><?= e($p['fullName']) ?></strong>
                <span class="hint" style="display:block"><?= $p['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?><?= $p['passportExpiry'] ? ' · paspor s.d. ' . e(tanggal_id($p['passportExpiry'])) : '' ?></span>
              </td>
              <td class="mono"><?= e($p['bookingCode']) ?><span class="chip <?= $p['bookingStatus'] === 'confirmed' || $p['bookingStatus'] === 'completed' ? 'ok' : 'warn' ?>" style="margin-inline-start:6px"><?= e($p['bookingStatus']) ?></span></td>
              <td class="mono"><?= e($p['passportMasked'] ?: '—') ?></td>
              <?php foreach ($req as $t): $d = $matrix[(int)$p['id']][$t] ?? null; $cur = $d['status'] ?? 'belum_ada'; ?>
                <td>
                  <select name="doc[<?= (int)$p['id'] ?>][<?= e($t) ?>]" style="width:100%">
                    <option value="belum_ada" <?= $cur === 'belum_ada' ? 'selected' : '' ?>>Belum ada</option>
                    <option value="diajukan" <?= $cur === 'diajukan' ? 'selected' : '' ?>>Diajukan</option>
                    <option value="terverifikasi" <?= $cur === 'terverifikasi' ? 'selected' : '' ?>>Terverifikasi</option>
                  </select>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
      <div style="display:flex;gap:10px;margin-top:16px">
        <button class="btn" type="submit">SIMPAN SEKALIAN</button>
        <a class="btn btn-ghost" href="<?= e(admin_url('/operasional/checklist/' . (int)$dep['id'])) ?>">Reset</a>
      </div>
    </form>
  </div>
<?php endif; ?>
