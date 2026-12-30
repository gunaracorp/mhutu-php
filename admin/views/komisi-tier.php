<?php /** MHUTU Admin — Komisi Tier kumulatif tahunan (Batch 4) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Komisi Tier — Kumulatif Tahun Berjalan</h2>
  <p class="hint" style="margin-top:8px">
    Agen dengan mode <span class="chip gold">tiered</span> mendapat rate sesuai tier yang dicapai dari
    <strong>akumulasi basis penjualan (pembayaran terakrual) tahun ini</strong> — bukan per transaksi.
    Tier khusus agen (jika ada) menang atas tier global. Contoh: Silver 0 → Gold 1 M → Platinum 2,5 M.
    Ini mesin komisi jaringan MOU <strong>muhdin.id</strong> dari hulu ke hilir.
  </p>
  <?php if (!empty($_GET['saved'])): ?><div style="margin-top:10px;background:#e2f3e8;color:#1e7a46;font-weight:800;padding:10px 16px;border-radius:10px">Tier tersimpan — tercatat di audit trail.</div><?php endif; ?>
  <?php if (!empty($_GET['err'])): ?><div style="margin-top:10px;background:#fdecea;color:#b3261e;font-weight:800;padding:10px 16px;border-radius:10px"><?= e((string)$_GET['err']) ?></div><?php endif; ?>
</div>

<div class="panel">
  <h2>Daftar Tier <span class="step-tag"><?= count($rows) ?> tier aktif</span></h2>
  <div class="tbl-wrap">
    <table class="tbl">
      <tr><th>Nama Tier</th><th>Min. Basis (Rp)</th><th>Rate</th><th>Status</th><th></th></tr>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td>
            <form method="post" action="<?= e(admin_url('/komisi/tier/save')) ?>" class="form" style="flex-direction:row;gap:8px;align-items:end">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input name="name" value="<?= e($r['name']) ?>" required style="width:140px">
          </td>
          <td><input name="minBasisAmount" inputmode="numeric" value="<?= e(money_plain((int)$r['minBasisAmount'])) ?>" style="width:150px"></td>
          <td><input type="number" name="rateBps" min="1" max="5000" value="<?= (int)$r['rateBps'] ?>" style="width:90px"> <span class="hint">bps = <?= (int)$r['rateBps'] / 100 ?>%</span></td>
          <td>
            <label style="display:flex;align-items:center;gap:6px;font-weight:400">
              <input type="checkbox" name="active" value="1" <?= (int)$r['active'] === 1 ? 'checked' : '' ?>> aktif
            </label>
          </td>
          <td><button class="btn btn-sm" type="submit">Simpan</button></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($rows)): ?><tr><td colspan="5" class="hint">Belum ada tier — buat tier pertama di bawah.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<div class="panel">
  <h2>Tier Baru</h2>
  <form method="post" action="<?= e(admin_url('/komisi/tier/save')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="form-row">
      <label>Nama tier<input name="name" required maxlength="40" placeholder="Diamond"></label>
      <label>Min. basis kumulatif (Rp)<input name="minBasisAmount" inputmode="numeric" value="0" placeholder="2500000000"></label>
      <label>Rate (bps — 300 = 3%)<input type="number" name="rateBps" min="1" max="5000" value="300" required></label>
      <label style="justify-content:end">
        <span>&nbsp;</span>
        <button class="btn" type="submit">TAMBAH TIER</button>
      </label>
    </div>
    <p class="hint">Semua perubahan tier tercatat (TIER_CREATE / TIER_UPDATE) di rantai hash audit.</p>
  </form>
</div>
