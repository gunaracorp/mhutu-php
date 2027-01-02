<?php /** MHUTU Admin — Vault Dokumen jamaah (Batch 5) */ $msg = $msg ?? null; ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Vault Dokumen <span class="step-tag">BATCH 5</span></h2>
  <p class="hint" style="margin:6px 0 0">
    Setiap dokumen jamaah dihitung <strong>hash SHA-256 saat masuk</strong> dan diverifikasi ulang <em>setiap kali diunduh</em> —
    berkas yang diubah diam-diam akan langsung terdeteksi (INTEGRITAS GAGAL). Tipe berbahaya (php, exe, sh, js, html…) ditolak
    sebelum menyentuh penyimpanan. Unduhan selalu mode <em>attachment</em> + <code>nosniff</code>.
  </p>
</div>

<?php if ($msg !== null): ?>
  <div class="alert <?= $msg === 'ok' ? 'ok' : 'err' ?>">
    <?= $msg === 'ok' ? 'Dokumen masuk vault — hash SHA-256 tercatat di jejak audit.' : e((string)$msg) ?>
  </div>
<?php endif; ?>

<div class="cards">
  <div class="kpi blue"><div class="kpi-l">Total Dokumen</div><div class="kpi-n"><?= (int)$stats['total'] ?></div><div class="kpi-s"><?= number_format((float)$stats['totalBytes'] / 1048576, 2, ',', '.') ?> MB · <?= (int)$stats['hashUnik'] ?> hash unik</div></div>
  <div class="kpi green"><div class="kpi-l">Terverifikasi</div><div class="kpi-n"><?= (int)$stats['terverifikasi'] ?></div><div class="kpi-s">sudah dicek staf</div></div>
  <div class="kpi gold"><div class="kpi-l">Menunggu Verifikasi</div><div class="kpi-n"><?= (int)$stats['menunggu'] ?></div><div class="kpi-s">perlu tindakan</div></div>
  <div class="kpi red"><div class="kpi-l">Ditolak</div><div class="kpi-n"><?= (int)$stats['ditolak'] ?></div><div class="kpi-s">tidak memenuhi syarat</div></div>
</div>

<div class="panel">
  <h2>1 · Unggah Dokumen</h2>
  <form class="form" method="post" action="<?= e(admin_url('/vault/upload')) ?>" enctype="multipart/form-data" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <?= csrf_field() ?>
    <label style="min-width:210px">Berkas (maks 10 MB)
      <input type="file" name="file" required>
    </label>
    <label style="min-width:150px">Jenis dokumen
      <select name="docType">
        <?php foreach ($docTypes as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= $k === 'paspor' ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label style="min-width:200px">Jamaah (opsional)
      <select name="pilgrimId" data-mhutu-select>
        <option value="0">— tanpa jamaah —</option>
        <?php foreach ($pilgrims as $p): ?>
          <option value="<?= (int)$p['id'] ?>"><?= e($p['fullName']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label style="flex:1;min-width:200px">Judul / keterangan<input name="title" placeholder="mis. Paspor Ahmad Fulan — halaman 1"></label>
    <button class="btn" type="submit"><?= icon_svg('upload') ?> UNGGAH</button>
  </form>
</div>

<div class="panel">
  <h2>2 · Daftar Dokumen</h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
    <form method="get" action="<?= e(admin_url('/vault')) ?>" style="display:flex;gap:8px;flex-wrap:wrap">
      <select name="docType" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
        <option value="">semua jenis</option>
        <?php foreach ($docTypes as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= ($f['docType'] ?? '') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
        <option value="">semua status</option>
        <?php foreach (['menunggu_verifikasi', 'terverifikasi', 'ditolak'] as $stt): ?>
          <option value="<?= e($stt) ?>" <?= ($f['status'] ?? '') === $stt ? 'selected' : '' ?>><?= e($stt) ?></option>
        <?php endforeach; ?>
      </select>
      <input name="q" value="<?= e($f['q'] ?? '') ?>" placeholder="cari nama berkas…" style="padding:8px 11px;border:1.5px solid #d8ccae;border-radius:10px">
      <button class="btn btn-sm" type="submit">Filter</button>
    </form>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Berkas</th><th>Jenis</th><th>Jamaah</th><th class="num">Ukuran</th><th style="min-width:220px">SHA-256</th><th>Status</th><th style="min-width:210px">Aksi</th></tr>
      <?php foreach ($data['rows'] as $r): ?>
        <tr>
          <td>
            <strong><?= e($r['title']) ?></strong>
            <div class="hint mono"><?= e($r['fileName']) ?> · <?= e($r['mimeType']) ?></div>
          </td>
          <td><?= e($docTypes[$r['docType']] ?? $r['docType']) ?></td>
          <td><?= $r['pilgrimName'] ? e($r['pilgrimName']) : '<span class="hint">—</span>' ?></td>
          <td class="num"><?= number_format((float)$r['sizeBytes'] / 1024, 1, ',', '.') ?> KB</td>
          <td class="hint mono" style="word-break:break-all"><?= e(substr((string)$r['sha256'], 0, 24)) ?>…</td>
          <td>
            <span class="chip <?= $r['status'] === 'terverifikasi' ? 'ok' : ($r['status'] === 'ditolak' ? 'err' : 'warn') ?>"><?= e($r['status']) ?></span>
            <?php if (!empty($r['scanNote'])): ?><div class="hint"><?= e(mb_substr((string)$r['scanNote'], 0, 70)) ?></div><?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/vault/download/' . (int)$r['id'])) ?>"><?= icon_svg('download') ?> Unduh</a>
              <?php if ($r['status'] !== 'terverifikasi'): ?>
                <form method="post" action="<?= e(admin_url('/vault/verify')) ?>" style="margin:0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="status" value="terverifikasi">
                  <button class="btn btn-sm btn-ok" type="submit">Sahkan</button>
                </form>
              <?php endif; ?>
              <form method="post" action="<?= e(admin_url('/vault/delete')) ?>" style="margin:0" onsubmit="return confirm('Hapus dokumen ini? Jejak audit tetap ada.')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($data['rows'] === []): ?><tr><td colspan="7" class="hint">Vault masih kosong — unggah dokumen pertama di atas.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">
    Aturan MHUTU: hash = identitas berkas. Dua berkas dengan hash sama = berkas identik (dupe file tak menggandakan penyimpanan fisik).
    Penghapusan hanya menghapus baris + berkas fisik bila tak dipakai baris lain — <strong>jejak audit tidak pernah ikut terhapus</strong>.
  </p>
</div>
