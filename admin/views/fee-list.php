<?php /** MHUTU Admin — Daftar fee channel pembayaran (Batch 2) */ ?>
<div class="panel" style="border-left:4px solid var(--gold)">
  <h2 style="margin:0">Fee Channel Pembayaran <span class="step-tag">BATCH 2</span></h2>
  <p class="hint" style="margin:6px 0 0">
    Aturan biaya per channel: <strong>fee = nominal × bps/10.000 + fee tetap</strong> (bps = basis poin; 100 bps = 1%).
    Dipakai untuk rekonsiliasi: diterima bersih = nominal − fee channel.
  </p>
</div>

<?php if (!empty($saved)): ?><div class="alert ok">Aturan fee tersimpan.</div><?php endif; ?>

<div class="panel">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
    <h2 style="margin:0">Aturan Aktif</h2>
    <a class="btn btn-sm" href="<?= e(admin_url('/fee/new')) ?>">+ Aturan Fee Baru</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>Channel</th><th class="num">Fee Variabel</th><th class="num">Fee Tetap</th><th class="num">Settlement</th><th class="num">Contoh Rp10 jt</th><th>Status</th><th style="min-width:170px">Aksi</th></tr>
      <?php foreach ($rows as $r): $c = $contoh[(int)$r['id']] ?? null; ?>
        <tr>
          <td class="mono"><strong><?= e($r['channel']) ?></strong></td>
          <td class="num"><?= (int)$r['feeBps'] / 100 ?>%</td>
          <td class="num"><?= (int)$r['fixedFeeAmount'] > 0 ? e(money((int)$r['fixedFeeAmount'])) : '—' ?></td>
          <td class="num"><?= (int)$r['settlementDays'] ?> hari</td>
          <td class="num">
            <?php if ($c): ?>
              fee <?= e(money($c['fee'])) ?> <span class="hint">→ bersih <?= e(money($c['net'])) ?></span>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><span class="chip <?= (int)$r['active'] ? 'ok' : 'gray' ?>"><?= (int)$r['active'] ? 'aktif' : 'nonaktif' ?></span></td>
          <td style="display:flex;gap:6px;flex-wrap:wrap">
            <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/fee/edit/' . (int)$r['id'])) ?>">Ubah</a>
            <a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/fee/kalkulator?feeId=' . (int)$r['id'] . '&amount=10000000')) ?>">Kalkulator</a>
            <form method="post" action="<?= e(admin_url('/fee/toggle')) ?>" style="margin:0">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-ghost" type="submit"><?= (int)$r['active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if ($rows === []): ?><tr><td colspan="7" class="hint">Belum ada aturan fee.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:12px">Kolom "Contoh Rp10 jt" menghitung fee channel untuk transfer Rp10.000.000 — cara cepat membaca dampak aturan. Semua perubahan aturan fee tercatat di audit trail.</p>
</div>
