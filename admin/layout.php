<?php
/** MHUTU — Layout panel admin */
$title = $title ?? 'Admin';
$statsNav = [
    ['/', 'chart', 'Dashboard'],
    ['/jamaah', 'users', 'Jamaah'],
    ['/paket', 'plane', 'Paket'],
    ['/keberangkatan', 'kaaba', 'Keberangkatan'],
    ['/operasional', 'clock', 'Operasional'],
    ['/booking', 'book', 'Booking'],
    ['/invoice', 'doc', 'Invoice'],
    ['/pembayaran', 'wallet', 'Pembayaran'],
    ['/jurnal', 'bank', 'Jurnal Umum'],
    ['/bukubesar', 'ledger', 'Buku Besar'],
    ['/kurs', 'exchange', 'Kurs & Revaluasi'],
    ['/fee', 'repeat', 'Fee Pembayaran'],
    ['/anomali', 'alert', 'Anomali'],
    ['/portal-log', 'eye', 'Portal Jamaah'],
    ['/vault', 'upload', 'Vault Dokumen'],
    ['/pembelian', 'cart', 'Pembelian & Supplier'],
    ['/gudang', 'box', 'Gudang & Inventori'],
    ['/gudang/opname', 'check', 'Stock Opname'],
    ['/agen', 'refresh', 'Agen'],
    ['/komisi', 'star', 'Komisi'],
    ['/komisi/tier', 'calc', 'Komisi Tier'],
    ['/komisi/permintaan', 'edit', 'Permintaan Komisi'],
    ['/laporan/spt-pph23', 'scale', 'SPT PPh 23'],
    ['/audit', 'shield', 'Audit Trail'],
    ['/laporan', 'scale', 'Laporan'],
    ['/pengguna', 'lock', 'Pengguna'],
    ['/pengaturan', 'sun', 'Pengaturan'],
    ['/logs', 'eye', 'Log Sistem'],
];
$badgeEnv = MHUTU_APP_ENV === 'staging' ? '<span class="env-badge">STAGING — TIDAK DAPAT DILIHAT MESIN CARI</span>' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — Admin MHUTU</title>
<link rel="icon" type="image/svg+xml" href="/assets/img/logo-mhutu.svg">
<link rel="stylesheet" href="/assets/css/admin.css?v=<?= MHUTU_ASSET_VER ?>">
</head>
<body>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <div class="side-head">
      <img src="/assets/img/logo-mhutu.svg" width="36" height="36" alt="MHUTU">
      <div><strong>MHUTU</strong><span>v<?= MHUTU_VERSION ?> · <?= e(MHUTU_CODENAME) ?></span></div>
    </div>
    <nav class="side-nav">
      <?php $cur = function_exists('admin_path') ? admin_path() : '';
      foreach ($statsNav as [$path, $icon, $label]): ?>
        <a href="<?= e(admin_url($path)) ?>" class="<?= $cur === $path || ($path === '/' && ($cur === '/' || $cur === '')) ? 'on' : '' ?>">
          <?= icon_svg($icon, 'ic-side') ?><?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="<?= e(u('/')) ?>" target="_blank"><?= icon_svg('eye', 'ic-side') ?>Lihat Situs</a>
      <a href="<?= e(admin_url('/logout')) ?>" class="side-out"><?= icon_svg('lock', 'ic-side') ?>Keluar</a>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="side-toggle" id="sideToggle" aria-label="Menu"><span></span><span></span><span></span></button>
      <h1><?= e($title) ?></h1>
      <div class="topbar-user">
        <span class="user-name"><?= e($me['name'] ?? 'Admin') ?></span>
        <span class="user-role"><?= e($me['role'] ?? '') ?></span>
      </div>
    </header>
    <?= $badgeEnv ?>
    <main class="content"><?= $content ?? '' ?></main>
  </div>
</div>
<script>
document.getElementById('sideToggle')?.addEventListener('click', function () {
  document.getElementById('sidebar').classList.toggle('open');
});
</script>
</body>
</html>
