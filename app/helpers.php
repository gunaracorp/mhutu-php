<?php
/**
 * MHUTU — Helpers
 * Fungsi utilitas: escaping, formatting, CSRF, audit trail tamper-evident,
 * autentikasi admin, ikon SVG, WhatsApp, cache file kecil.
 */

declare(strict_types=1);

/* ================= Output & string ================= */

/** Escape HTML — WAJIB untuk semua output variabel di views */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('~[^a-z0-9\x{0600}-\x{06FF}]+~u', '-', $s) ?? '';
    return trim($s, '-') ?: 'item';
}

function money(int|float|null $n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function money_plain(int|float|null $n): string
{
    return number_format((float)$n, 0, ',', '.');
}

/** Format tanggal Indonesia: 17 Agustus 2026 */
function tanggal_id(?string $dt, bool $withTime = false): string
{
    if (!$dt) {
        return '—';
    }
    $ts = strtotime($dt);
    if (!$ts) {
        return '—';
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $out = (int)date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ' ' . date('H:i', $ts) . ' WIB';
    }
    return $out;
}

/**
 * Penanda tanggal Hijriah (perkiraan, Umm al-Qura) sebagai pelengkap tanggal Masehi.
 * Server hanya menaruh tanggal ISO; teksnya diisi di browser oleh assets/js/hijri.js
 * lewat Intl bawaan — tanpa pustaka, tanpa JS elemennya tetap kosong (tanpa efek).
 * $prefix: teks sebelum tanggal Hijriah (mis. ' · ' atau ' / '). '' bila elemen berdiri sendiri.
 */
function hijri_hint(?string $dt, string $prefix = ' · '): string
{
    if ($dt === null || $dt === '' || $dt === '0000-00-00') {
        return '';
    }
    $ts = strtotime($dt);
    if ($ts === false) {
        return '';
    }
    return '<small class="hijri" lang="id" data-hijri="' . date('Y-m-d', $ts) . '" data-prefix="' . e($prefix) . '"'
        . ' title="Perkiraan kalender Hijriah (Umm al-Qura); tanggal resmi mengikuti keputusan Kemenag"></small>';
}

/**
 * Tanggal Masehi Indonesia (ter-escape) + pelengkap Hijriah dalam SATU ekspresi aman-HTML.
 * Dipakai view: "1 Februari 2027 · (24 Syakban 1448 H)". Tanggal kosong → "—".
 */
function tanggal_id_hijri(?string $dt, string $prefix = ' · '): string
{
    return e(tanggal_id($dt)) . hijri_hint($dt, $prefix);
}

function excerpt_of(string $text, int $len = 160): string
{
    $text = trim(strip_tags($text));
    if (mb_strlen($text) <= $len) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $len)) . '…';
}

function public_id(): string
{
    // cuid-like: unik, URL-safe, tanpa karakter ambigu
    return 'm' . base_convert((string)time(), 10, 36) . bin2hex(random_bytes(5));
}

function next_number(string $prefix): string
{
    // MHUTU-2026-0001 (per prefix)
    $year = date('Y');
    return $prefix . '-' . $year . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
}

/* ================= CSRF ================= */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
    // _token = alias nama kolom lazim (Laravel) — dipakai bundle Gentelella untuk form keluar.
    $given = $_POST['_csrf'] ?? $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($given) && $given !== '' && hash_equals($_SESSION['csrf'] ?? '', $given);
}

function csrf_guard(): void
{
    if (!csrf_check()) {
        http_response_code(419);
        exit('Sesi kedaluwarsa atau token CSRF tidak valid. Muat ulang halaman.');
    }
}

/* ================= Audit trail TAMPER-EVIDENT =================
   Baris berantai: hash = sha256(prevHash | entryNo | tenantId | actor | action |
   subject | summary | occurredAt). Koreksi TIDAK PERNAH mengubah baris lama —
   baris lama tanpa hash (legacy) tidak masuk rantai. Verifikasi: audit_verify_chain(). */

