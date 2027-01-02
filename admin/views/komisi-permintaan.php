<?php /** MHUTU Admin — Permintaan perubahan struktur komisi (approval 2 level, Batch 4) */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Permintaan Perubahan Struktur Komisi</h2>
  <p class="hint" style="margin-top:8px">
    Setiap perubahan komisi jaringan (bps / level downline 3 level) harus lewat <strong>usulan tertulis → approval level 1 → approval level 2</strong>.
    Baru setelah level 2 lulus, perubahan <strong>diterapkan otomatis</strong> ke struktur aktif — semuanya tercatat tamper-evident.
    Inilah tata kelola MOU <strong>muhdin.id</strong>: tidak ada perubahan diam-diam.
  </p>
  <?php if (!empty($saved)): ?><div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">Keputusan tersimpan — tercatat di audit trail.</div><?php endif; ?>
  <?php if (!empty($err)): ?><div style="margin-top:10px;background:#fdecea;color:#b3261e;font-weight:800;padding:10px 16px;border-radius:10px"><?= e((string)$err) ?></div><?php endif; ?>
  <p class="hint" style="margin-top:10px">
    Filter:
    <a href="<?= e(admin_url('/komisi/permintaan')) ?>">semua</a> ·
    <a href="<?= e(admin_url('/komisi/permintaan?status=menunggu_l1')) ?>">menunggu L1</a> ·
    <a href="<?= e(admin_url('/komisi/permintaan?status=menunggu_l2')) ?>">menunggu L2</a> ·
    <a href="<?= e(admin_url('/komisi/permintaan?status=disetujui')) ?>">disetujui</a> ·
    <a href="<?= e(admin_url('/komisi/permintaan?status=ditolak')) ?>">ditolak</a>
  </p>
</div>

<div class="panel">
  <h2>Daftar Permintaan <span class="step-tag"><?= (int)$d['total'] ?> total</span></h2>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>ID</th><th>Agen (Downline)</th><th>Upline</th><th>Perubahan</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td class="mono">#<?= (int)$r['id'] ?></td>
          <td><strong><?= e($r['downlineName'] ?? '—') ?></strong> <span class="hint mono"><?= e($r['downlineCode'] ?? '') ?></span></td>
          <td><?= e($r['uplineName'] ?? '—') ?></td>
          <td>
            <?php if ($r['action'] === 'change_bps'): ?>
              <span class="mono"><?= (int)$r['currentBps'] ?> → <strong><?= (int)$r['proposedBps'] ?></strong> bps</span>
            <?php else: ?>
              <span class="mono">L<?= (int)$r['currentLevel'] ?> → <strong>L<?= (int)$r['proposedLevel'] ?></strong></span>
            <?php endif; ?>
            <span class="hint" style="display:block">diusulkan oleh <?= e($r['requestedBy'] ?: '—') ?> · <?= e(tanggal_id($r['createdAt'], true)) ?></span>
          </td>
          <td style="max-width:230px"><?= e(excerpt_of((string)$r['reason'], 120)) ?></td>
          <td>
            <?php if ($r['status'] === 'menunggu_l1'): ?><span class="chip warn">MENUNGGU L1</span>
            <?php elseif ($r['status'] === 'menunggu_l2'): ?><span class="chip info">MENUNGGU L2</span>
              <span class="hint" style="display:block">L1: <?= e($r['approvedByL1'] ?: '—') ?> · <?= e(tanggal_id($r['approvedAtL1'], true)) ?></span>
            <?php elseif ($r['status'] === 'disetujui'): ?><span class="chip ok">DISETUJUI</span>
            <?php else: ?><span class="chip err">DITOLAK</span><?php endif; ?>
          </td>
          <td>
            <?php if ($r['status'] === 'menunggu_l1'): ?>
              <form method="post" action="<?= e(admin_url('/komisi/permintaan/l1')) ?>" onsubmit="return confirm('Setujui level 1?')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-ok btn-sm" type="submit">Setujui L1</button>
              </form>
              <form method="post" action="<?= e(admin_url('/komisi/permintaan/reject')) ?>" style="margin-top:6px">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Tolak</button>
              </form>
            <?php elseif ($r['status'] === 'menunggu_l2'): ?>
              <form method="post" action="<?= e(admin_url('/komisi/permintaan/l2')) ?>" onsubmit="return confirm('Setujui level 2? Perubahan akan DITERAPKAN otomatis.')">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-ok btn-sm" type="submit">Setujui L2</button>
              </form>
              <form method="post" action="<?= e(admin_url('/komisi/permintaan/reject')) ?>" style="margin-top:6px">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Tolak</button>
              </form>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($d['rows'])): ?><tr><td colspan="7" class="hint">Belum ada permintaan — usulkan perubahan dari halaman Struktur Downline agen.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
