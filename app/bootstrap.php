<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  MHUTU — Manajemen Haji & Umrah Terpadu Terpercaya
 *  Bootstrap Aplikasi (PHP 8.2 murni — tanpa framework)
 * ═══════════════════════════════════════════════════════════════
 * Memuat konfigurasi, membuka koneksi database (MySQL/SQLite),
 * menyiapkan session, settings, i18n tiga bahasa (ID/EN/AR),
 * audit trail tamper-evident, dan instalasi otomatis bila DB kosong.
 *
 * mhutu.web.id — https://github.com/gunaracorp/mhutu-php
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('MHUTU_ROOT', dirname(__DIR__));
define('MHUTU_VERSION', '3.6.0');
define('MHUTU_CODENAME', 'DAFTAR DAN DOKUMEN');
define('MHUTU_ASSET_VER', '3.6.0');
define('MHUTU_LANGS', ['id', 'en', 'ar']);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (!is_dir(MHUTU_ROOT . '/data/logs')) {
    @mkdir(MHUTU_ROOT . '/data/logs', 0775, true);
}
ini_set('error_log', MHUTU_ROOT . '/data/logs/php-error.log');

/* ================= Error log terpusat =================
   Semua error/exception tidak tertangani → data/logs/app.log (JSONL).
   Viewer admin: /admin/logs (super admin). Fatal di akhir sesi ikut dicatat. */
$__mlog = function (string $type, string $msg, string $file = '', int $line = 0): void {
    try {
        $row = json_encode([
            'ts'   => date('c'),
            'type' => $type,
            'msg'  => mb_substr($msg, 0, 500),
            'file' => str_replace(MHUTU_ROOT . '/', '', $file),
            'line' => $line,
            'uri'  => $_SERVER['REQUEST_URI'] ?? (PHP_SAPI === 'cli' ? 'cli' : ''),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        file_put_contents(MHUTU_ROOT . '/data/logs/app.log', $row . "\n", FILE_APPEND | LOCK_EX);
    } catch (Throwable) {
    }
};
set_error_handler(function (int $no, string $msg, string $file = '', int $line = 0) use ($__mlog): bool {
    if (!(error_reporting() & $no)) {
        return false;
    }
    if (!empty($GLOBALS['MHUTU_CONFIG']['debug'])) {
        return false; // mode debug: biarkan PHP menampilkan seperti biasa
    }
    $__mlog('php-' . $no, $msg, $file, $line);
    return true;
}, E_ALL);
set_exception_handler(function (Throwable $e) use ($__mlog): void {
    $__mlog('uncaught', $e->getMessage() . ' [' . get_class($e) . ']', $e->getFile(), $e->getLine());
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Terjadi Kesalahan — MHUTU</title></head>'
            . '<body style="font-family:sans-serif;text-align:center;padding:60px;background:#0d1b2a;color:#f4e9d8">'
            . '<h1>500 — Terjadi kesalahan</h1>'
            . '<p>Tim kami sudah mencatat error ini. Coba beberapa saat lagi, atau hubungi kami via WhatsApp.</p></body></html>';
    }
});
register_shutdown_function(function () use ($__mlog): void {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $__mlog('fatal', $e['message'], $e['file'], (int)$e['line']);
    }
});

/* ================= Konfigurasi ================= */

// config.php di akar. Variabel environment MHUTU_CONFIG_FILE boleh menunjuk berkas lain
// (dipakai uji unit agar tak menyentuh instalasi sungguhan). Bila ditunjuk tetapi berkasnya
// tidak ada → dianggap belum terpasang; TIDAK diam-diam jatuh ke config.php di akar.
$configFile = (string)getenv('MHUTU_CONFIG_FILE');
if ($configFile === '') {
    $configFile = MHUTU_ROOT . '/config.php';
}
if (!is_file($configFile)) {
    // Belum terpasang: pakai config-sample agar installer tetap bisa jalan
    $GLOBALS['__MHUTU_CONFIG_MISSING'] = true;
    $GLOBALS['MHUTU_CONFIG'] = require MHUTU_ROOT . '/config-sample.php';
} else {
    $GLOBALS['MHUTU_CONFIG'] = require $configFile;
}
unset($configFile);

