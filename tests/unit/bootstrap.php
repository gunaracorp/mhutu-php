<?php
/**
 * MHUTU — Bootstrap UJI UNIT (dipakai phpunit.xml.dist)
 * ═══════════════════════════════════════════════════════════════
 * Memuat aplikasi (app/bootstrap.php) dengan basis data SQLite SEMENTARA.
 *
 * ISOLASI: konfigurasi demo ditulis ke sys_get_temp_dir() dan ditunjuk lewat variabel
 * environment MHUTU_CONFIG_FILE — `config.php` instalasi dan database sungguhan TIDAK
 * pernah disentuh. Jalankan dari akar repo: php phpunit.phar
 *
 * Karel uji: admin_path()/admin_url() hanya hidup di skrip admin/index.php (yang tidak
 * boleh dimuat di CLI uji) — dideklarasikan di sini bila belum ada, dengan logika sama.
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);

$cleanup = [];
if (getenv('MHUTU_CONFIG_FILE') === false || getenv('MHUTU_CONFIG_FILE') === '') {
    $cfg = require $root . '/config-sample.php';
    $cfg['installed'] = true;
    $cfg['debug'] = false;
    $cfg['db']['driver'] = 'sqlite';
    $cfg['db']['sqlite_path'] = $tmp = sys_get_temp_dir() . '/mhutu-unit-' . getmypid() . '.sqlite';
    $cfgFile = $tmp . '.config.php';
    file_put_contents($cfgFile, "<?php return " . var_export($cfg, true) . ";\n");
    putenv('MHUTU_CONFIG_FILE=' . $cfgFile);
    $cleanup = [$tmp, $tmp . '-journal', $tmp . '-wal', $tmp . '-shm', $cfgFile];
}
register_shutdown_function(static function () use (&$cleanup): void {
    foreach ($cleanup as $f) {
        @unlink($f);
    }
});

if (!function_exists('admin_path')) {
    function admin_path(): string
    {
        $p = $_SERVER['MHUTU_ADMIN_PATH']
            ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)
            ?? '/';
        $p = '/' . trim((string)$p, '/');
        $p = preg_replace('~^/index\.php/admin~', '/admin', $p) ?? $p;
        $p = preg_replace('~^/admin~', '', $p) ?? $p;
        return '/' . trim($p, '/');
    }
}
if (!function_exists('admin_url')) {
    function admin_url(string $p = '/'): string
    {
        return '/admin' . ($p === '/' ? '' : $p);
    }
}

require $root . '/app/bootstrap.php';

// app/qrcode.php dimuat aplikasi sesuai kebutuhan (bukan oleh bootstrap) — tersedia untuk uji QR
if (!function_exists('qr_matrix')) {
    require_once $root . '/app/qrcode.php';
}
