<?php /** MHUTU Admin — Audit trail */ $d = $data ?? ['rows' => [], 'total' => 0]; ?>
<div class="panel">
  <h2>Integritas Rantai Hash</h2>
  <?php if ($chain['ok']): ?>
    <span class="chain-ok"><?= icon_svg('shield', 'ic-mini') ?> UTUH — <?= (int)$chain['checked'] ?>/<?= (int)$chain['total'] ?> event diverifikasi SHA-256 berantai</span>
  <?php else: ?>
    <span class="chain-bad"><?= icon_svg('lock', 'ic-mini') ?> TERPUTUS pada event #<?= (int)$chain['broken_at'] ?> — ada perubahan tidak sah!</span>
  <?php endif; ?>
  <p class="hint" style="margin-top:10px">Prinsip: koreksi selalu menambah baris baru, TIDAK PERNAH mengubah baris lama. Bila seorang pun mencoba menyunting catatan audit lama, hash berantai langsung rusak dan terdeteksi di sini.</p>
</div>

<div class="panel">
  <h2>Event Audit (terbaru dulu)</h2>
  <div class="tbl-wrap">
    <table class="tbl" data-mhutu-table>
      <tr><th>#</th><th>Waktu</th><th>Aktor</th><th>Peran</th><th>Aksi</th><th>Objek</th><th>Ringkasan</th><th>Hash</th></tr>
      <?php foreach ($d['rows'] as $r): ?>
        <tr>
          <td class="mono"><?= (int)($r['entryNo'] ?? $r['id']) ?></td>
          <td class="mono"><?= e($r['occurredAt']) ?></td>
          <td><?= e($r['actorName']) ?></td>
          <td><span class="chip gray"><?= e($r['actorRole']) ?></span></td>
          <td><span class="chip gold"><?= e($r['actionCode']) ?></span></td>
          <td class="mono"><?= e($r['subjectType']) ?>#<?= e($r['subjectId'] ?? '-') ?></td>
          <td><?= e($r['summary']) ?></td>
          <td class="mono hint" title="<?= e($r['hash'] ?? '') ?>"><?= e(substr((string)($r['hash'] ?? ''), 0, 10)) ?>…</td>
        </tr>
      <?php endforeach; ?>
      <?php if ($d['rows'] === []): ?><tr><td colspan="8" class="hint">Belum ada event.</td></tr><?php endif; ?>
    </table>
  </div>
  <p class="hint" style="margin-top:10px">Total <?= (int)$d['total'] ?> event · halaman <?= pg() ?></p>
</div>