if (!empty($GLOBALS['MHUTU_CONFIG']['debug'])) {
    ini_set('display_errors', '1');
}

/* Lingkungan aplikasi: 'production' (default) atau 'staging'.
   Staging = seluruh respons diberi X-Robots-Tag noindex + banner merah di admin. */
define('MHUTU_APP_ENV', ($GLOBALS['MHUTU_CONFIG']['app_env'] ?? 'production') === 'staging' ? 'staging' : 'production');
if (PHP_SAPI !== 'cli' && MHUTU_APP_ENV === 'staging') {
    header('X-Robots-Tag: noindex, nofollow', true);
}

/* Secrets management: bila 'env_file' di config menunjuk file KEY=VALUE
   di luar webroot, kredensial DB diambil dari sana — rahasia tak pernah di repo. */
$__envFile = (string)($GLOBALS['MHUTU_CONFIG']['env_file'] ?? '');
if ($__envFile !== '' && is_file($__envFile)) {
    foreach (file($__envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $__ln) {
        $__ln = trim($__ln);
        if ($__ln === '' || str_starts_with($__ln, '#') || !str_contains($__ln, '=')) {
            continue;
        }
        [$__k, $__v] = array_map('trim', explode('=', $__ln, 2));
        $__v = trim($__v, "\"'");
        $__map = [
            'MHUTU_DB_HOST' => 'host', 'MHUTU_DB_PORT' => 'port',
            'MHUTU_DB_NAME' => 'name', 'MHUTU_DB_USER' => 'user',
            'MHUTU_DB_PASS' => 'pass',
        ];
        if (isset($__map[$__k])) {
            $GLOBALS['MHUTU_CONFIG']['db']['mysql'][$__map[$__k]] = $__v;
        } elseif ($__k === 'MHUTU_DEBUG') {
            $GLOBALS['MHUTU_CONFIG']['debug'] = in_array(strtolower($__v), ['1', 'true', 'yes'], true);
        } elseif (in_array($__k, ['MHUTU_SMTP_HOST', 'MHUTU_SMTP_PORT', 'MHUTU_SMTP_SECURE', 'MHUTU_SMTP_USER', 'MHUTU_SMTP_PASS'], true) && getenv($__k) === false) {
            // v3.5.0: sandi/opsi SMTP boleh datang dari env_file (di luar webroot) — berguna di hosting
            // yang tak bisa menyetel env lewat Apache/FPM. Environment sungguhan tetap menang.
            putenv($__k . '=' . $__v);
        }
    }
}

function cfg(): array
{
    return $GLOBALS['MHUTU_CONFIG'];
}

/* ================= Session ================= */

if (session_status() === PHP_SESSION_NONE) {
    $c = cfg();
    session_name($c['session_name'] ?? 'mhutu_sess');
    session_set_cookie_params([
        'lifetime' => (int)($c['session_lifetime'] ?? 604800),
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

/* ================= Database ================= */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $c = cfg()['db'];

    if (($c['driver'] ?? 'mysql') === 'mysql') {
        $m = $c['mysql'];
        $pdo = new PDO(
            "mysql:host={$m['host']};port=" . ((int)($m['port'] ?? 3306)) .
            ";dbname={$m['name']};charset={$m['charset']}",
            $m['user'],
            $m['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    } else {
        $path = $c['sqlite_path'] ?? (MHUTU_ROOT . '/data/mhutu.sqlite');
        if (!is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
    }
    return $pdo;
}

function db_driver(): string
{
    return (cfg()['db']['driver'] ?? 'mysql') === 'mysql' ? 'mysql' : 'sqlite';
}

/* ================= Settings (key-value) ================= */

function default_settings(): array
{
    return [
        // Identitas
        'site_name'        => 'MHUTU',
        'site_long'        => 'Manajemen Haji dan Umrah Terpadu',
        'tagline_id'       => 'Sistem Operasi Travel Haji & Umrah Indonesia',
        'tagline_en'       => "Indonesia's Hajj & Umrah Travel Operating System",
        'tagline_ar'       => 'نظام إدارة الحج والعمرة الإندونيسي',
        'site_url'         => 'https://mhutu.web.id',
        'seo_suffix'       => 'MHUTU — Manajemen Haji dan Umrah Terpadu',
        'meta_default_id'  => 'MHUTU — super web app manajemen haji & umrah: kelola jamaah, paket, kloter, keuangan double-entry, agen & komisi, audit trail bukti-audit tamper-evident dalam satu sistem PHP murni siap cPanel. Dioperasikan PT MHUTU GLOBAL SISTEM.',
        'meta_default_en'  => 'MHUTU — the all-in-one hajj & umrah travel platform: pilgrims, packages, departures, double-entry finance, agents & commissions, tamper-evident audit trail. Pure PHP, cPanel ready. Operated by PT MHUTU GLOBAL SISTEM.',
        'meta_default_ar'  => 'إم إتش يو تي يو — منصة شاملة لإدارة الحج والعمرة: الحجاج والرحلات والمالية والوكلاء وسجل التدقيق المضاد للتلاعب. جاهز لـ cPanel — تديرها PT MHUTU GLOBAL SISTEM.',

        // Legalitas & ekosistem
        'legal_entity'     => 'PT MHUTU GLOBAL SISTEM',
        'legal_desc'       => 'MHUTU — Manajemen Haji dan Umrah Terpadu — dikembangkan dan dioperasikan oleh PT MHUTU GLOBAL SISTEM.',
        'mou_partner'      => 'muhdin.id',
        'partner_arofah'   => 'arofahajj.com',

        // Kontak
        'office_name'      => 'PT MHUTU GLOBAL SISTEM',
        'address'          => 'Jakarta, Indonesia',
        'phone'            => '+62 812-0000-0000',
        'wa_number'        => '6281200000000',
        'email'            => 'halo@mhutu.web.id',
        'business_hours'   => 'Mo-Sa 08:00-17:00',
        'maps_query'       => 'Jakarta, Indonesia',

        // Sosial
        'instagram'        => '',
        'facebook'         => '',
        'tiktok'           => '',
        'youtube'          => '',

        // SEO & analytics
        'og_image'         => '/assets/img/og-mhutu.svg',
        'ga4_id'           => '',
        'meta_pixel_id'    => '',
        'gsc_verification' => '',

        // Lingkungan
        'app_env'          => 'production',

        // API publik — kunci opsional; kosong = API terbuka (rate-limited)
        'api_key'          => '',

        // Statistik resmi (ditampilkan di landing, konsisten lintas i18n)
        'stat_year'        => '2026',
        'stat_pilgrims'    => '12000',
        'stat_agents'      => '350',
        'stat_packages'    => '48',

        // Perilaku
        'default_lang'     => 'id',
        'maintenance'      => '0',
        'currency'         => 'IDR',
        'audit_chain_on'   => '1',
        'portal_public_on' => '1',

        // Portal jamaah OTP (Batch 6) — 'demo' = kode tampil di halaman verifikasi
        // (tanpa gateway WhatsApp); 'wa' = dikirim via gateway (wa_gateway_url).
        'portal_otp_channel' => 'demo',
        'wa_gateway_url'     => '',

        // Tema panel admin — default sistem (lihat app/theme.php). Admin dapat
        // memilih tema pribadi di /admin/tema; id harus ada di theme_list().
        'admin_theme'        => 'mhutu',

        // Email (v3.5.0, lihat app/mail.php). mail_mode: 'spool' (bawaan — pesan ditulis ke
        // data/mail-spool, TIDAK dikirim) | 'smtp' | 'off'. smtp_secure: tls | ssl | none.
        // Sandi: simpan di env MHUTU_SMTP_PASS (disarankan) atau setting smtp_pass.
        'mail_mode'     => 'spool',
        'smtp_host'     => '',
        'smtp_port'     => '',
        'smtp_secure'   => 'tls',
        'smtp_user'     => '',
        'smtp_pass'     => '',
        'mail_from'     => '',
        'mail_from_name' => '',
    ];
}

function settings(): array
{
    // cache per-request di $GLOBALS agar bisa dikosongkan settings_reset()
    // (mis. setelah save_setting() dalam request yang sama — lihat theme_set_default)
    if (($GLOBALS['__mhutu_settings'] ?? null) !== null) {
        return $GLOBALS['__mhutu_settings'];
    }
    $s = default_settings();
    try {
        foreach (db()->query('SELECT `key`, value FROM settings') as $row) {
            $s[$row['key']] = $row['value'];
        }
    } catch (Throwable) {
        require_once __DIR__ . '/schema.php';
        install_schema();
        foreach (db()->query('SELECT `key`, value FROM settings') as $row) {
            $s[$row['key']] = $row['value'];
        }
    }
    return $GLOBALS['__mhutu_settings'] = $s;
}

/** Kosongkan cache settings — pembacaan berikutnya mengambil nilai terbaru dari DB. */
function settings_reset(): void
{
    unset($GLOBALS['__mhutu_settings']);
}

function setting(string $key, string $default = ''): string
{
    $s = settings();
    return (string)($s[$key] ?? '') !== '' ? (string)$s[$key] : $default;
}

function save_setting(string $key, string $value): void
{
    // `key` adalah reserved word MySQL → selalu pakai backtick (kompatibel SQLite)
    try {
        $st = db()->prepare('INSERT INTO settings (`key`, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
        $st->execute([$key, $value]);
    } catch (PDOException) {
        $st = db()->prepare('INSERT INTO settings (`key`, value) VALUES (?, ?) ON CONFLICT(`key`) DO UPDATE SET value = excluded.value');
        $st->execute([$key, $value]);
    }
}

/* ================= i18n — Indonesia / English / العربية ================= */

function current_lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }
    $allowed = MHUTU_LANGS;
    // 1) ?lang=... (URL switcher)
    $q = $_GET['lang'] ?? '';
    if (in_array($q, $allowed, true)) {
        $lang = $q;
        setcookie('mhutu_lang', $q, [
            'expires'  => time() + 31536000,
            'path'     => '/',
            'httponly' => false,
            'samesite' => 'Lax',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        ]);
        return $lang;
    }
    // 2) cookie
    $ck = $_COOKIE['mhutu_lang'] ?? '';
    if (in_array($ck, $allowed, true)) {
        return $lang = $ck;
    }
    // 3) default setting
    $def = setting('default_lang', 'id');
    return $lang = in_array($def, $allowed, true) ? $def : 'id';
}

function lang_data(?string $lang = null): array
{
    static $cache = [];
    $lang = $lang ?? current_lang();
    if (!isset($cache[$lang])) {
        $file = MHUTU_ROOT . '/lang/' . basename($lang) . '.php';
        $cache[$lang] = is_file($file) ? (require $file) : [];
    }
    return $cache[$lang];
}

function t(string $key, array $replace = []): string
{
    $d = lang_data();
    if (isset($d[$key]) && $d[$key] !== '') {
        $out = $d[$key];
    } else {
        // fallback ke bahasa Indonesia lalu EN agar UI tidak pernah kosong
        $id = lang_data('id');
        $out = (isset($id[$key]) && $id[$key] !== '') ? $id[$key] : (lang_data('en')[$key] ?? $key);
    }
    // dukung penggantian {placeholder}: t('wa_ask_package', ['nama' => 'Umrah 9 Hari'])
    foreach ($replace as $k => $v) {
        $out = str_replace('{' . $k . '}', (string)$v, $out);
    }
    return $out;
}

function is_rtl(): bool
{
    return current_lang() === 'ar';
}

/**
 * Ambil field multibahasa dari row DB dengan rantai fallback:
 * lang aktif → id → en → ar. contoh: tf($row, 'name') → $row['name_ar'] dst.
 */
function tf(array $row, string $field): string
{
    $suffix = ['id' => '_id', 'en' => '_en', 'ar' => '_ar'];
    $lang = current_lang();
    $order = [$field . $suffix[$lang], $field . '_id', $field . '_en', $field . '_ar', $field];
    foreach ($order as $k) {
        if (isset($row[$k]) && trim((string)$row[$k]) !== '') {
            return (string)$row[$k];
        }
    }
    return '';
}

/* ================= URL helper ================= */

function base_url(): string
{
    $c = cfg()['base_url'] ?? '';
    if ($c !== '') {
        return rtrim($c, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host;
}

function use_rewrite(): bool
{
    if (!empty(cfg()['force_no_rewrite'])) {
        return false;
    }
    return !in_array(PHP_SAPI, ['cli-server', 'cli'], true) || isset($_SERVER['MHUTU_REWRITE']);
}

/**
 * Bangun URL internal. Contoh: u('/paket/UMR-9D-DESEMBER')
 * mode rewrite  : /paket/UMR-9D-DESEMBER
 * mode tanpa rewrite: /index.php/paket/UMR-9D-DESEMBER
 */
function u(string $path = '/', array $params = []): string
{
    $path = '/' . ltrim($path, '/');
    $url = use_rewrite() ? $path : '/index.php' . $path;
    if ($params) {
        $qs = http_build_query($params);
        $url .= (str_contains($url, '?') ? '&' : '?') . $qs;
    }
    return $url;
}

/* ================= Instalasi otomatis & modul ================= */

// Belum terpasang (config.php belum ada): jangan sentuh database —
// index.php akan mengarahkan pengunjung ke installer.
if (!empty($GLOBALS['__MHUTU_CONFIG_MISSING'])) {
    require_once __DIR__ . '/helpers.php';
    return;
}

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/migrations.php';
require_once __DIR__ . '/helpers.php';

/* DB setengah terpasang (mis. install terputus) tidak boleh bikin 500 —
   catat ke log, situs tetap hidup, cek-mhutu.php yang bantu diagnosis. */
try {
    db()->query('SELECT 1 FROM settings LIMIT 1');
} catch (Throwable) {
    try {
        install_schema();
    } catch (Throwable $e) {
        error_log('[MHUTU] install_schema otomatis gagal: ' . $e->getMessage());
    }
}

try {
    migrate_light();
} catch (Throwable $e) {
    error_log('[MHUTU] migrate_light gagal: ' . $e->getMessage());
}

/* Migration system formal — migrasi tertunda dijalankan otomatis & tercatat
   di tabel `migrations`; aman dipanggil tiap request. */
try {
    migrations_run();
} catch (Throwable $e) {
    error_log('[MHUTU] migrations_run gagal: ' . $e->getMessage());
}

/* ================= Self-heal seeding =================
   Instalasi yang terputus di tengah seeding dilanjutkan OTOMATIS di
   request pertama: seed_data() resumable (INSERT IGNORE, bagian yang
   sudah lengkap dilewati). */
try {
    if (!setting('seed_done')) {
        $stats = seed_data();
        if (empty($stats['errors']) && empty($stats['missing'])) {
            save_setting('seed_done', MHUTU_VERSION);
            error_log('[MHUTU] seeding lengkap: ' . json_encode($stats));
        } else {
            error_log('[MHUTU] seeding belum lengkap (dilanjutkan otomatis): ' . json_encode($stats));
        }
    }
} catch (Throwable $e) {
    error_log('[MHUTU] self-heal seeding gagal: ' . $e->getMessage());
}

require_once __DIR__ . '/models.php';
require_once __DIR__ . '/theme.php';   // Theme Manager panel admin (v3.3.0)
require_once __DIR__ . '/mail.php';    // Kirim email — PHPMailer di-vendor (v3.5.0)
require_once __DIR__ . '/charts.php';  // Data grafik dashboard — ECharts di-vendor (v3.5.0)
require_once __DIR__ . '/pdf.php';    // Dokumen PDF resmi — FPDF di-vendor (v3.6.0)
