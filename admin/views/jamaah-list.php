<?php /** MHUTU Admin — Daftar jamaah */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:16px">
    <form method="get" action="<?= e(admin_url('/jamaah')) ?>" style="display:flex;gap:8px;flex:1;max-width:440px">
      <input name="q" placeholder="Cari nama / telepon / paspor…" value="<?= e($f['q'] ?? '') ?>" style="flex:1;padding:9px 13px;border:1.5px solid #d8ccae;border-radius:10px">
      <button class="btn btn-sm" type="submit">Cari</button>
    </form>
    <a class="btn btn-sm" href="<?= e(admin_url('/jamaah/new')) ?>">+ Jamaah Baru</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Nama</th><th>J/K</th><th>Lahir</th><th>Telepon</th><th>Paspor</th><th>Exp.</th><th>Status</th><th></th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td><strong><?= e($r['fullName']) ?></strong></td>
          <td><?= e($r['gender'] ?: '—') ?></td>
          <td><?= e(tanggal_id($r['birthDate'])) ?></td>
          <td><?= e($r['phone'] ?: '—') ?></td>
          <td class="mono"><?= e($r['passportMasked'] ?: '—') ?></td>
          <td><?= e(tanggal_id($r['passportExpiry'])) ?></td>
          <td><span class="chip <?= $r['recordStatus'] === 'aktif' ? 'ok' : 'gray' ?>"><?= e($r['recordStatus']) ?></span></td>
          <td>
            <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/jamaah/' . $r['id'])) ?>">Detail</a>
            <a class="btn btn-sm" href="<?= e(admin_url('/jamaah/edit/' . $r['id'])) ?>">Ubah</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="8" class="hint">Tidak ada jamaah.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">Total: <strong><?= (int)$d['total'] ?></strong> jamaah · halaman <?= pg() ?></p>
</div>
