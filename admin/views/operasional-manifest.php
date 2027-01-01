<?php /** MHUTU Admin — Manifest kloter berversi + checksum (Batch 1) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Manifest Kloter — <span class="mono"><?= e($dep['code']) ?></span></h2>
      <p class="hint" style="margin:6px 0 0">
        <?= e($dep['pkgName'] ?? '') ?> · berangkat <?= tanggal_id_hijri($dep['departureDate']) ?> · kembali <?= tanggal_id_hijri($dep['returnDate']) ?>
      </p>
    </div>
    <div style="display:flex;gap:6px">
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional')) ?>">← Papan Operasional</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/readiness/' . (int)$dep['id'])) ?>">← Kesiapan Kloter</a>
      <a class="btn btn-sm btn-ok" href="<?= e(admin_url('/operasional/export/' . (int)$dep['id'])) ?>">Ekspor CSV</a>
    </div>
  </div>
  <?php if (!empty($_GET['ok'])): ?>
    <div style="margin-top:12px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">
      Manifest v<?= (int)$_GET['ok'] ?> berhasil dibuat — snapshot, konflik, dan checksum SHA-256 tersimpan permanen.
    </div>
  <?php endif; ?>
  <?php if (!empty($_GET['err'])): ?>
    <div style="margin-top:12px;background:#fdecea;color:#b3261e;font-weight:800;padding:10px 16px;border-radius:10px"><?= e((string)$_GET['err']) ?></div>
  <?php endif; ?>
</div>

<div class="panel">
  <h2>Generator Manifest</h2>
  <p class="hint" style="margin-top:-6px;margin-bottom:14px">
    Manifest = snapshot resmi keadaan kloter saat dibuat: daftar jamaah + status dokumen + status booking +
    checklist kesiapan. Sistem otomatis mendeteksi <strong>konflik</strong> (dokumen belum terverifikasi, booking
    belum confirmed, paspor kedaluwarsa sebelum keberangkatan, hard blocker belum ready) dan mengunci semuanya
    dengan <strong>checksum SHA-256</strong> — jika data berubah, checksum berubah, sehingga manipulasi terbaca.
    Setiap pembuatan menghasilkan versi baru; versi lama tidak pernah ditimpa.
  </p>
  <form method="post" action="<?= e(admin_url('/operasional/manifest/generate')) ?>" style="display:flex;gap:12px;align-items:center">
    <?= csrf_field() ?>
    <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">
    <button class="btn" type="submit">GENERATE MANIFEST BARU</button>
    <span class="hint">Versi baru akan bernomor v<?= (int)($versions[0]['version'] ?? 0) + 1 ?></span>
  </form>
</div>

<?php if ($versions): ?>
  <div class="panel">
    <h2>Riwayat Versi Manifest</h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>Versi</th><th>Dibuat</th><th>Jamaah</th><th>Konflik</th><th>Checksum (SHA-256)</th><th>Oleh</th><th></th></tr>
        <?php foreach ($versions as $v):
            $nc = substr_count((string)$v['conflictsJson'], '"kind"'); ?>
          <tr>
            <td><span class="chip <?= $nc > 0 ? 'warn' : 'ok' ?>">v<?= (int)$v['version'] ?></span></td>
            <td><?= e(tanggal_id($v['generatedAt'], true)) ?></td>
            <td class="num"><?= (int)$v['pilgrimCount'] ?></td>
            <td class="num"><strong><?= $nc ?></strong></td>
            <td class="mono" style="font-size:11.5px"><?= e(substr((string)$v['checksum'], 0, 18)) ?>…</td>
            <td><?= e($v['generatedBy']) ?> <span class="hint">(<?= e($v['generatedRole'] ?? '') ?>)</span></td>
            <td><a class="btn btn-sm <?= ((int)($current['id'] ?? 0) === (int)$v['id']) ? '' : 'btn-ghost' ?>" href="<?= e(admin_url('/operasional/manifest/' . (int)$dep['id'] . '?v=' . (int)$v['id'])) ?>">Lihat</a></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if ($current && is_array($payload)): ?>
  <?php $confByKind = [];
  foreach ($conflicts as $c) {
      $confByKind[$c['kind']][] = $c;
  } ?>
  <div class="panel">
    <h2>Manifest v<?= (int)$current['version'] ?> — Detail</h2>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
      <span class="chip info">Dibuat <?= e(tanggal_id($current['generatedAt'], true)) ?></span>
      <span class="chip gold"><?= (int)$current['pilgrimCount'] ?> jamaah</span>
      <span class="chip <?= count($conflicts) > 0 ? 'err' : 'ok' ?>"><?= count($conflicts) === 0 ? 'TANPA KONFLIK' : count($conflicts) . ' konflik' ?></span>
      <span class="chip <?= ($confByKind['hard_blocker'] ?? []) ? 'err' : 'gray' ?>">hard blocker: <?= count($confByKind['hard_blocker'] ?? []) ?></span>
    </div>
    <p class="hint" style="margin-top:0">Checksum penuh (untuk berita acara / arsip):</p>
    <div style="background:#0d1b2a;color:#e8c96a;font-family:monospace;font-size:12.5px;padding:12px 16px;border-radius:10px;word-break:break-all"><?= e((string)$current['checksum']) ?></div>

    <?php if (count($conflicts) > 0): ?>
      <h2 style="margin-top:20px">Daftar Konflik yang Terekam</h2>
      <div class="tbl-wrap">
        <table class="tbl">
          <tr><th style="min-width:130px">Jenis</th><th>Referensi</th><th>Detail</th></tr>
          <?php foreach ($conflicts as $c): ?>
            <tr>
              <td><span class="chip <?= $c['kind'] === 'hard_blocker' ? 'err' : 'warn' ?>"><?= e(str_replace('_', ' ', (string)$c['kind'])) ?></span></td>
              <td class="mono"><?= e((string)$c['ref']) ?></td>
              <td><?= e((string)$c['detail']) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    <?php endif; ?>

    <h2 style="margin-top:20px">Daftar Jamaah pada Manifest</h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>#</th><th>Nama</th><th>Booking</th><th>Paspor</th><th>Agen</th><th>Dokumen (6 jenis)</th></tr>
        <?php foreach (($payload['jamaah'] ?? []) as $i => $j): ?>
          <tr>
            <td class="num"><?= $i + 1 ?></td>
            <td><strong><?= e((string)$j['nama']) ?></strong><span class="hint" style="display:block"><?= $j['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></span></td>
            <td class="mono"><?= e((string)$j['booking']) ?> <span class="chip <?= in_array($j['statusBooking'], ['confirmed', 'completed'], true) ? 'ok' : 'warn' ?>"><?= e((string)$j['statusBooking']) ?></span></td>
            <td class="mono"><?= e((string)$j['paspor']) ?></td>
            <td><?= e((string)($j['agen'] ?? '—')) ?></td>
            <td style="display:flex;gap:4px;flex-wrap:wrap">
              <?php foreach (($j['dokumen'] ?? []) as $t => $st): ?>
                <span class="chip <?= $st === 'terverifikasi' ? 'ok' : ($st === 'diajukan' ? 'warn' : 'gray') ?>" title="<?= e(doc_type_label((string)$t)) ?>: <?= e($st) ?>"><?= e(doc_type_label((string)$t)) ?></span>
              <?php endforeach; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
<?php else: ?>
  <div class="panel"><p class="hint">Belum ada manifest untuk kloter ini — klik GENERATE MANIFEST BARU di atas.</p></div>
<?php endif; ?>
