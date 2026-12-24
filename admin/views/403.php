<?php /** MHUTU Admin — 403/404 */ ?>
<div class="panel" style="text-align:center;padding:60px">
  <div style="font-size:64px;font-weight:900;color:var(--gold)">404</div>
  <h2 style="margin:10px 0"><?= e($title ?? 'Halaman tidak ditemukan') ?></h2>
  <p class="hint">Halaman admin yang Anda tuju tidak ada atau sudah dipindahkan.</p>
  <a class="btn" href="<?= e(admin_url('/')) ?>" style="margin-top:18px">Ke Dashboard</a>
</div>