function audit(string $action, string $entity, ?int $entityId = null, string $detail = ''): void
{
    if (setting('audit_chain_on') !== '1') {
        return;
    }
    try {
        $pdo = db();
        $tenantId = 1;
        $actorName = $_SESSION['admin_name'] ?? 'sistem';
        $actorRole = $_SESSION['admin_role'] ?? 'SYSTEM';
        $occurredAt = date('Y-m-d H:i:s');
        $correlationId = $_SESSION['correlation_id'] ??= public_id();

        $row = $pdo->query(
            'SELECT entryNo, hash FROM audit_events WHERE tenantId=' . $tenantId . ' AND hash IS NOT NULL ORDER BY entryNo DESC LIMIT 1'
        )->fetch();
        $prevHash = $row['hash'] ?? null;
        $entryNo = (int)($row['entryNo'] ?? 0) + 1;

        $canon = implode('|', [
            (string)$tenantId, (string)$entryNo, $actorName, $actorRole, $action,
            $entity, (string)$entityId, $correlationId, $occurredAt, $detail,
        ]);
        $hash = hash('sha256', ($prevHash ?? 'GENESIS') . '#' . $canon);

        $st = $pdo->prepare(
            'INSERT INTO audit_events (tenantId, actorName, actorRole, actionCode, subjectType, subjectId, summary, correlationId, occurredAt, meta, prevHash, hash, entryNo)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $st->execute([
            $tenantId, $actorName, $actorRole, $action, $entity,
            (string)$entityId, mb_substr($detail, 0, 300), $correlationId, $occurredAt,
            null, $prevHash, $hash, $entryNo,
        ]);
    } catch (Throwable $e) {
        error_log('[MHUTU] audit gagal: ' . $e->getMessage());
    }
}

/** Verifikasi integritas rantai audit (dipakai halaman /admin/audit). */
function audit_verify_chain(int $tenantId = 1): array
{
    $rows = db()->query(
        'SELECT entryNo, prevHash, hash, actorName, actorRole, actionCode, subjectType, subjectId, correlationId, occurredAt, summary
         FROM audit_events WHERE tenantId=' . $tenantId . ' AND hash IS NOT NULL ORDER BY entryNo ASC'
    )->fetchAll();
    $prev = 'GENESIS';
    $ok = true;
    $checked = 0;
    $brokenAt = null;
    foreach ($rows as $r) {
        $canon = implode('|', [
            (string)$tenantId, (string)$r['entryNo'], $r['actorName'], $r['actorRole'], $r['actionCode'],
            $r['subjectType'], (string)$r['subjectId'], $r['correlationId'], $r['occurredAt'], $r['summary'],
        ]);
        $expect = hash('sha256', ($prev === 'GENESIS' ? 'GENESIS' : $prev) . '#' . $canon);
        if (!hash_equals($expect, (string)$r['hash'])) {
            $ok = false;
            $brokenAt = (int)$r['entryNo'];
            break;
        }
        if ($r['prevHash'] !== null && $r['prevHash'] !== ($checked === 0 ? null : $prev)) {
            $ok = false;
            $brokenAt = (int)$r['entryNo'];
            break;
        }
        $prev = (string)$r['hash'];
        $checked++;
    }
    return ['ok' => $ok, 'checked' => $checked, 'broken_at' => $brokenAt, 'total' => count($rows)];
}

/* ================= Autentikasi admin ================= */

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function admin_require(): void
{
    if (!admin_logged_in()) {
        $_SESSION['admin_after'] = $_SERVER['REQUEST_URI'] ?? '/admin';
        header('Location: /admin/login');
        exit;
    }
    // Idle timeout panel admin
    $idle = (int)(cfg()['admin_idle_minutes'] ?? 60) * 60;
    if ($idle > 0 && isset($_SESSION['admin_last_seen']) && time() - (int)$_SESSION['admin_last_seen'] > $idle) {
        admin_logout();
        header('Location: /admin/login?expired=1');
        exit;
    }
    $_SESSION['admin_last_seen'] = time();
}

