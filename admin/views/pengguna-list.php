<?php /** MHUTU Admin — Daftar pengguna */ ?>
<div class="panel">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
    <h2 style="margin:0">Pengguna Sistem</h2>
    <a class="btn btn-sm" href="<?= e(admin_url('/pengguna/new')) ?>">+ Pengguna Baru</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>Nama</th><th>Email</th><th>Peran</th><th>MFA</th><th>Sandi terakhir diubah</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?= e($r['name']) ?></strong></td>
          <td class="mono"><?= e($r['email']) ?></td>
          <td><span class="chip gold"><?= e($r['role']) ?></span></td>
          <td><span class="chip <?= (int)$r['mfaEnabled'] ? 'ok' : 'gray' ?>"><?= (int)$r['mfaEnabled'] ? 'aktif' : 'nonaktif' ?></span></td>
          <td><?= e(tanggal_id($r['passwordUpdatedAt'], true)) ?></td>
          <td><a class="btn btn-sm" href="<?= e(admin_url('/pengguna/edit/' . $r['id'])) ?>">Ubah</a></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">Peran: DIREKTUR · FINANCE · SALES · OPERASIONAL · KEPATUHAN. Kata sandi disimpan bcrypt + riwayat perubahan tercatat (password_histories). MFA TOTP menyusul di roadmap Batch 12.</p>
</div>
