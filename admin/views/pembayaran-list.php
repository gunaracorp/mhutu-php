<?php /** MHUTU Admin — Daftar pembayaran */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
    <h2 style="margin:0">Pembayaran Diterima</h2>
    <a class="btn btn-sm" href="<?= e(admin_url('/pembayaran/new')) ?>">+ Catat Pembayaran</a>
  </div>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table="urut">
      <tr><th>Nomor</th><th>Booking</th><th>Jumlah</th><th>Kanal</th><th>Ref</th><th>Verifikasi</th><th>Diterima</th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td class="mono"><strong><?= e($r['number']) ?></strong></td>
          <td class="mono"><?= e($r['bookingCode'] ?? '—') ?></td>
          <td class="num"><strong><?= e(money((int)$r['amount'])) ?></strong></td>
          <td><span class="chip info"><?= e(str_replace('_', ' ', (string)$r['channel'])) ?></span></td>
          <td class="mono"><?= e($r['providerRef'] ?: '—') ?></td>
          <td><span class="chip <?= $r['verificationStatus'] === 'reconciled' ? 'ok' : ($r['verificationStatus'] === 'exception' ? 'err' : 'warn') ?>"><?= e(str_replace('_', ' ', (string)$r['verificationStatus'])) ?></span></td>
          <td><?= e(tanggal_id($r['receivedAt'], true)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="7" class="hint">Tidak ada pembayaran.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