function admin_logout(): void
{
    audit('LOGOUT', 'User', (int)($_SESSION['admin_id'] ?? 0), 'Keluar panel admin');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => '/']);
    }
    session_destroy();
}

function login_throttle(): void
{
    $now = time();
    $_SESSION['login_fails'] ??= [];
    $_SESSION['login_fails'] = array_values(array_filter($_SESSION['login_fails'], static fn($t) => $t > $now - 900));
    if (count($_SESSION['login_fails']) >= 5) {
        http_response_code(429);
        exit('Terlalu banyak percobaan login. Tunggu 15 menit lalu coba lagi.');
    }
}

function login_fail_hit(): void
{
    $_SESSION['login_fails'][] = time();
}

/* ================= WhatsApp ================= */

function wa_link(string $number, string $text = '', bool $utm = false): string
{
    $num = preg_replace('/\D+/', '', $number) ?? '';
    if (str_starts_with($num, '0')) {
        $num = '62' . substr($num, 1);
    }
    $url = 'https://wa.me/' . $num;
    if ($text !== '') {
        $url .= '?text=' . rawurlencode($text);
    }
    if ($utm) {
        $url .= (str_contains($url, '?') ? '&' : '?') . 'utm_source=website&utm_medium=wa-widget&utm_campaign=mhutu';
    }
    return $url;
}

/* ================= Ikon SVG (tanpa dependensi) ================= */

