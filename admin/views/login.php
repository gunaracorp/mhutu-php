<?php /** MHUTU Admin — Login */ ?>
<div class="login-wrap">
  <div class="login-card">
    <div class="brandline">
      <img src="/assets/img/logo-mhutu.svg" width="46" height="46" alt="MHUTU">
      <div>
        <strong>MHUTU</strong>
        <div class="hint" style="letter-spacing:1px">PANEL ADMIN — v<?= MHUTU_VERSION ?></div>
      </div>
    </div>
    <h1>Masuk ke sistem manajemen</h1>
    <?php if ($expired ?? false): ?><div class="alert warn">Sesi berakhir karena tidak ada aktivitas. Silakan login ulang.</div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
    <form class="form" method="post" action="<?= e(admin_url('/login')) ?>">
      <?= csrf_field() ?>
      <label>Email
        <input type="email" name="email" required autofocus autocomplete="username">
      </label>
      <label>Kata sandi
        <input type="password" name="pass" required autocomplete="current-password">
      </label>
      <button class="btn" type="submit">MASUK</button>
      <p class="hint">Dilindungi throttle 5 percobaan / 15 menit. Semua login tercatat di audit trail.</p>
    </form>
  </div>
</div>
