<?php /** MHUTU Admin — Papan kesiapan kloter (readiness board, Batch 1) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <div>
      <h2 style="margin:0">Kesiapan Kloter — <span class="mono"><?= e($dep['code']) ?></span></h2>
      <p class="hint" style="margin:6px 0 0">
        <?= e($dep['pkgName'] ?? '') ?> · berangkat <?= e(tanggal_id($dep['departureDate'])) ?>
        · hotel Makkah: <?= e($dep['hotelMakkah'] ?: '—') ?> · hotel Madinah: <?= e($dep['hotelMadinah'] ?: '—') ?> · <?= e($dep['airline'] ?: '—') ?>
      </p>
    </div>
    <div style="display:flex;gap:6px">
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional')) ?>">← Papan Operasional</a>
      <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/operasional/checklist/' . (int)$dep['id'])) ?>">← Checklist Dokumen</a>
      <a class="btn btn-sm" href="<?= e(admin_url('/operasional/manifest/' . (int)$dep['id'])) ?>">Manifest →</a>
    </div>
  </div>
  <?php
  $hardFail = count(array_filter($checks, static fn($c) => (int)$c['isHardBlocker'] === 1 && $c['status'] !== 'ready'));
  $readyN = count(array_filter($checks, static fn($c) => $c['status'] === 'ready'));
  $pct = $checks ? (int)round($readyN / count($checks) * 100) : 0;
  ?>
  <?php if ($checks): ?>
    <div style="margin-top:14px;padding:14px 18px;border-radius:12px;<?= $hardFail === 0 && $readyN === count($checks) ? 'background:#e2f3e8;color:#1e7a46' : ($hardFail > 0 ? 'background:#fdecea;color:#b3261e' : 'background:#fff4e3;color:#8a5a00') ?>">
      <?php if ($hardFail === 0 && $readyN === count($checks)): ?>
        <strong>SIAP BERANGKAT</strong> — semua <?= count($checks) ?> item kesiapan sudah ready, tidak ada blokir kritis.
      <?php elseif ($hardFail > 0): ?>
        <strong>BELUM SIAP</strong> — <?= $hardFail ?> blokir kritis (hard blocker) belum ready. Manifest tetap bisa dibuat, tetapi konflik akan dicatat otomatis.
      <?php else: ?>
        <strong>PROSES</strong> — <?= $readyN ?>/<?= count($checks) ?> item ready (<?= $pct ?>%). Tidak ada blokir kritis tersisa.
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($_GET['saved'])): ?><div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">Status kesiapan tersimpan — tercatat di audit trail.</div><?php endif; ?>
  <?php if (!empty($_GET['added'])): ?><div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">Item kesiapan baru ditambahkan.</div><?php endif; ?>
  <?php if (!empty($_GET['deleted'])): ?><div style="margin-top:10px;background:#fff4e3;color:#8a5a00;font-weight:800;padding:10px 16px;border-radius:10px">Item kesiapan dihapus.</div><?php endif; ?>
  <?php if (!empty($_GET['err'])): ?><div style="margin-top:10px;background:#fdecea;color:#b3261e;font-weight:800;padding:10px 16px;border-radius:10px"><?= e((string)$_GET['err']) ?></div><?php endif; ?>
</div>

<form method="post" action="<?= e(admin_url('/operasional/readiness/save')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">
  <div class="panel">
    <h2>Papan Kesiapan <span class="step-tag"><?= $readyN ?>/<?= count($checks) ?> READY</span></h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr>
          <th style="min-width:90px">Kode</th>
          <th style="min-width:220px">Item Kesiapan</th>
          <th>Status</th>
          <th>Blokir Kritis</th>
          <th style="min-width:170px">Ubah Status</th>
          <th style="min-width:190px">Catatan</th>
          <th></th>
        </tr>
        <?php foreach ($checks as $c): ?>
          <tr>
            <td class="mono"><?= e($c['checkCode']) ?></td>
            <td>
              <?= e($c['label']) ?>
              <span class="hint" style="display:block">Pemilik: <?= e($c['ownerRole'] ?: '—') ?> · diperbarui <?= e(tanggal_id($c['updatedAt'], true)) ?></span>
            </td>
            <td>
              <?php if ($c['status'] === 'ready'): ?><span class="chip ok">READY</span>
              <?php elseif ($c['status'] === 'at_risk'): ?><span class="chip warn">AT RISK</span>
              <?php else: ?><span class="chip err">BLOCKED</span><?php endif; ?>
            </td>
            <td><?= (int)$c['isHardBlocker'] === 1 ? '<span class="chip err">HARD</span>' : '<span class="chip gray">normal</span>' ?></td>
            <td>
              <select name="chk[<?= (int)$c['id'] ?>]" style="width:100%">
                <option value="blocked" <?= $c['status'] === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                <option value="at_risk" <?= $c['status'] === 'at_risk' ? 'selected' : '' ?>>At Risk</option>
                <option value="ready" <?= $c['status'] === 'ready' ? 'selected' : '' ?>>Ready</option>
              </select>
            </td>
            <td><input name="note[<?= (int)$c['id'] ?>]" value="<?= e($c['notes'] ?? '') ?>" placeholder="catatan opsional" style="width:100%"></td>
            <td>
              <button class="btn btn-sm btn-danger" type="submit" form="del-<?= (int)$c['id'] ?>" title="Hapus item">Hapus</button>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($checks)): ?><tr><td colspan="7" class="hint">Belum ada item — checklist bawaan akan dibuat otomatis saat halaman dibuka.</td></tr><?php endif; ?>
      </table>
    </div>
    <div style="margin-top:16px">
      <button class="btn" type="submit">SIMPAN SEKALIAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/operasional/readiness/' . (int)$dep['id'])) ?>">Reset</a>
    </div>
  </div>
</form>

<?php foreach ($checks as $c): ?>
  <form id="del-<?= (int)$c['id'] ?>" method="post" action="<?= e(admin_url('/operasional/readiness/del')) ?>" style="display:none">
    <?= csrf_field() ?>
    <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">
    <input type="hidden" name="checkId" value="<?= (int)$c['id'] ?>">
  </form>
<?php endforeach; ?>

<div class="panel">
  <h2>Tambah Item Kesiapan</h2>
  <form method="post" action="<?= e(admin_url('/operasional/readiness/add')) ?>" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="depId" value="<?= (int)$dep['id'] ?>">
    <div class="form-row">
      <label>Kode (unik)<input name="checkCode" required maxlength="20" placeholder="SPT-JEMAHAH" style="text-transform:uppercase"></label>
      <label style="flex:2">Uraian item<input name="label" required placeholder="Serah terima jemaah ke tour leader"></label>
      <label>Pemilik
        <select name="ownerRole">
          <option value="OPERASIONAL">Operasional</option>
          <option value="FINANSIAL">Finansial</option>
          <option value="COMPLIANCE">Compliance</option>
          <option value="TOUR_LEADER">Tour Leader</option>
        </select>
      </label>
    </div>
    <div class="form-row">
      <label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="isHardBlocker" value="1"> Jadikan blokir kritis (hard blocker — memasukkan konflik ke manifest)</label>
    </div>
    <button class="btn" type="submit">TAMBAH ITEM</button>
  </form>
</div>
