<?php /** MHUTU Admin — Konfirmasi keluar: GET /admin/logout tidak pernah mengakhiri sesi (v3.4.0) */ ?>
<div class="login-wrap">
  <div class="login-card">
    <div class="brandline">
      <img src="/assets/img/logo-mhutu.svg" width="46" height="46" alt="MHUTU">
      <div>
        <strong>MHUTU</strong>
        <div class="hint" style="letter-spacing:1px">PANEL ADMIN — v<?= MHUTU_VERSION ?></div>
      </div>
    </div>
    <h1>Keluar dari panel admin?</h1>
    <p class="hint">Sesi diakhiri hanya lewat tombol di bawah. Sekadar membuka tautan ini tidak pernah mengeluarkan siapa pun — permintaan keluar wajib POST + token CSRF.</p>
    <form class="form" method="post" action="<?= e(admin_url('/logout')) ?>">
      <?= csrf_field() ?>
      <button class="btn" type="submit">YA, KELUAR</button>
    </form>
    <p class="hint"><a href="<?= e(admin_url('/')) ?>">Batal — kembali ke panel</a></p>
  </div>
</div>
