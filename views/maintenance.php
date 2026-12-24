<?php /** MHUTU — Mode pemeliharaan (503) */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e(setting('site_name')) ?> — Sedang Pemeliharaan</title>
<style>
body{font-family:system-ui,sans-serif;background:linear-gradient(135deg,#0d1b2a,#1b3a5b);color:#f4e9d8;min-height:100vh;display:flex;align-items:center;justify-content:center;text-align:center;margin:0;padding:24px}
.card{max-width:560px}.dot{width:14px;height:14px;border-radius:50%;background:#e8c96a;display:inline-block;animation:pulse 1.4s infinite}
h1{font-size:30px;color:#e8c96a}p{line-height:1.7;color:#c8b98f}
@keyframes pulse{0%,100%{opacity:.3;transform:scale(.8)}50%{opacity:1;transform:scale(1.2)}}
</style>
</head>
<body>
<div class="card">
  <span class="dot"></span>
  <h1><?= e(setting('site_name')) ?> Sedang Pemeliharaan</h1>
  <p>Kami sedang meningkatkan sistem untuk pelayanan ibadah Anda.<br>Silakan kembali beberapa saat lagi, atau hubungi kami via WhatsApp.</p>
  <p><a href="https://wa.me/<?= e(preg_replace('/\D+/', '', setting('wa_number'))) ?>" style="color:#e8c96a">WhatsApp: <?= e(setting('phone')) ?></a></p>
</div>
</body>
</html>
