<?php /** MHUTU Admin — Detail booking */ ?>
<div class="grid-2">
  <div class="panel">
    <h2>Ringkasan <?= e($row['code']) ?></h2>
    <dl class="fact-list">
      <div><dt>Paket</dt><dd><?= e($row['pkgName'] ?? '—') ?></dd></div>
      <div><dt>Kloter</dt><dd><?= e($row['depCode'] ?? '—') ?> · <?= e(tanggal_id($row['departureDate'])) ?></dd></div>
      <div><dt>Agen</dt><dd><?= e($row['agentName'] ?? 'langsung') ?></dd></div>
      <div><dt>Bruto</dt><dd><?= e(money((int)$row['grossAmount'])) ?></dd></div>
      <div><dt>Diskon</dt><dd><?= e(money((int)$row['discountAmount'])) ?></dd></div>
      <div><dt>Net</dt><dd><strong><?= e(money((int)$row['netAmount'])) ?></strong></dd></div>
      <div><dt>Status</dt><dd><span class="chip info"><?= e(str_replace('_', ' ', (string)$row['status'])) ?></span></dd></div>
      <div><dt>Konfirmasi</dt><dd><?= e(tanggal_id($row['confirmedAt'], true)) ?></dd></div>
    </dl>
    <div style="display:flex;gap:10px;margin-top:16px">
      <a class="btn btn-sm" href="<?= e(admin_url('/booking/edit/' . $row['id'])) ?>">Ubah</a>
      <?php if ($row['status'] !== 'draft'): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/invoice/new')) ?>">Terbitkan Invoice</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/pembayaran/new')) ?>">Catat Pembayaran</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="panel">
    <h2>Jamaah (<?= count($jamaah) ?>)</h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>Nama</th><th>Telepon</th><th>Paspor</th><th>Harga</th></tr>
        <?php foreach ($jamaah as $jp): ?>
          <tr>
            <td><?= e($jp['fullName']) ?></td>
            <td><?= e($jp['phone'] ?: '—') ?></td>
            <td class="mono"><?= e($jp['passportMasked'] ?: '—') ?></td>
            <td class="num"><?= e(money((int)$jp['priceAmount'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>

<div class="grid-3k">
  <div class="panel">
    <h2>Invoice</h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>Nomor</th><th>Total</th><th>Status</th><th></th></tr>
        <?php foreach ($invoices as $iv): ?>
          <tr>
            <td class="mono"><?= e($iv['number']) ?></td>
            <td class="num"><?= e(money((int)$iv['totalAmount'])) ?></td>
            <td><span class="chip <?= $iv['status'] === 'paid' ? 'ok' : 'warn' ?>"><?= e(str_replace('_', ' ', (string)$iv['status'])) ?></span></td>
            <td><a class="btn btn-ghost btn-sm" href="<?= e(admin_url('/invoice/' . $iv['id'])) ?>">Cetak</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($invoices === []): ?><tr><td colspan="4" class="hint">Belum ada invoice.</td></tr><?php endif; ?>
      </table>
    </div>
  </div>
  <div class="panel">
    <h2>Pembayaran</h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>Nomor</th><th>Jumlah</th><th>Kanal</th><th>Verifikasi</th></tr>
        <?php foreach ($receipts as $rc): ?>
          <tr>
            <td class="mono"><?= e($rc['number']) ?></td>
            <td class="num"><?= e(money((int)$rc['amount'])) ?></td>
            <td><?= e($rc['channel']) ?></td>
            <td><span class="chip <?= $rc['verificationStatus'] === 'reconciled' ? 'ok' : 'warn' ?>"><?= e(str_replace('_', ' ', (string)$rc['verificationStatus'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($receipts === []): ?><tr><td colspan="4" class="hint">Belum ada pembayaran.</td></tr><?php endif; ?>
      </table>
    </div>
  </div>
  <div class="panel">
    <h2>Komisi</h2>
    <div class="tbl-wrap">
      <table class="tbl">
        <tr><th>Nomor</th><th>Basis</th><th>Rate</th><th>Komisi</th><th>Status</th></tr>
        <?php foreach ($commissions as $km): ?>
          <tr>
            <td class="mono"><?= e($km['number']) ?></td>
            <td class="num"><?= e(money((int)$km['basisAmount'])) ?></td>
            <td class="num"><?= (int)$km['rateBps'] / 100 ?>%</td>
            <td class="num"><?= e(money((int)$km['amount'])) ?></td>
            <td><span class="chip <?= $km['status'] === 'paid' ? 'ok' : ($km['status'] === 'cancelled' ? 'err' : 'warn') ?>"><?= e($km['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if ($commissions === []): ?><tr><td colspan="5" class="hint">Tanpa agen — tidak ada komisi.</td></tr><?php endif; ?>
      </table>
    </div>
  </div>
</div>
