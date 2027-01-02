<?php /** MHUTU Admin — Log sistem */ ?>
<div class="panel">
  <h2>Log Aplikasi (120 baris terakhir — JSONL)</h2>
  <p class="hint">File: <span class="mono">data/logs/app.log</span> · error PHP: <span class="mono">data/logs/php-error.log</span></p>
  <div class="tbl-wrap" style="margin-top:14px">
    <table class="tbl" data-mhutu-table>
      <tr><th>Waktu</th><th>Jenis</th><th>Pesan</th><th>Lokasi</th><th>URI</th></tr>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td class="mono"><?= e(substr((string)($l['ts'] ?? ''), 0, 19)) ?></td>
          <td><span class="chip <?= str_starts_with((string)($l['type'] ?? ''), 'php') || in_array($l['type'] ?? '', ['uncaught', 'fatal'], true) ? 'err' : 'info' ?>"><?= e($l['type'] ?? '') ?></span></td>
          <td class="mono" style="max-width:420px;overflow:hidden;text-overflow:ellipsis"><?= e($l['msg'] ?? '') ?></td>
          <td class="mono hint"><?= e(($l['file'] ?? '') . ':' . ($l['line'] ?? '')) ?></td>
          <td class="mono hint"><?= e($l['uri'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if ($logs === []): ?><tr><td colspan="5" class="hint">Log kosong — sistem berjalan bersih.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