function icon_svg(string $name, string $class = 'ic'): string
{
    $paths = [
        'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'kaaba'    => '<path d="M12 2 3 6.5v11L12 22l9-4.5v-11L12 2z"/><path d="M3 6.5 12 11l9-4.5"/><path d="M12 11v11"/>',
        'wallet'   => '<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/>',
        'plane'    => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
        'shield'   => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.75 17 5 19 5a1 1 0 0 1 1 1z"/>',
        'chart'    => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
        'doc'      => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/>',
        'star'     => '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.26L7 14.14 2 9.27l6.91-1.01L12 2z"/>',
        'phone'    => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail'     => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'pin'      => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'bank'     => '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/>',
        'book'     => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>',
        'scale'    => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
        'lock'     => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'refresh'  => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M3 21v-5h5"/>',
        'plus'     => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'edit'     => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
        'trash'    => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'eye'      => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'moon'     => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
        'ledger'   => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M9 7h6"/><path d="M9 11h4"/>',
        'exchange' => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
        'repeat'   => '<path d="m17 2 4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>',
        'alert'    => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'calc'     => '<rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="16" x2="16" y1="14" y2="18"/><path d="M16 10h.01"/><path d="M12 10h.01"/><path d="M8 10h.01"/><path d="M12 14h.01"/><path d="M8 14h.01"/><path d="M12 18h.01"/><path d="M8 18h.01"/>',
        'cart'     => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-8.43H5.12"/>',
        'box'      => '<path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        // ─── Ikon shell tema panel (app/theme.php) — tanpa font ikon eksternal ───
        'menu'     => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
        'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'maximize' => '<path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/>',
        'minimize' => '<path d="M8 3v3a2 2 0 0 1-2 2H3"/><path d="M21 8h-3a2 2 0 0 1-2-2V3"/><path d="M3 16h3a2 2 0 0 1 2 2v3"/><path d="M16 21v-3a2 2 0 0 1 2-2h3"/>',
        'contrast' => '<circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 1 0 18Z" fill="currentColor" stroke="none"/>',
        'search'   => '<circle cx="7" cy="7" r="5"/><path d="m11 11 3.5 3.5"/>',
        'dots'     => '<circle cx="12" cy="5" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.4" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.4" fill="currentColor" stroke="none"/>',
        'chevron'  => '<path d="m9 6 6 6-6 6"/>',
        'bell'     => '<path d="M12 3a6 6 0 0 0-6 6c0 6-3 7-3 7h18s-3-1-3-7a6 6 0 0 0-6-6z"/><path d="M10.5 21a1.5 1.5 0 0 0 3 0"/>',
    ];
    $p = $paths[$name] ?? $paths['star'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/* ================= Cache file kecil ================= */

function cache_get(string $key): mixed
{
    $f = MHUTU_ROOT . '/data/cache/' . md5($key) . '.cache';
    if (!is_file($f)) {
        return null;
    }
    $raw = @file_get_contents($f);
    if ($raw === false) {
        return null;
    }
    $data = @unserialize($raw);
    if (!is_array($data) || ($data['exp'] ?? 0) < time()) {
        return null;
    }
    return $data['val'];
}

function cache_set(string $key, mixed $v, int $ttl = 600): void
{
    $dir = MHUTU_ROOT . '/data/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents($dir . '/' . md5($key) . '.cache', serialize(['exp' => time() + $ttl, 'val' => $v]), LOCK_EX);
}

function cache_clear(string $key): void
{
    @unlink(MHUTU_ROOT . '/data/cache/' . md5($key) . '.cache');
}

/* ================= Rate limit kontak (anti spam form) ================= */

function contact_rate_exceeded(): bool
{
    $w = $_SESSION['contact_hits'] ?? [];
    $w = array_values(array_filter($w, static fn($t) => $t > time() - 600));
    return count($w) >= 5;
}

function contact_rate_hit(): void
{
    $_SESSION['contact_hits'][] = time();
}

/* ================= Nav helper ================= */

function active_nav(string $prefix): bool
{
    $path = $GLOBALS['__route_path'] ?? '/';
    if ($prefix === '/' && $path === '/') {
        return true;
    }
    return str_starts_with($path, $prefix) && $prefix !== '/';
}


/* ================= Aset UI per halaman (v3.6.0) ================= */

/**
 * Tag <link>/<script defer> pustaka UI yang HANYA diperlukan bila konten halaman memuat penandanya:
 * `data-mhutu-table` → DataTables (urutkan + cari tabel daftar), `data-mhutu-select` → Tom Select
 * (kotak pilih yang bisa dicari). Dipanggil shell tema di <head> dengan isi halaman yang sudah dirender;
 * halaman tanpa penanda tidak memuat aset ini sama sekali. Tanpa aset/JS: tabel tetap terbaca dan
 * <select> tetap berfungsi (penyempurnaan bertahap). Dipasang SEBELUM admin-content.css agar penyetelan
 * token warna dari tema (di admin-content.css) menang atas nilai bawaan pustaka.
 */
function admin_extra_assets(string $content): string
{
    $out = '';
    if (str_contains($content, 'data-mhutu-table')) {
        $out .= '<link rel="stylesheet" href="/assets/vendor/datatables/dataTables.dataTables.min.css?v=3.1.8">'
            . '<script src="/assets/vendor/datatables/dataTables.min.js?v=3.1.8" defer></script>'
            . '<script src="/assets/vendor/datatables/dataTables.dataTables.min.js?v=3.1.8" defer></script>'
            . '<script src="/assets/js/tables.js?v=' . MHUTU_ASSET_VER . '" defer></script>';
    }
    if (str_contains($content, 'data-mhutu-select')) {
        $out .= '<link rel="stylesheet" href="/assets/vendor/tom-select/tom-select.default.min.css?v=2.7.0">'
            . '<script src="/assets/vendor/tom-select/tom-select.base.min.js?v=2.7.0" defer></script>'
            . '<script src="/assets/js/selects.js?v=' . MHUTU_ASSET_VER . '" defer></script>';
    }
    return $out;
}
function lang_switch_url(string $lang): string
{
    $path = $GLOBALS['__route_path'] ?? '/';
    $params = $_GET;
    $params['lang'] = $lang;
    return u($path, $params);
}
