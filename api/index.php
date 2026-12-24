<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  MHUTU — REST API (JSON)
 * ═══════════════════════════════════════════════════════════════
 * Endpoint publik (rate-limited) + endpoint berkunci API key:
 *   GET /api/packages              daftar paket terpublikasi
 *   GET /api/packages/{slug}       detail paket + kloter terbuka
 *   GET /api/departures            daftar kloter terbuka
 *   GET /api/stats                 statistik agregat publik
 *   GET /api/health                health check JSON
 *
 * Autentikasi: header X-Api-Key bila setting `api_key` diisi.
 * Rate limit: 120 request/menit per IP (cache file).
 * Dokumentasi lengkap: docs/API-DOCUMENTATION.md
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

function api_out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function api_rate_ok(): bool
{
    $dir = MHUTU_ROOT . '/data/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $key = $dir . '/rate_' . md5((string)($_SERVER['REMOTE_ADDR'] ?? 'cli')) . '.rate';
    $now = time();
    $hits = [];
    if (is_file($key)) {
        $hits = array_filter(array_map('intval', explode(',', (string)@file_get_contents($key))), static fn($t) => $t > $now - 60);
    }
    if (count($hits) >= 120) {
        return false;
    }
    $hits[] = $now;
    @file_put_contents($key, implode(',', $hits), LOCK_EX);
    return true;
}

$path = $_SERVER['MHUTU_API_PATH'] ?? '/';

if (!api_rate_ok()) {
    api_out(['ok' => false, 'error' => 'rate_limited', 'message' => 'Terlalu banyak permintaan. Coba lagi dalam 1 menit.'], 429);
}

// API key opsional
$requiredKey = setting('api_key', '');
if ($requiredKey !== '') {
    $given = $_SERVER['HTTP_X_API_KEY'] ?? ($_GET['key'] ?? '');
    if (!hash_equals($requiredKey, (string)$given)) {
        api_out(['ok' => false, 'error' => 'unauthorized', 'message' => 'Kunci API tidak valid. Kirim header X-Api-Key.'], 401);
    }
}

try {
    switch (true) {
        case $path === '/' || $path === '':
            api_out([
                'ok' => true,
                'name' => 'MHUTU API',
                'version' => MHUTU_VERSION,
                'endpoints' => ['/api/packages', '/api/packages/{slug}', '/api/departures', '/api/stats', '/api/health'],
                'docs' => 'docs/API-DOCUMENTATION.md',
            ]);
            break;

        case $path === '/health':
            api_out([
                'ok' => true,
                'version' => MHUTU_VERSION,
                'codename' => MHUTU_CODENAME,
                'db' => db_driver(),
                'time' => date('c'),
            ]);
            break;

        case $path === '/packages':
            $rows = packages_public(100);
            api_out(['ok' => true, 'count' => count($rows), 'data' => array_map('api_package_dto', $rows)]);
            break;

        case str_starts_with($path, '/packages/'):
            $slug = trim(substr($path, 10), '/');
            $pkg = package_by_slug($slug);
            if (!$pkg) {
                api_out(['ok' => false, 'error' => 'not_found', 'message' => 'Paket tidak ditemukan.'], 404);
            }
            $dto = api_package_dto($pkg);
            $dto['departures'] = array_map('api_departure_dto', departures_open((int)$pkg['id']));
            api_out(['ok' => true, 'data' => $dto]);
            break;

        case $path === '/departures':
            $out = [];
            foreach (packages_public(100) as $p) {
                foreach (departures_open((int)$p['id']) as $d) {
                    $out[] = array_merge(api_departure_dto($d), ['packageCode' => $p['code'], 'packageName' => tf($p, 'name')]);
                }
            }
            api_out(['ok' => true, 'count' => count($out), 'data' => $out]);
            break;

        case $path === '/stats':
            $s = admin_stats();
            api_out(['ok' => true, 'data' => [
                'pilgrims' => $s['pilgrims'] ?? 0,
                'confirmedBookings' => $s['bookings'] ?? 0,
                'openDepartures' => $s['kloter_open'] ?? 0,
                'activeAgents' => $s['agents'] ?? 0,
            ]]);
            break;

        default:
            api_out(['ok' => false, 'error' => 'not_found', 'message' => 'Endpoint tidak dikenal.'], 404);
    }
} catch (Throwable $e) {
    api_out(['ok' => false, 'error' => 'server_error', 'message' => $e->getMessage()], 500);
}
