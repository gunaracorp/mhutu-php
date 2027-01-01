<?php
/**
 * MHUTU — Health Check (cek-mhutu.php)
 * Diagnosa cepat bila situs bermasalah. Aman diakses siapa pun —
 * tidak menampilkan kredensial, hanya status dan angka.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

header('Content-Type: text/html; charset=UTF-8');

$checks = [];
$phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
$checks[] = ['PHP >= 8.1', $phpOk, PHP_VERSION];

$installed = (cfg()['installed'] ?? false) === true;
$checks[] = ['config.php terpasang', $installed, $installed ? 'ya' : 'JALANKAN install.php'];

$dbOk = false;
$dbInfo = '';
if ($installed) {
    try {
        $dbOk = db()->query('SELECT 1')->fetchColumn() == 1;
        $dbInfo = 'driver: ' . db_driver();
    } catch (Throwable $e) {
        $dbInfo = $e->getMessage();
    }
}
$checks[] = ['Koneksi database', $dbOk, $dbInfo];

$schemaOk = false;
$tblCount = 0;
if ($dbOk) {
    try {
        $tblCount = (int)db()->query("SELECT COUNT(*) c FROM settings")->fetch()['c'] >= 0 ? count(mhutu_tables()) : 0;
        // cek tabel kunci
        foreach (['tenants', 'users', 'packages', 'bookings', 'invoices', 'journal_entries', 'audit_events'] as $tbl) {
            db()->query("SELECT 1 FROM `$tbl` LIMIT 1");
        }
        $schemaOk = true;
    } catch (Throwable) {
    }
}
$checks[] = ['Skema inti (85 tabel)', $schemaOk, 'definisi: ' . $tblCount . ' tabel'];

$seedOk = setting('seed_done') !== '';
$checks[] = ['Seed data awal', $seedOk, $seedOk ? 'versi ' . setting('seed_done') : 'belum'];

$pkgCount = 0;
if ($schemaOk) {
    try {
        $pkgCount = (int)db()->query("SELECT COUNT(*) c FROM packages")->fetch()['c'];
    } catch (Throwable) {
    }
}
$checks[] = ['Paket terpublikasi', $pkgCount > 0, $pkgCount . ' paket'];

$migOk = true;
if ($dbOk) {
    try {
        $migOk = migrations_status() !== [];
    } catch (Throwable) {
        $migOk = false;
    }
}
$checks[] = ['Sistem migrasi', $migOk, $migOk ? 'siap' : 'error'];

$logsWritable = is_writable(MHUTU_ROOT . '/data/logs');
$checks[] = ['data/logs writable', $logsWritable, $logsWritable ? 'ya' : 'chmod 755 data/logs'];

$themeIds = array_keys(theme_list());
$themesOk = in_array(theme_default(), $themeIds, true);
$themeDetail = [];
foreach (theme_list() as $tid => $tm) {
    if ($tid === theme_default_id()) {
        continue;
    }
    $ok = isset($tm['dir']) && is_file($tm['dir'] . '/layout.php') && is_file($tm['dir'] . '/bridge.css');
    $themesOk = $themesOk && $ok;
    $themeDetail[] = $tid . ($ok ? '' : ' (RUSAK → fallback tema bawaan)');
}
$checks[] = ['Sistem tema panel admin', $themesOk, count($themeIds) . ' tema: ' . implode(', ', $themeIds) . ' · default: ' . theme_default()];

$allOk = true;
foreach ($checks as $c) {
    if (!$c[1]) {
        $allOk = false;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Diagnosa MHUTU</title>
<style>
body{font-family:system-ui,sans-serif;background:#0d1b2a;color:#f4e9d8;padding:40px;margin:0}
h1{color:#e8c96a;font-size:24px}table{border-collapse:collapse;width:100%;max-width:720px;margin-top:18px}
td{padding:10px 14px;border-bottom:1px solid #24384d;font-size:14.5px}
.ok{color:#5dd39e;font-weight:700}.no{color:#ff8a80;font-weight:700}
.verdict{margin-top:22px;padding:14px 18px;border-radius:12px;font-weight:700}
.good{background:#143d2b;color:#5dd39e}.bad{background:#4a1f1c;color:#ff8a80}
</style>
</head>
<body>
<h1>Diagnosa MHUTU <?= MHUTU_VERSION ?></h1>
<table>
<?php foreach ($checks as [$label, $ok, $info]): ?>
<tr><td><?= $ok ? '<span class="ok">OK</span>' : '<span class="no">GAGAL</span>' ?></td>
<td><?= htmlspecialchars($label) ?></td><td><?= htmlspecialchars($info) ?></td></tr>
<?php endforeach; ?>
</table>
<div class="verdict <?= $allOk ? 'good' : 'bad' ?>">
<?= $allOk ? 'SEMUA SISTEM AMAN — mhutu.web.id siap operasional.' : 'Ada bagian yang belum siap — ikuti petunjuk pada baris GAGAL, atau buka docs/PANDUAN-CPANEL-GIT.md' ?>
</div>
</body>
</html>
