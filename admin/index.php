<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  MHUTU — Panel Admin (Front Controller Admin)
 * ═══════════════════════════════════════════════════════════════
 * Dijalankan via .htaccess (/admin/*) atau bridge dari index.php
 * (/index.php/admin/...). Semua POST dilindungi CSRF; semua aksi
 * penting tercatat di audit trail tamper-evident.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if ((cfg()['installed'] ?? false) !== true) {
    header('Location: /install.php');
    exit;
}

function admin_path(): string
{
    $p = $_SERVER['MHUTU_ADMIN_PATH']
        ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)
        ?? '/';
    $p = '/' . trim((string)$p, '/');
    // buang prefix /index.php (mode force_no_rewrite)
    $p = preg_replace('~^/index\.php/admin~', '/admin', $p) ?? $p;
    $p = preg_replace('~^/admin~', '', $p) ?? $p;
    return '/' . trim($p, '/');
}

function admin_url(string $p = '/'): string
{
    return '/admin' . ($p === '/' ? '' : $p);
}

/**
 * Render view admin lalu rangkai dengan shell TEMA AKTIF (app/theme.php).
 * $mode 'auth' → halaman login mandiri (tema eksternal); tema bawaan tetap
 * merender seperti biasa. Semua var view diteruskan; layout juga menerima:
 * $title $me $theme $theme_id $cur $auth $mode.
 */
function admin_render(string $view, array $vars = [], string $mode = 'shell'): void
{
    $view = preg_replace('~\.php$~', '', $view); // terima 'dashboard' atau 'dashboard.php'
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    $content = ob_get_clean();
    theme_layout($content, $vars, $mode);
}

function pg(): int
{
    return max(1, (int)($_GET['p'] ?? 1));
}

/* Path & route */
$route = admin_path();

/* ---------- Login / Logout ---------- */
if ($route === '/login' || $route === '') {
    if (admin_logged_in() && $route === '') {
        header('Location: ' . admin_url('/'));
        exit;
    }
    if ($route === '') {
        header('Location: ' . admin_url('/login'));
        exit;
    }
    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        login_throttle();
        $email = trim((string)($_POST['email'] ?? ''));
        $pass = (string)($_POST['pass'] ?? '');
        $st = db()->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && $u['passwordHash'] && password_verify($pass, (string)$u['passwordHash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$u['id'];
            $_SESSION['admin_name'] = $u['name'];
            $_SESSION['admin_role'] = $u['role'];
            $_SESSION['admin_last_seen'] = time();
            $_SESSION['correlation_id'] = public_id();
            audit('LOGIN', 'User', (int)$u['id'], 'Login panel admin (' . $u['role'] . ')');
            $after = $_SESSION['admin_after'] ?? admin_url('/');
            unset($_SESSION['admin_after']);
            header('Location: ' . $after);
            exit;
        }
        login_fail_hit();
        $error = 'Email atau kata sandi salah.';
        audit('LOGIN_GAGAL', 'User', null, 'Percobaan login gagal: ' . $email);
    }
    admin_render('login.php', ['title' => 'Masuk', 'error' => $error, 'expired' => isset($_GET['expired'])], 'auth');
    exit;
}

if ($route === '/logout') {
    // KEAMANAN: membuka tautan (GET) tidak pernah mengakhiri sesi — jika tidak, siapa pun bisa
    // memaksa admin keluar lewat tautan/gambar tersembunyi. Hanya POST + token CSRF yang keluar.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        admin_logout();
        header('Location: ' . admin_url('/login'));
        exit;
    }
    if (!admin_logged_in()) {
        header('Location: ' . admin_url('/login'));
        exit;
    }
    admin_render('logout.php', ['title' => 'Keluar'], 'auth');
    exit;
}

/* ---------- Wajib login untuk sisanya ---------- */
admin_require();
$me = ['name' => $_SESSION['admin_name'], 'role' => $_SESSION['admin_role']];

/* ═══════════ DASHBOARD ═══════════ */
if ($route === '/' || $route === '') {
    admin_render('dashboard.php', [
        'stats' => admin_stats(),
        'series' => admin_trend_series(),
        'bstat' => admin_booking_status_counts(),
        'auditBaru' => recent_audit(8),
        'chain' => audit_verify_chain(),
        'proc5' => procurement_dashboard_stats(),
        'portal6' => portal_dashboard_stats(),
        'title' => 'Dashboard',
    ]);
    exit;
}

/* ═══════════ JAMAAH ═══════════ */
if ($route === '/jamaah') {
    $f = ['q' => trim((string)($_GET['q'] ?? '')), 'status' => (string)($_GET['status'] ?? '')];
    admin_render('jamaah-list.php', ['data' => pilgrims_admin($f, pg()), 'f' => $f, 'title' => 'Jamaah']);
    exit;
}

if ($route === '/jamaah/new' || str_starts_with($route, '/jamaah/edit/')) {
    $id = str_starts_with($route, '/jamaah/edit/') ? (int)substr($route, 14) : 0;
    $row = $id ? pilgrim_by_id($id) : null;
    if ($id && !$row) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Tidak ditemukan']);
        exit;
    }
    admin_render('jamaah-form.php', ['row' => $row, 'title' => $id ? 'Ubah Jamaah' : 'Jamaah Baru']);
    exit;
}

if ($route === '/jamaah/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $d = [
        'fullName' => trim((string)($_POST['fullName'] ?? '')),
        'gender' => (string)($_POST['gender'] ?? ''),
        'birthDate' => ($_POST['birthDate'] ?? '') ?: null,
        'phone' => trim((string)($_POST['phone'] ?? '')),
        'email' => trim((string)($_POST['email'] ?? '')),
        'passportMasked' => trim((string)($_POST['passportMasked'] ?? '')),
        'passportExpiry' => ($_POST['passportExpiry'] ?? '') ?: null,
        'emergencyContact' => trim((string)($_POST['emergencyContact'] ?? '')),
        'recordStatus' => (string)($_POST['recordStatus'] ?? 'aktif'),
    ];
    if ($d['fullName'] === '') {
        header('Location: ' . admin_url('/jamaah'));
        exit;
    }
    if ($id) {
        $set = implode(', ', array_map(static fn($k) => "`$k`=?", array_keys($d)));
        db()->prepare("UPDATE pilgrims SET $set, updatedAt=? WHERE id=?")->execute([...array_values($d), date('Y-m-d H:i:s'), $id]);
        audit('JAMAAH_UPDATE', 'Pilgrim', $id, $d['fullName']);
    } else {
        db()->prepare(
            "INSERT INTO pilgrims (publicId, tenantId, fullName, preferredName, gender, birthDate, phone, email, passportMasked, passportExpiry, emergencyContact, recordStatus, createdAt, updatedAt)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([public_id(), 1, $d['fullName'], null, $d['gender'], $d['birthDate'], $d['phone'], $d['email'], $d['passportMasked'], $d['passportExpiry'], $d['emergencyContact'], $d['recordStatus'], date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
        $id = (int)db()->query('SELECT MAX(id) AS i FROM pilgrims')->fetch()['i'];
        audit('JAMAAH_CREATE', 'Pilgrim', $id, $d['fullName']);
    }
    header('Location: ' . admin_url('/jamaah'));
    exit;
}

if (str_starts_with($route, '/jamaah/')) {
    $id = (int)substr($route, 8);
    $row = pilgrim_by_id($id);
    if (!$row) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Tidak ditemukan']);
        exit;
    }
    admin_render('jamaah-detail.php', ['row' => $row, 'docs' => pilgrim_documents($id), 'bookings' => pilgrim_bookings($id), 'title' => 'Detail Jamaah']);
    exit;
}

/* ═══════════ PAKET ═══════════ */
if ($route === '/paket') {
    $rows = db()->query("SELECT * FROM packages ORDER BY id ASC")->fetchAll();
    admin_render('paket-list.php', ['rows' => $rows, 'title' => 'Paket']);
    exit;
}

if ($route === '/paket/new' || str_starts_with($route, '/paket/edit/')) {
    $id = str_starts_with($route, '/paket/edit/') ? (int)substr($route, 12) : 0;
    $row = $id ? db()->query("SELECT * FROM packages WHERE id=" . $id)->fetch() : null;
    admin_render('paket-form.php', ['row' => $row, 'title' => $id ? 'Ubah Paket' : 'Paket Baru']);
    exit;
}

if ($route === '/paket/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    if ($name === '') {
        header('Location: ' . admin_url('/paket'));
        exit;
    }
    $slug = trim((string)($_POST['slug'] ?? '')) ?: slugify($name . '-' . random_int(100, 999));
    $d = [
        'code' => trim((string)($_POST['code'] ?? 'PKG-' . random_int(100, 999))),
        'slug' => $slug, 'name' => $name,
        'name_en' => trim((string)($_POST['name_en'] ?? '')), 'name_ar' => trim((string)($_POST['name_ar'] ?? '')),
        'type' => (string)($_POST['type'] ?? 'umrah'),
        'description' => trim((string)($_POST['description'] ?? '')),
        'durationDays' => (int)($_POST['durationDays'] ?? 9),
        'publishedPriceAmount' => (int)round((float)str_replace(['.', ','], '', (string)($_POST['price'] ?? '0'))),
        'hotelMakkah' => trim((string)($_POST['hotelMakkah'] ?? '')),
        'hotelMadinah' => trim((string)($_POST['hotelMadinah'] ?? '')),
        'airline' => trim((string)($_POST['airline'] ?? '')),
        'status' => (string)($_POST['status'] ?? 'draft'),
    ];
    $now = date('Y-m-d H:i:s');
    if ($id) {
        db()->prepare(
            "UPDATE packages SET code=?, slug=?, name=?, name_en=?, name_ar=?, type=?, description=?, durationDays=?, publishedPriceAmount=?, hotelMakkah=?, hotelMadinah=?, airline=?, status=?, updatedAt=? WHERE id=?"
        )->execute([$d['code'], $d['slug'], $d['name'], $d['name_en'], $d['name_ar'], $d['type'], $d['description'], $d['durationDays'], $d['publishedPriceAmount'], $d['hotelMakkah'], $d['hotelMadinah'], $d['airline'], $d['status'], $now, $id]);
        audit('PAKET_UPDATE', 'Package', $id, $d['name']);
    } else {
        db()->prepare(
            "INSERT INTO packages (publicId, tenantId, code, slug, name, name_en, name_ar, type, description, description_en, description_ar, durationDays, baseCurrency, publishedPriceAmount, hotelMakkah, hotelMadinah, airline, status, createdAt, updatedAt)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([public_id(), 1, $d['code'], $d['slug'], $d['name'], $d['name_en'], $d['name_ar'], $d['type'], $d['description'], $d['description'], $d['description'], $d['durationDays'], 'IDR', $d['publishedPriceAmount'], $d['hotelMakkah'], $d['hotelMadinah'], $d['airline'], $d['status'], $now, $now]);
        $id = (int)db()->query('SELECT MAX(id) i FROM packages')->fetch()['i'];
        audit('PAKET_CREATE', 'Package', $id, $d['name']);
    }
    header('Location: ' . admin_url('/paket'));
    exit;
}

/* ═══════════ KEBERANGKATAN ═══════════ */
if ($route === '/keberangkatan') {
    admin_render('keberangkatan-list.php', ['rows' => departures_for_admin([], pg()), 'title' => 'Keberangkatan']);
    exit;
}

if ($route === '/keberangkatan/new' || str_starts_with($route, '/keberangkatan/edit/')) {
    $id = str_starts_with($route, '/keberangkatan/edit/') ? (int)substr($route, 21) : 0;
    $row = $id ? db()->query("SELECT * FROM departures WHERE id=" . $id)->fetch() : null;
    $pkgs = db()->query("SELECT id, code, name FROM packages ORDER BY id ASC")->fetchAll();
    admin_render('keberangkatan-form.php', ['row' => $row, 'pkgs' => $pkgs, 'title' => $id ? 'Ubah Keberangkatan' : 'Keberangkatan Baru']);
    exit;
}

if ($route === '/keberangkatan/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $now = date('Y-m-d H:i:s');
    $d = [
        'packageId' => (int)($_POST['packageId'] ?? 0),
        'code' => trim((string)($_POST['code'] ?? 'DEP-' . random_int(100, 999))),
        'departureDate' => (string)($_POST['departureDate'] ?? date('Y-m-d 08:00:00')),
        'returnDate' => ($_POST['returnDate'] ?? '') ?: null,
        'capacity' => (int)($_POST['capacity'] ?? 30),
        'reserved' => (int)($_POST['reserved'] ?? 0),
        'status' => (string)($_POST['status'] ?? 'open'),
    ];
    if ($id) {
        db()->prepare("UPDATE departures SET packageId=?, code=?, departureDate=?, returnDate=?, capacity=?, reserved=?, status=?, updatedAt=? WHERE id=?")
            ->execute([$d['packageId'], $d['code'], $d['departureDate'], $d['returnDate'], $d['capacity'], $d['reserved'], $d['status'], $now, $id]);
        audit('KLOTER_UPDATE', 'Departure', $id, $d['code']);
    } else {
        db()->prepare(
            "INSERT INTO departures (publicId, tenantId, packageId, code, departureDate, returnDate, capacity, reserved, status, salesCutoffAt, createdAt, updatedAt)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([public_id(), 1, $d['packageId'], $d['code'], $d['departureDate'], $d['returnDate'], $d['capacity'], $d['reserved'], $d['status'], date('Y-m-d 23:59:00', strtotime($d['departureDate'] . ' -14 days')), $now, $now]);
        $id = (int)db()->query('SELECT MAX(id) i FROM departures')->fetch()['i'];
        audit('KLOTER_CREATE', 'Departure', $id, $d['code']);
    }
    header('Location: ' . admin_url('/keberangkatan'));
    exit;
}

/* ═══════════ OPERASIONAL HARIAN (Batch 1) ═══════════ */

// — Aksi POST didahulukan agar tidak tertangkap rute prefix GET —

if ($route === '/operasional/checklist/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    $ok = 0;
    $fail = 0;
    foreach ((array)($_POST['doc'] ?? []) as $pid => $byType) {
        foreach ((array)$byType as $docType => $status) {
            $res = doc_status_set((int)$pid, (string)$docType, (string)$status);
            $res === true ? $ok++ : $fail++;
        }
    }
    audit('CHECKLIST_SAVE', 'Departure', $depId, $ok . ' status dokumen diperbarui, ' . $fail . ' ditolak');
    header('Location: ' . admin_url('/operasional/checklist/' . $depId . '?saved=' . $ok));
    exit;
}

if ($route === '/operasional/readiness/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    foreach ((array)($_POST['chk'] ?? []) as $checkId => $status) {
        readiness_update((int)$checkId, (string)$status, trim((string)($_POST['note'][$checkId] ?? '')) ?: null);
    }
    header('Location: ' . admin_url('/operasional/readiness/' . $depId . '?saved=1'));
    exit;
}

if ($route === '/operasional/readiness/add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    $err = readiness_add($depId, (string)($_POST['checkCode'] ?? ''), (string)($_POST['label'] ?? ''), !empty($_POST['isHardBlocker']), (string)($_POST['ownerRole'] ?? 'OPERASIONAL'));
    $qs = is_string($err) ? '?err=' . rawurlencode($err) : '?added=1';
    header('Location: ' . admin_url('/operasional/readiness/' . $depId . $qs));
    exit;
}

if ($route === '/operasional/readiness/del' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    readiness_delete((int)($_POST['checkId'] ?? 0));
    header('Location: ' . admin_url('/operasional/readiness/' . $depId . '?deleted=1'));
    exit;
}

if ($route === '/operasional/manifest/generate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    $res = manifest_generate($depId);
    if (is_string($res)) {
        header('Location: ' . admin_url('/operasional/manifest/' . $depId . '?err=' . rawurlencode($res)));
    } else {
        header('Location: ' . admin_url('/operasional/manifest/' . $depId . '?ok=' . $res['version']));
    }
    exit;
}

// — Halaman GET —

if ($route === '/operasional') {
    $deps = db()->query(
        "SELECT d.*, p.code AS pkgCode, p.name AS pkgName,
                (d.capacity - d.reserved) AS sisa_kursi
         FROM departures d LEFT JOIN packages p ON p.id=d.packageId
         ORDER BY d.departureDate DESC LIMIT 60"
    )->fetchAll();
    $summaries = [];
    foreach ($deps as $d) {
        $summaries[(int)$d['id']] = operasional_summary((int)$d['id']);
    }
    admin_render('operasional.php', ['rows' => $deps, 'sum' => $summaries, 'title' => 'Operasional Harian']);
    exit;
}

if (str_starts_with($route, '/operasional/checklist/')) {
    $depId = (int)substr($route, 23);
    $dep = $depId ? departure_by_id($depId) : null;
    if (!$dep) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    $pilgrims = departure_pilgrims($depId);
    $docs = departure_docs($depId);
    admin_render('operasional-checklist.php', ['dep' => $dep, 'pilgrims' => $pilgrims, 'docs' => $docs, 'title' => 'Checklist Dokumen — ' . $dep['code']]);
    exit;
}

if (str_starts_with($route, '/operasional/readiness/')) {
    $depId = (int)substr($route, 23);
    $dep = $depId ? departure_by_id($depId) : null;
    if (!$dep) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    readiness_ensure($depId);
    $checks = db()->prepare("SELECT * FROM readiness_checks WHERE departureId=? ORDER BY isHardBlocker DESC, id ASC");
    $checks->execute([$depId]);
    admin_render('operasional-readiness.php', ['dep' => $dep, 'checks' => $checks->fetchAll(), 'title' => 'Kesiapan Kloter — ' . $dep['code']]);
    exit;
}

if (str_starts_with($route, '/operasional/manifest/')) {
    $depId = (int)substr($route, 22);
    $dep = $depId ? departure_by_id($depId) : null;
    if (!$dep) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    $versions = manifests_of($depId);
    $viewId = (int)($_GET['v'] ?? 0);
    $current = $viewId ? manifest_by_id($viewId, $depId) : ($versions[0] ?? null);
    $payload = null;
    $conflicts = [];
    if ($current) {
        $full = manifest_by_id((int)$current['id']);
        $payload = json_decode((string)$full['payloadJson'], true);
        $conflicts = json_decode((string)$full['conflictsJson'], true) ?: [];
    }
    admin_render('operasional-manifest.php', [
        'dep' => $dep, 'versions' => $versions, 'current' => $current,
        'payload' => $payload, 'conflicts' => $conflicts,
        'title' => 'Manifest Kloter — ' . $dep['code'],
    ]);
    exit;
}

if (str_starts_with($route, '/operasional/export/')) {
    $depId = (int)substr($route, 20);
    $csv = $depId ? csv_jamaah($depId) : null;
    if ($csv === null) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    $dep = departure_by_id($depId);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="jamaah-' . preg_replace('/[^A-Za-z0-9-]/', '', (string)$dep['code']) . '-' . date('Ymd-His') . '.csv"');
    header('Content-Length: ' . strlen($csv));
    echo $csv;
    exit;
}

/* ═══════════ BOOKING ═══════════ */
if ($route === '/booking') {
    $f = ['q' => trim((string)($_GET['q'] ?? '')), 'status' => (string)($_GET['status'] ?? '')];
    admin_render('booking-list.php', ['data' => bookings_admin($f, pg()), 'f' => $f, 'title' => 'Booking']);
    exit;
}

if ($route === '/booking/new' || str_starts_with($route, '/booking/edit/')) {
    $id = str_starts_with($route, '/booking/edit/') ? (int)substr($route, 14) : 0;
    $row = $id ? booking_by_id($id) : null;
    $deps = db()->query(
        "SELECT d.id, d.code, p.name AS pkgName, p.publishedPriceAmount
         FROM departures d JOIN packages p ON p.id=d.packageId
         WHERE d.status IN ('open','draft') ORDER BY d.departureDate ASC"
    )->fetchAll();
    $pilgrims = db()->query("SELECT id, fullName, phone FROM pilgrims WHERE recordStatus='aktif' ORDER BY fullName ASC")->fetchAll();
    $agents = db()->query("SELECT id, code, displayName, commissionMode, commissionRateBps, commissionFixedAmount FROM agents WHERE status='aktif' ORDER BY displayName ASC")->fetchAll();
    $selected = $id ? array_map(static fn($r) => (int)$r['pilgrimId'], booking_pilgrims($id)) : [];
    admin_render('booking-form.php', ['row' => $row, 'deps' => $deps, 'pilgrims' => $pilgrims, 'agents' => $agents, 'selected' => $selected, 'title' => $id ? 'Ubah Booking' : 'Booking Baru']);
    exit;
}

if ($route === '/booking/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $now = date('Y-m-d H:i:s');
    $depId = (int)($_POST['departureId'] ?? 0);
    $pkg = db()->query("SELECT p.publishedPriceAmount AS price FROM departures d JOIN packages p ON p.id=d.packageId WHERE d.id=" . $depId)->fetch();
    $price = (int)($pkg['price'] ?? 0);
    $pilgrimIds = array_map('intval', (array)($_POST['pilgrims'] ?? []));
    $agentId = ($_POST['agentId'] ?? '') !== '' ? (int)$_POST['agentId'] : null;
    $gross = $price * max(1, count($pilgrimIds));
    $disc = (int)round((float)str_replace(['.', ','], '', (string)($_POST['discount'] ?? '0')));
    if ($id) {
        $status = (string)($_POST['status'] ?? 'draft');
        db()->prepare("UPDATE bookings SET departureId=?, agentId=?, status=?, grossAmount=?, discountAmount=?, netAmount=?, updatedAt=? WHERE id=?")
            ->execute([$depId, $agentId, $status, $gross, $disc, $gross - $disc, $now, $id]);
        db()->prepare("DELETE FROM booking_pilgrims WHERE bookingId=?")->execute([$id]);
        audit('BOOKING_UPDATE', 'Booking', $id, 'Status: ' . $status . ' — ' . money($gross - $disc));
    } else {
        $code = booking_next_code();
        db()->prepare(
            "INSERT INTO bookings (publicId, tenantId, code, departureId, agentId, leadId, status, currency, grossAmount, discountAmount, netAmount, createdByUserId, confirmedAt, createdAt, updatedAt)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([public_id(), 1, $code, $depId, $agentId, null, (string)($_POST['status'] ?? 'draft'), 'IDR', $gross, $disc, $gross - $disc, null, null, $now, $now]);
        $id = (int)db()->query("SELECT id i FROM bookings WHERE code='" . $code . "'")->fetch()['i'];
        audit('BOOKING_CREATE', 'Booking', $id, $code . ' — ' . count($pilgrimIds) . ' jamaah — ' . money($gross - $disc));
    }
    $st = db()->prepare("INSERT INTO booking_pilgrims (bookingId, pilgrimId, passengerType, priceAmount, status) VALUES (?,?,?,?, 'ikut')");
    foreach ($pilgrimIds as $pid) {
        $st->execute([$id, $pid, 'dewasa', $price]);
    }
    header('Location: ' . admin_url('/booking/' . $id));
    exit;
}

if (str_starts_with($route, '/booking/')) {
    $id = (int)substr($route, 9);
    $row = booking_by_id($id);
    if (!$row) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Tidak ditemukan']);
        exit;
    }
    admin_render('booking-detail.php', [
        'row' => $row,
        'jamaah' => booking_pilgrims($id),
        'invoices' => db()->query("SELECT * FROM invoices WHERE bookingId=" . $id)->fetchAll(),
        'receipts' => db()->query("SELECT * FROM receipts WHERE bookingId=" . $id)->fetchAll(),
        'commissions' => db()->query("SELECT * FROM commissions WHERE bookingId=" . $id)->fetchAll(),
        'title' => 'Booking ' . $row['code'],
    ]);
    exit;
}

/* ═══════════ INVOICE ═══════════ */
if ($route === '/invoice') {
    $f = ['q' => trim((string)($_GET['q'] ?? '')), 'status' => (string)($_GET['status'] ?? '')];
    admin_render('invoice-list.php', ['data' => invoices_admin($f, pg()), 'f' => $f, 'title' => 'Tagihan (Invoice)']);
    exit;
}

if ($route === '/invoice/new' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $bookings = db()->query("SELECT id, code, netAmount FROM bookings WHERE status IN ('draft','pending_payment') ORDER BY id DESC")->fetchAll();
    admin_render('invoice-form.php', ['bookings' => $bookings, 'title' => 'Terbitkan Invoice']);
    exit;
}

if ($route === '/invoice/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $bookingId = (int)($_POST['bookingId'] ?? 0);
    $b = db()->query("SELECT code, netAmount FROM bookings WHERE id=" . $bookingId)->fetch();
    if (!$b) {
        header('Location: ' . admin_url('/invoice'));
        exit;
    }
    $now = date('Y-m-d H:i:s');
    $number = next_number('INV');
    db()->prepare(
        "INSERT INTO invoices (publicId, tenantId, bookingId, number, status, currency, subtotalAmount, taxAmount, discountAmount, totalAmount, dueAt, issuedAt, createdAt, updatedAt)
         VALUES (?,?,?,?, 'issued', 'IDR',?,?,?,?,?,?,?,?)"
    )->execute([public_id(), 1, $bookingId, $number, (int)$b['netAmount'], 0, 0, (int)$b['netAmount'], date('Y-m-d 23:59:00', strtotime('+7 days')), $now, $now, $now]);
    $invId = (int)db()->query("SELECT id i FROM invoices WHERE number='" . $number . "'")->fetch()['i'];
    db()->prepare("INSERT INTO invoice_lines (invoiceId, lineNo, description, quantity, unitPriceAmount, lineTotalAmount) VALUES (?,?,?,?,?,?)")
        ->execute([$invId, 1, 'Tagihan paket perjalanan — booking ' . $b['code'], 1, (int)$b['netAmount'], (int)$b['netAmount']]);
    db()->prepare("UPDATE bookings SET status='pending_payment', updatedAt=? WHERE id=? AND status='draft'")->execute([$now, $bookingId]);
    audit('INVOICE_ISSUE', 'Invoice', $invId, $number . ' — booking ' . $b['code'] . ' — ' . money((int)$b['netAmount']));
    header('Location: ' . admin_url('/invoice/' . $invId));
    exit;
}

/* ---------- EDIT GARIS INVOICE (Batch 2 — multi-baris) ---------- */
if (preg_match('~^/invoice/(\d+)/edit$~', $route, $m) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $ed = invoice_editable((int)$m[1]);
    if (!$ed['ok']) {
        admin_render('invoice-edit.php', ['denied' => $ed['reason'], 'inv' => null, 'lines' => [], 'title' => 'Edit Invoice']);
        exit;
    }
    admin_render('invoice-edit.php', [
        'inv' => $ed['inv'],
        'lines' => invoice_lines((int)$m[1]),
        'paid' => $ed['paid'],
        'denied' => null,
        'title' => 'Edit Garis Invoice — ' . $ed['inv']['number'],
    ]);
    exit;
}

if ($route === '/invoice/edit/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $invId = (int)($_POST['invId'] ?? 0);
    $ed = invoice_editable($invId);
    if (!$ed['ok']) {
        header('Location: ' . admin_url('/invoice/' . $invId . '/edit'));
        exit;
    }
    $res = invoice_lines_replace($invId, (array)($_POST['description'] ?? []), (array)($_POST['quantity'] ?? []), (array)($_POST['unitPrice'] ?? []));
    if (is_string($res)) {
        admin_render('invoice-edit.php', [
            'inv' => $ed['inv'],
            'lines' => invoice_lines($invId),
            'paid' => $ed['paid'],
            'denied' => null,
            'error' => $res,
            'title' => 'Edit Garis Invoice — ' . $ed['inv']['number'],
        ]);
        exit;
    }
    header('Location: ' . admin_url('/invoice/' . $invId));
    exit;
}

/* ---------- Dokumen PDF resmi (v3.6.0, FPDF di-vendor; app/pdf.php) ----------
   Unduhan GET (baca, idempoten). Hanya untuk staf yang sudah login — sama dengan halaman
   HTML-nya; tiap unduhan tercatat di audit trail. PDF gagal disusun → halaman "tak tersedia",
   bukan berkas setengah jadi. */
if (preg_match('~^/invoice/(\d+)/pdf$~', $route, $m)) {
    $inv = invoice_by_id((int)$m[1]);
    if (!$inv) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Tidak ditemukan']);
        exit;
    }
    $bytes = pdf_invoice_bytes((int)$inv['id']);
    if ($bytes === null) { // catatan hilang jangan jadi "berkas setengah jadi"; kegagalan penyusunan dicatat
        audit('PDF_GAGAL', 'Invoice', (int)$inv['id'], 'Faktur PDF tak dapat disusun');
        http_response_code(404);
        admin_render('403.php', ['title' => 'PDF tak tersedia']);
        exit;
    }
    audit('INVOICE_PDF', 'Invoice', (int)$inv['id'], 'Faktur PDF diunduh — ' . (string)$inv['number']);
    pdf_send('Faktur-' . (string)$inv['number'], $bytes);
}
if (preg_match('~^/pembayaran/kwitansi/(\d+)/pdf$~', $route, $m)) {
    $st = db()->prepare('SELECT id, number FROM receipts WHERE id=? AND tenantId=1 LIMIT 1');
    $st->execute([(int)$m[1]]);
    $rcp = $st->fetch();
    if (!$rcp) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Tidak ditemukan']);
        exit;
    }
    $bytes = pdf_receipt_bytes((int)$rcp['id']);
    if ($bytes === null) {
        audit('PDF_GAGAL', 'Receipt', (int)$rcp['id'], 'Kwitansi PDF tak dapat disusun');
        http_response_code(404);
        admin_render('403.php', ['title' => 'PDF tak tersedia']);
        exit;
    }
    audit('RECEIPT_PDF', 'Receipt', (int)$rcp['id'], 'Kwitansi PDF diunduh — ' . (string)$rcp['number']);
    pdf_send('Kwitansi-' . (string)$rcp['number'], $bytes);
}
if (str_starts_with($route, '/invoice/')) {
    $id = (int)substr($route, 9);
    $inv = invoice_by_id($id);
    if (!$inv) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Tidak ditemukan']);
        exit;
    }
    admin_render('invoice-print.php', [
        'inv' => $inv,
        'lines' => invoice_lines($id),
        'paid' => (int)db()->query("SELECT COALESCE(SUM(amount),0) s FROM allocations WHERE invoiceId=" . $id)->fetch()['s'],
        'title' => $inv['number'],
    ]);
    exit;
}

/* ═══════════ PEMBAYARAN (RECEIPTS) ═══════════ */
if ($route === '/pembayaran') {
    $f = ['status' => (string)($_GET['status'] ?? '')];
    admin_render('pembayaran-list.php', ['data' => receipts_admin($f, pg()), 'f' => $f, 'title' => 'Pembayaran']);
    exit;
}

if ($route === '/pembayaran/new') {
    $bookings = db()->query(
        "SELECT DISTINCT b.id, b.code, b.netAmount,
                b.netAmount - COALESCE((SELECT SUM(r.amount) FROM receipts r WHERE r.bookingId=b.id AND r.verificationStatus != 'reversed'),0) AS sisa
         FROM bookings b WHERE b.status IN ('pending_payment','confirmed') ORDER BY b.id DESC"
    )->fetchAll();
    admin_render('pembayaran-form.php', ['bookings' => $bookings, 'title' => 'Catat Pembayaran']);
    exit;
}

if ($route === '/pembayaran/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $bookingId = (int)($_POST['bookingId'] ?? 0);
    $amount = (int)round((float)str_replace(['.', ','], '', (string)($_POST['amount'] ?? '0')));
    $invoiceId = ($_POST['invoiceId'] ?? '') !== '' ? (int)$_POST['invoiceId'] : null;
    $now = date('Y-m-d H:i:s');
    $number = next_number('RCP');
    db()->prepare(
        "INSERT INTO receipts (publicId, tenantId, bookingId, invoiceId, number, channel, providerRef, amount, currency, receivedAt, verificationStatus, verifiedAt, note)
         VALUES (?,?,?,?,?,?,?,?, 'IDR', ?, 'reconciled', ?, ?)"
    )->execute([public_id(), 1, $bookingId, $invoiceId, $number, (string)($_POST['channel'] ?? 'transfer_bca'), trim((string)($_POST['providerRef'] ?? '')), $amount, $now, $now, trim((string)($_POST['note'] ?? ''))]);
    $rcpId = (int)db()->query("SELECT id i FROM receipts WHERE number='" . $number . "'")->fetch()['i'];
    receipt_allocate($rcpId);
    $kom = commission_accrue_receipt($rcpId); // Batch 4: tiered + downline otomatis
    // v3.5.0: kwitansi → email jamaah yang punya email (mode spool/smtp/off sesuai pengaturan).
    // mail_send() tak pernah melempar pengecualian; kegagalan email TIDAK menggagalkan pencatatan pembayaran.
    $mailed = 0;
    foreach (mail_receipt_send($rcpId) as $mr) {
        $mailed += $mr['ok'] ? 1 : 0;
    }
    audit('RECEIPT_CREATE', 'Receipt', $rcpId, $number . ' — ' . money($amount) . ' — booking #' . $bookingId . ($kom === false ? ' (tanpa komisi)' : ' (komisi diakrual)') . ($mailed > 0 ? ' (kwitansi → email: ' . $mailed . ')' : ''));
    header('Location: ' . admin_url('/pembayaran'));
    exit;
}

/* ═══════════ JURNAL (DOUBLE-ENTRY) ═══════════ */
if ($route === '/jurnal') {
    $f = ['q' => trim((string)($_GET['q'] ?? ''))];
    admin_render('jurnal-list.php', ['data' => journal_entries_admin($f, pg()), 'f' => $f, 'title' => 'Jurnal Umum']);
    exit;
}

if ($route === '/jurnal/new') {
    admin_render('jurnal-form.php', ['accounts' => accounts_all(), 'error' => null, 'old' => [], 'title' => 'Posting Jurnal']);
    exit;
}

if ($route === '/jurnal/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $memo = trim((string)($_POST['memo'] ?? ''));
    $lines = [];
    $accs = (array)($_POST['accountCode'] ?? []);
    $debs = (array)($_POST['debit'] ?? []);
    $crs = (array)($_POST['credit'] ?? []);
    foreach ($accs as $i => $code) {
        $lines[] = ['accountCode' => (string)$code, 'debit' => (string)($debs[$i] ?? '0'), 'credit' => (string)($crs[$i] ?? '0')];
    }
    $res = journal_post($memo, $lines);
    if (is_string($res)) {
        admin_render('jurnal-form.php', ['accounts' => accounts_all(), 'error' => $res, 'old' => $_POST, 'title' => 'Posting Jurnal']);
        exit;
    }
    header('Location: ' . admin_url('/jurnal'));
    exit;
}

/* ═══════════ BUKU BESAR (Batch 2) ═══════════ */
if ($route === '/bukubesar/export' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $f = ledger_filters();
    $rows = ledger_rows($f, 5000);
    $out = fopen('php://temp', 'r+');
    fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 untuk Excel Indonesia
    fputcsv($out, ['Tanggal', 'Nomor Jurnal', 'Uraian', 'Kode Akun', 'Nama Akun', 'Debit', 'Credit'], ';');
    foreach ($rows as $r) {
        fputcsv($out, [$r['entryDate'], $r['entryNo'], $r['memo'], $r['accountCode'], $r['accountName'], (int)$r['debit'], (int)$r['credit']], ';');
    }
    rewind($out);
    $csv = stream_get_contents($out) ?: '';
    fclose($out);
    audit('BUKUBESAR_EXPORT', 'JournalLine', null, count($rows) . ' baris diekspor');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="buku-besar-' . date('Ymd-His') . '.csv"');
    header('Content-Length: ' . strlen($csv));
    echo $csv;
    exit;
}

if ($route === '/bukubesar/akun' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Location: ' . admin_url('/bukubesar'));
    exit;
}

if (preg_match('~^/bukubesar/akun/([A-Z0-9\-]+)$~', $route, $m) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $code = (string)$m[1];
    $acc = accounts_map()[$code] ?? null;
    if (!$acc) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Akun tidak ditemukan']);
        exit;
    }
    $f = ledger_filters();
    $rows = ledger_rows(['akun' => $code, 'from' => $f['from'], 'to' => $f['to'], 'q' => $f['q']], 800);
    $opening = ledger_opening($code, $f['from']);
    $saldo = $opening;
    $isDebit = ($acc['normalBalance'] ?? 'D') === 'D';
    foreach ($rows as &$r) {
        $saldo += ((int)$r['debit'] - (int)$r['credit']) * ($isDebit ? 1 : -1);
        $r['saldo'] = $saldo;
    }
    unset($r);
    admin_render('bukubesar-akun.php', [
        'acc' => $acc, 'rows' => $rows, 'opening' => $opening,
        'f' => $f, 'saldoAkhir' => $saldo, 'title' => 'Buku Akun ' . $acc['code'],
    ]);
    exit;
}

if ($route === '/bukubesar') {
    $f = ledger_filters();
    $rows = ledger_rows($f);
    $totD = array_sum(array_map(static fn($r) => (int)$r['debit'], $rows));
    $totC = array_sum(array_map(static fn($r) => (int)$r['credit'], $rows));
    admin_render('bukubesar.php', [
        'rows' => $rows, 'f' => $f, 'accounts' => accounts_map(),
        'totD' => $totD, 'totC' => $totC, 'title' => 'Buku Besar',
    ]);
    exit;
}

/* ═══════════ KURS & REVALUASI (Batch 2) ═══════════ */
if ($route === '/kurs/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $rate = (int)round((float)str_replace(['.', ','], '', (string)($_POST['rateToIdr'] ?? '0')));
    $res = fx_rate_save((string)($_POST['currency'] ?? ''), $rate, trim((string)($_POST['asOf'] ?? '')), trim((string)($_POST['note'] ?? '')));
    $qs = is_string($res) ? '?err=' . rawurlencode($res) : '?saved=1';
    header('Location: ' . admin_url('/kurs' . $qs));
    exit;
}

if ($route === '/kurs/reval' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = reval_run((string)($_POST['currency'] ?? ''), trim((string)($_POST['asOf'] ?? date('Y-m-d'))), trim((string)($_POST['label'] ?? '')));
    if (is_string($res)) {
        header('Location: ' . admin_url('/kurs?rerr=' . rawurlencode($res)));
    } else {
        header('Location: ' . admin_url('/kurs?rok=' . rawurlencode(($res['gainLoss'] > 0 ? 'RUGI ' : 'LABA ') . money(abs($res['gainLoss'])) . ' — jurnal ' . $res['journal'])));
    }
    exit;
}

if ($route === '/kurs') {
    admin_render('kurs.php', [
        'rates' => fx_rates_all(),
        'runs' => revaluation_runs_all(),
        'exposure' => reval_exposure(),
        'saved' => isset($_GET['saved']),
        'err' => (string)($_GET['err'] ?? ''),
        'rerr' => (string)($_GET['rerr'] ?? ''),
        'rok' => (string)($_GET['rok'] ?? ''),
        'title' => 'Kurs & Revaluasi Valas',
    ]);
    exit;
}

/* ═══════════ FEE CHANNEL PEMBAYARAN (Batch 2) ═══════════ */
if ($route === '/fee/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $bps = (int)($_POST['feeBps'] ?? 0);
    $fix = (int)round((float)str_replace(['.', ','], '', (string)($_POST['fixedFeeAmount'] ?? '0')));
    $res = fee_schedule_save((int)($_POST['id'] ?? 0), (string)($_POST['channel'] ?? ''), $bps, $fix, (int)($_POST['settlementDays'] ?? 1), !empty($_POST['active']));
    if (is_string($res)) {
        $row = (int)($_POST['id'] ?? 0) ? fee_schedule_by_id((int)$_POST['id']) : null;
        admin_render('fee-form.php', ['row' => $row, 'error' => $res, 'old' => $_POST, 'title' => 'Aturan Fee']);
        exit;
    }
    header('Location: ' . admin_url('/fee?saved=1'));
    exit;
}

if ($route === '/fee/toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $row = fee_schedule_by_id($id);
    if ($row) {
        $newState = (int)$row['active'] ? 0 : 1;
        db()->prepare('UPDATE fee_schedules SET active=? WHERE id=?')->execute([$newState, $id]);
        audit('FEE_TOGGLE', 'FeeSchedule', $id, $row['channel'] . ' → ' . ($newState ? 'aktif' : 'nonaktif'));
    }
    header('Location: ' . admin_url('/fee'));
    exit;
}

if ($route === '/fee/new') {
    admin_render('fee-form.php', ['row' => null, 'error' => null, 'old' => [], 'title' => 'Aturan Fee Baru']);
    exit;
}

if (preg_match('~^/fee/edit/(\d+)$~', $route, $m)) {
    $row = fee_schedule_by_id((int)$m[1]);
    if (!$row) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Aturan fee tidak ditemukan']);
        exit;
    }
    admin_render('fee-form.php', ['row' => $row, 'error' => null, 'old' => [], 'title' => 'Ubah Fee ' . $row['channel']]);
    exit;
}

if ($route === '/fee/kalkulator') {
    $feeId = (int)($_GET['feeId'] ?? 0);
    $amount = (int)round((float)str_replace(['.', ','], '', (string)($_GET['amount'] ?? '0')));
    $fee = fee_schedule_by_id($feeId);
    $hasil = $fee && $amount > 0 ? fee_calc((int)$fee['feeBps'], (int)$fee['fixedFeeAmount'], $amount) : null;
    admin_render('fee-form.php', ['row' => $fee, 'error' => null, 'old' => [], 'calc' => $hasil, 'calcAmount' => $amount, 'title' => 'Kalkulator Fee — ' . ($fee['channel'] ?? ''), 'kalkulator' => true]);
    exit;
}

if ($route === '/fee') {
    $amts = [];
    foreach (fee_schedules_all() as $fs) {
        $amts[(int)$fs['id']] = fee_calc((int)$fs['feeBps'], (int)$fs['fixedFeeAmount'], 10000000); // contoh Rp10 jt
    }
    admin_render('fee-list.php', ['rows' => fee_schedules_all(), 'contoh' => $amts, 'saved' => isset($_GET['saved']), 'title' => 'Fee Channel Pembayaran']);
    exit;
}

/* ═══════════ DETEKSI ANOMALI (Batch 2) ═══════════ */
if ($route === '/anomali/scan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = anomaly_scan();
    header('Location: ' . admin_url('/anomali?scanned=' . $res['new']));
    exit;
}

if ($route === '/anomali/resolve' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    anomaly_resolve((int)($_POST['id'] ?? 0), (string)($_POST['status'] ?? 'ditinjau'));
    header('Location: ' . admin_url('/anomali'));
    exit;
}

if ($route === '/anomali') {
    $f = ['status' => (string)($_GET['status'] ?? ''), 'sev' => (string)($_GET['sev'] ?? '')];
    $counts = ['terbuka' => 0, 'ditinjau' => 0, 'diabaikan' => 0, 'tinggi' => 0];
    foreach (db()->query('SELECT status, severity, COUNT(*) c FROM anomaly_flags GROUP BY status, severity')->fetchAll() as $r) {
        if (isset($counts[$r['status']])) {
            $counts[$r['status']] += (int)$r['c'];
        }
        if ($r['status'] === 'terbuka' && $r['severity'] === 'tinggi') {
            $counts['tinggi'] += (int)$r['c'];
        }
    }
    admin_render('anomali.php', [
        'data' => anomaly_flags_admin($f, pg()), 'f' => $f, 'counts' => $counts,
        'scanned' => isset($_GET['scanned']) ? (int)$_GET['scanned'] : null,
        'title' => 'Deteksi Anomali',
    ]);
    exit;
}


/* ═══════════ VAULT DOKUMEN (Batch 5) ═══════════ */

if ($route === '/vault/upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $pilgrimId = (int)($_POST['pilgrimId'] ?? 0);
    $res = vault_upload($_FILES['file'] ?? [], $pilgrimId, (string)($_POST['docType'] ?? 'lainnya'), (string)($_POST['title'] ?? ''));
    audit('VAULT_UPLOAD_TRY', 'VaultFile', null, 'Percobaan upload: ' . (is_string($res) ? 'DITOLAK — ' . $res : 'diterima'));
    $msg = $res === true ? 'ok' : rawurlencode((string)$res);
    header('Location: ' . admin_url('/vault?msg=' . $msg));
    exit;
}

if ($route === '/vault/verify' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = vault_verify((int)($_POST['id'] ?? 0), (string)($_POST['status'] ?? 'terverifikasi'));
    header('Location: ' . admin_url('/vault' . ($res === true ? '' : '?msg=' . rawurlencode((string)$res))));
    exit;
}

if ($route === '/vault/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = vault_file_delete((int)($_POST['id'] ?? 0));
    header('Location: ' . admin_url('/vault' . ($res === true ? '' : '?msg=' . rawurlencode((string)$res))));
    exit;
}

if (preg_match('~^/vault/download/(\d+)$~', $route, $__m) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $res = vault_download((int)$__m[1]);
    if ($res !== true) {
        http_response_code(404);
        exit(e((string)$res));
    }
    exit;
}

if ($route === '/vault') {
    $f = [
        'docType'   => (string)($_GET['docType'] ?? ''),
        'status'    => (string)($_GET['status'] ?? ''),
        'q'         => trim((string)($_GET['q'] ?? '')),
        'pilgrimId' => (int)($_GET['pilgrimId'] ?? 0),
    ];
    $pilgrims = db()->query("SELECT id, fullName FROM pilgrims WHERE tenantId=1 ORDER BY fullName ASC LIMIT 200")->fetchAll();
    admin_render('vault.php', [
        'data' => vault_admin($f, pg()), 'f' => $f, 'stats' => vault_stats(),
        'docTypes' => vault_doc_types(), 'pilgrims' => $pilgrims,
        'msg' => isset($_GET['msg']) ? (string)$_GET['msg'] : null,
        'title' => 'Vault Dokumen',
    ]);
    exit;
}

/* ═══════════ PEMBELIAN — PO, GR, FAKTUR & 3-WAY MATCH (Batch 5) ═══════════ */

if ($route === '/pembelian/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $lines = [];
    $descs = (array)($_POST['desc'] ?? []);
    $qtys  = (array)($_POST['qty'] ?? []);
    $units = (array)($_POST['unit'] ?? []);
    $items = (array)($_POST['item'] ?? []);
    $n = max(count($descs), count($qtys), count($units), count($items));
    for ($i = 0; $i < $n; $i++) {
        $lines[] = [
            'description'     => (string)($descs[$i] ?? ''),
            'qty'             => (string)($qtys[$i] ?? ''),
            'unitPriceAmount' => (string)($units[$i] ?? ''),
            'inventoryItemId' => (int)($items[$i] ?? 0),
        ];
    }
    $res = po_create(
        (int)($_POST['supplierId'] ?? 0),
        (string)($_POST['serviceDesc'] ?? ''),
        (string)($_POST['currency'] ?? 'IDR'),
        $lines,
        trim((string)($_POST['promisedAt'] ?? '')) !== '' ? (string)$_POST['promisedAt'] : null,
        (string)($_POST['evidenceNote'] ?? '')
    );
    if (is_array($res)) {
        header('Location: ' . admin_url('/pembelian/' . (int)$res['id'] . '?msg=ok'));
        exit;
    }
    header('Location: ' . admin_url('/pembelian?msg=' . rawurlencode((string)$res)));
    exit;
}

if ($route === '/pembelian/new') {
    $suppliers = db()->query("SELECT id, code, displayName FROM suppliers WHERE tenantId=1 AND status='aktif' ORDER BY code ASC")->fetchAll();
    $items = db()->query("SELECT id, sku, name, unit FROM inventory_items WHERE tenantId=1 ORDER BY sku ASC")->fetchAll();
    admin_render('pembelian-form.php', ['suppliers' => $suppliers, 'items' => $items, 'title' => 'PO Baru Bergaris']);
    exit;
}

if (preg_match('~^/pembelian/(\d+)/gr$~', $route, $__m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $poId = (int)$__m[1];
    $qtyByLine = [];
    foreach ((array)($_POST['grqty'] ?? []) as $lineId => $qty) {
        $qtyByLine[(int)$lineId] = (string)$qty;
    }
    $res = po_gr_create($poId, $qtyByLine, (string)($_POST['receivedAt'] ?? date('Y-m-d')), (string)($_POST['note'] ?? ''));
    header('Location: ' . admin_url('/pembelian/' . $poId . ($res === true ? '?msg=gr_ok' : '?msg=' . rawurlencode((string)$res))));
    exit;
}

if (preg_match('~^/pembelian/(\d+)/invoice$~', $route, $__m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $poId = (int)$__m[1];
    $lines = [];
    $descs = (array)($_POST['desc'] ?? []);
    $qtys  = (array)($_POST['qty'] ?? []);
    $amts  = (array)($_POST['amount'] ?? []);
    $n = max(count($descs), count($qtys), count($amts));
    for ($i = 0; $i < $n; $i++) {
        $lines[] = ['description' => (string)($descs[$i] ?? ''), 'qty' => (string)($qtys[$i] ?? ''), 'amount' => (string)($amts[$i] ?? '')];
    }
    $res = po_invoice_create($poId, (string)($_POST['number'] ?? ''), (string)($_POST['invoiceDate'] ?? date('Y-m-d')), $lines, (string)($_POST['note'] ?? ''));
    header('Location: ' . admin_url('/pembelian/' . $poId . ($res === true ? '?msg=inv_ok' : '?msg=' . rawurlencode((string)$res))));
    exit;
}

if ($route === '/pembelian/invoice/match' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $invId = (int)($_POST['invoiceId'] ?? 0);
    $inv = supplier_invoice_by_id($invId);
    $res = three_way_match($invId);
    $back = '/pembelian';
    if ($inv) {
        $back = '/pembelian/' . (int)$inv['supplierOrderId'] . (is_array($res) ? '?msg=match_ok' : '?msg=' . rawurlencode((string)$res));
    }
    header('Location: ' . admin_url($back));
    exit;
}

if ($route === '/pembelian/invoice/pay' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $invId = (int)($_POST['invoiceId'] ?? 0);
    $inv = supplier_invoice_by_id($invId);
    $amount = (int)round((float)str_replace(['.', ','], '', (string)($_POST['amount'] ?? '0')));
    $res = supplier_payment_create($invId, $amount, (string)($_POST['method'] ?? 'transfer_bca'), (string)($_POST['paidAt'] ?? date('Y-m-d')), (string)($_POST['note'] ?? ''));
    $back = '/pembelian';
    if ($inv) {
        $back = '/pembelian/' . (int)$inv['supplierOrderId'] . ($res === true ? '?msg=pay_ok' : '?msg=' . rawurlencode((string)$res));
    }
    header('Location: ' . admin_url($back));
    exit;
}

if (preg_match('~^/pembelian/(\d+)$~', $route, $__m) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $poId = (int)$__m[1];
    $po = po_by_id($poId);
    if (!$po) {
        header('Location: ' . admin_url('/pembelian'));
        exit;
    }
    $lines = po_lines($poId);
    $grQty = gr_qty_by_order_line($poId);
    admin_render('pembelian-detail.php', [
        'po' => $po, 'lines' => $lines, 'grQty' => $grQty,
        'grs' => po_grs($poId), 'invoices' => po_invoices($poId),
        'msg' => isset($_GET['msg']) ? (string)$_GET['msg'] : null,
        'title' => 'Detail PO ' . $po['number'],
    ]);
    exit;
}

if ($route === '/pembelian') {
    $f = ['status' => (string)($_GET['status'] ?? ''), 'q' => trim((string)($_GET['q'] ?? ''))];
    $stats = procurement_dashboard_stats();
    admin_render('pembelian.php', [
        'data' => po_admin($f, pg()), 'f' => $f, 'stats' => $stats,
        'msg' => isset($_GET['msg']) ? (string)$_GET['msg'] : null,
        'title' => 'Pembelian & Supplier',
    ]);
    exit;
}

/* ═══════════ GUDANG & INVENTORI (Batch 5) ═══════════ */

if ($route === '/gudang/warehouse/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = warehouse_save((int)($_POST['id'] ?? 0), (string)($_POST['code'] ?? ''), (string)($_POST['name'] ?? ''), isset($_POST['active']));
    header('Location: ' . admin_url('/gudang' . ($res === true ? '?msg=wh_ok' : '?msg=' . rawurlencode((string)$res))));
    exit;
}

if ($route === '/gudang/mutasi' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $itemId = (int)($_POST['itemId'] ?? 0);
    $kind = (string)($_POST['kind'] ?? 'KELUAR');
    $qty = (int)round((float)str_replace(['.', ','], '', (string)($_POST['qty'] ?? '0')));
    $whId = (int)($_POST['warehouseId'] ?? 0) ?: null;
    $note = (string)($_POST['note'] ?? '');
    // Mutasi antar gudang: satu tombol → dua jejak (KELUAR dari gudang asal, MASUK ke gudang tujuan)
    if ($kind === 'MUTASI') {
        $whTo = (int)($_POST['warehouseTo'] ?? 0);
        $whFrom = $whId;
        if (!$whFrom || !$whTo || $whFrom === $whTo) {
            header('Location: ' . admin_url('/gudang?msg=' . rawurlencode('Mutasi antar gudang butuh gudang asal dan tujuan yang berbeda.')));
            exit;
        }
        $inv = db()->prepare('SELECT qtyOnHand FROM inventory_items WHERE id=? LIMIT 1');
        $inv->execute([$itemId]);
        $balance = (int)($inv->fetch()['qtyOnHand'] ?? 0);
        if ($qty > $balance) {
            header('Location: ' . admin_url('/gudang?msg=' . rawurlencode('Stok tidak cukup untuk mutasi.')));
            exit;
        }
        $ref = 'TRF-' . date('ymdHis');
        $r1 = stock_move($itemId, 'MUTASI_KELUAR', $qty, $whFrom, 'Mutasi keluar → ' . $note, 'TRANSFER', $ref);
        if ($r1 !== true) {
            header('Location: ' . admin_url('/gudang?msg=' . rawurlencode((string)$r1)));
            exit;
        }
        $r2 = stock_move($itemId, 'MUTASI_MASUK', $qty, $whTo, 'Mutasi masuk — ' . $note, 'TRANSFER', $ref);
        audit('STOCK_TRANSFER', 'StockMovement', $itemId, 'Mutasi ' . $qty . ' pcs gudang#' . $whFrom . ' → gudang#' . $whTo . ' (ref ' . $ref . ')' . ($r2 === true ? '' : ' — MASUK gagal: ' . (string)$r2));
        header('Location: ' . admin_url('/gudang?msg=' . rawurlencode($r2 === true ? 'Mutasi tercatat dua sisi dengan ref ' . $ref : (string)$r2)));
        exit;
    }
    $res = stock_move($itemId, $kind, $qty, $whId, $note);
    audit('STOCK_MOVE', 'StockMovement', $itemId, $kind . ' ' . $qty . ' pcs' . ($res === true ? ' — ' . mb_substr($note, 0, 80) : ' — GAGAL: ' . (string)$res));
    header('Location: ' . admin_url('/gudang' . ($res === true ? '?msg=mv_ok' : '?msg=' . rawurlencode((string)$res))));
    exit;
}

if (preg_match('~^/gudang/opname/(\d+)$~', $route, $__m) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $opn = stock_opname_by_id((int)$__m[1]);
    if (!$opn) {
        header('Location: ' . admin_url('/gudang/opname'));
        exit;
    }
    $lines = stock_opname_lines_of((int)$opn['id']);
    admin_render('opname-detail.php', ['opn' => $opn, 'lines' => $lines, 'title' => 'Opname ' . $opn['number']]);
    exit;
}

if ($route === '/gudang/opname/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $counted = [];
    foreach ((array)($_POST['counted'] ?? []) as $itemId => $qty) {
        $counted[(int)$itemId] = (string)$qty;
    }
    $res = stock_opname_create((int)($_POST['warehouseId'] ?? 0), $counted, (string)($_POST['note'] ?? ''));
    header('Location: ' . admin_url('/gudang/opname' . ($res === true ? '?msg=ok' : '?msg=' . rawurlencode((string)$res))));
    exit;
}

if ($route === '/gudang/opname') {
    $data = stock_opnames_admin([], pg());
    admin_render('opname.php', [
        'data' => $data,
        'warehouses' => warehouses_all(true),
        'items' => db()->query("SELECT id, sku, name, unit, qtyOnHand FROM inventory_items WHERE tenantId=1 ORDER BY sku ASC")->fetchAll(),
        'msg' => isset($_GET['msg']) ? (string)$_GET['msg'] : null,
        'title' => 'Stock Opname',
    ]);
    exit;
}

if ($route === '/gudang') {
    $f = ['q' => trim((string)($_GET['q'] ?? '')), 'low' => isset($_GET['low'])];
    $stats = procurement_dashboard_stats();
    $itemId = (int)($_GET['item'] ?? 0);
    admin_render('gudang.php', [
        'data' => inventory_admin($f, pg()), 'f' => $f, 'stats' => $stats,
        'warehouses' => warehouses_all(),
        'movements' => stock_movements_admin(50),
        'itemMoves' => $itemId > 0 ? stock_movements_of($itemId, 20) : [],
        'itemId' => $itemId,
        'msg' => isset($_GET['msg']) ? (string)$_GET['msg'] : null,
        'title' => 'Gudang & Inventori',
    ]);
    exit;
}

/* ═══════════ AGEN ═══════════ */
if ($route === '/agen') {
    $f = ['q' => trim((string)($_GET['q'] ?? ''))];
    admin_render('agen-list.php', ['data' => agents_admin($f, pg()), 'f' => $f, 'title' => 'Agen & Mitra']);
    exit;
}

if ($route === '/agen/new' || str_starts_with($route, '/agen/edit/')) {
    $id = str_starts_with($route, '/agen/edit/') ? (int)substr($route, 11) : 0;
    $row = $id ? agent_by_id($id) : null;
    admin_render('agen-form.php', ['row' => $row, 'title' => $id ? 'Ubah Agen' : 'Agen Baru']);
    exit;
}

if ($route === '/agen/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $now = date('Y-m-d H:i:s');
    $d = [
        'code' => trim((string)($_POST['code'] ?? 'AG-' . random_int(100, 999))),
        'displayName' => trim((string)($_POST['displayName'] ?? '')),
        'phone' => trim((string)($_POST['phone'] ?? '')),
        'commissionMode' => (string)($_POST['commissionMode'] ?? 'rate_bps'),
        'commissionRateBps' => (int)($_POST['commissionRateBps'] ?? 0),
        'commissionFixedAmount' => (int)round((float)str_replace(['.', ','], '', (string)($_POST['commissionFixedAmount'] ?? '0'))),
        'annualTargetAmount' => (int)round((float)str_replace(['.', ','], '', (string)($_POST['annualTargetAmount'] ?? '0'))),
        'taxBps' => (int)($_POST['taxBps'] ?? 200),
        'status' => (string)($_POST['status'] ?? 'aktif'),
        'npwp' => trim((string)($_POST['npwp'] ?? '')),
    ];
    if ($id) {
        db()->prepare("UPDATE agents SET code=?, displayName=?, phone=?, commissionMode=?, commissionRateBps=?, commissionFixedAmount=?, annualTargetAmount=?, taxBps=?, status=?, npwp=?, updatedAt=? WHERE id=?")
            ->execute([$d['code'], $d['displayName'], $d['phone'], $d['commissionMode'], $d['commissionRateBps'], $d['commissionFixedAmount'], $d['annualTargetAmount'], $d['taxBps'], $d['status'], $d['npwp'], $now, $id]);
        audit('AGEN_UPDATE', 'Agent', $id, $d['displayName']);
    } else {
        db()->prepare(
            "INSERT INTO agents (publicId, tenantId, code, displayName, phone, commissionMode, commissionRateBps, commissionFixedAmount, annualTargetAmount, taxBps, status, npwp, createdAt, updatedAt)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        )->execute([public_id(), 1, $d['code'], $d['displayName'], $d['phone'], $d['commissionMode'], $d['commissionRateBps'], $d['commissionFixedAmount'], $d['annualTargetAmount'], $d['taxBps'], $d['status'], $d['npwp'], $now, $now]);
        $id = (int)db()->query('SELECT MAX(id) i FROM agents')->fetch()['i'];
        audit('AGEN_CREATE', 'Agent', $id, $d['displayName']);
    }
    header('Location: ' . admin_url('/agen'));
    exit;
}

/* ═══════════ KOMISI ═══════════ */
if ($route === '/komisi') {
    $f = ['status' => (string)($_GET['status'] ?? '')];
    admin_render('komisi-list.php', ['data' => commissions_admin($f, pg()), 'f' => $f, 'title' => 'Komisi Agen']);
    exit;
}

if ($route === '/komisi/pay' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    db()->prepare("UPDATE commissions SET status='paid', paidAt=?, updatedAt=? WHERE id=? AND status='accrued'")->execute([date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $id]);
    audit('KOMISI_PAID', 'Commission', $id, 'Komisi ditandai dibayar');
    header('Location: ' . admin_url('/komisi'));
    exit;
}

/* ═══════════ AUDIT TRAIL ═══════════ */
if ($route === '/audit') {
    admin_render('audit.php', ['data' => audit_events_admin(pg()), 'chain' => audit_verify_chain(), 'title' => 'Audit Trail']);
    exit;
}

/* ═══════════ PENGGUNA ═══════════ */
if ($route === '/pengguna') {
    $rows = db()->query("SELECT id, publicId, name, email, role, mfaEnabled, passwordUpdatedAt, createdAt FROM users ORDER BY id ASC")->fetchAll();
    admin_render('pengguna-list.php', ['rows' => $rows, 'title' => 'Pengguna']);
    exit;
}

if ($route === '/pengguna/new' || str_starts_with($route, '/pengguna/edit/')) {
    $id = str_starts_with($route, '/pengguna/edit/') ? (int)substr($route, 15) : 0;
    $row = $id ? db()->query("SELECT id, name, email, role FROM users WHERE id=" . $id)->fetch() : null;
    admin_render('pengguna-form.php', ['row' => $row, 'title' => $id ? 'Ubah Pengguna' : 'Pengguna Baru']);
    exit;
}

if ($route === '/pengguna/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $now = date('Y-m-d H:i:s');
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $role = (string)($_POST['role'] ?? 'SALES');
    $pass = (string)($_POST['pass'] ?? '');
    if ($id) {
        if ($pass !== '') {
            db()->prepare("UPDATE users SET name=?, email=?, role=?, passwordHash=?, passwordAlgo='bcrypt', passwordUpdatedAt=?, mustChangePassword=0, updatedAt=? WHERE id=?")
                ->execute([$name, $email, $role, password_hash($pass, PASSWORD_DEFAULT), $now, $now, $id]);
        } else {
            db()->prepare("UPDATE users SET name=?, email=?, role=?, updatedAt=? WHERE id=?")->execute([$name, $email, $role, $now, $id]);
        }
        audit('USER_UPDATE', 'User', $id, $email . ' (' . $role . ')' . ($pass !== '' ? ' — reset sandi' : ''));
    } else {
        if ($pass === '') {
            $pass = 'MHUTU-' . bin2hex(random_bytes(5));
        }
        db()->prepare(
            "INSERT INTO users (publicId, name, email, role, tenantId, passwordHash, passwordSalt, passwordAlgo, passwordUpdatedAt, mustChangePassword, mfaSecretEncrypted, mfaEnabled, mfaConfirmedAt, mfaLastStepUsed, mfaLastCodeUsed, createdAt, updatedAt)
             VALUES (?,?,?,?,1,?,NULL,'bcrypt',?,0,NULL,0,NULL,NULL,NULL,?,?)"
        )->execute([public_id(), $name, $email, $role, password_hash($pass, PASSWORD_DEFAULT), $now, $now, $now]);
        $id = (int)db()->query('SELECT MAX(id) i FROM users')->fetch()['i'];
        audit('USER_CREATE', 'User', $id, $email . ' (' . $role . ')');
    }
    header('Location: ' . admin_url('/pengguna'));
    exit;
}

/* ═══════════ PENGATURAN ═══════════ */
if ($route === '/pengaturan') {
    $saved = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_guard();
        $allowed = [
            'site_name', 'site_long', 'tagline_id', 'tagline_en', 'tagline_ar', 'phone', 'wa_number', 'email', 'address',
            'instagram', 'facebook', 'tiktok', 'youtube', 'ga4_id', 'gsc_verification', 'api_key',
            'stat_pilgrims', 'stat_agents', 'stat_packages', 'default_lang', 'maintenance', 'audit_chain_on', 'portal_public_on',
            'portal_otp_channel', 'wa_gateway_url',
        ];
        foreach ($allowed as $k) {
            if (isset($_POST[$k])) {
                save_setting($k, trim((string)$_POST[$k]));
            }
        }
        audit('SETTINGS_SAVE', 'Tenant', 1, 'Pengaturan diperbarui');
        $saved = true;
    }
    admin_render('pengaturan.php', [
        'saved' => $saved, 'mailSaved' => false, 'mailResult' => null, 'mailError' => null, 'mailTestTo' => '', 'canMail' => mail_can_configure($me),
        'mailStatus' => mail_status(), 'mailLog' => mail_log_recent(12), 'title' => 'Pengaturan',
    ]);
    exit;
}

/* ═══════════ PENGATURAN EMAIL (v3.5.0) — form terpisah, hanya DIREKTUR ═══════════ */
if (str_starts_with($route, '/pengaturan/email') && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    if (!mail_can_configure($me)) {
        audit('MAIL_SETTINGS_DENY', 'Tenant', 1, 'Role ' . (string)$me['role'] . ' mencoba mengubah/menguji pengaturan email');
        http_response_code(403);
        exit('Hanya DIREKTUR yang boleh mengubah atau menguji pengaturan email.');
    }
    $vars = [
        'saved' => false, 'mailSaved' => false, 'mailResult' => null, 'mailError' => null, 'mailTestTo' => '',
        'canMail' => true, // hanya DIREKTUR yang sampai ke sini
        'mailStatus' => null, 'mailLog' => [],
    ];
    // $vars DIBERIKAN sebagai argumen: closure use ($vars) menangkap nilainya saat didefinisikan,
    // sehingga hasil yang diisi belakangan ($mailSaved, $mailResult, …) tak akan terlihat.
    $render = static function (array $vars): void {
        $vars['mailStatus'] = mail_status();
        $vars['mailLog'] = mail_log_recent(12);
        admin_render('pengaturan.php', array_merge($vars, ['title' => 'Pengaturan']));
    };

    if ($route === '/pengaturan/email') {
        // nilai divalidasi satu per satu; yang tak valid dilewati (tak pernah menyimpan sampah)
        $errors = [];
        $mode = (string)($_POST['mail_mode'] ?? '');
        if (in_array($mode, ['spool', 'smtp', 'off'], true)) {
            save_setting('mail_mode', $mode);
        } else {
            $errors[] = 'mode';
        }
        $host = mail_one_line((string)($_POST['smtp_host'] ?? ''));
        if ($host === '' || preg_match('/^[A-Za-z0-9.\-\[\]:]+$/', $host) === 1) {
            save_setting('smtp_host', $host);
        } else {
            $errors[] = 'host SMTP';
        }
        $port = (string)($_POST['smtp_port'] ?? '');
        if ($port === '' || (ctype_digit($port) && (int)$port > 0 && (int)$port < 65536)) {
            save_setting('smtp_port', $port);
        } else {
            $errors[] = 'port';
        }
        $secure = (string)($_POST['smtp_secure'] ?? '');
        if (in_array($secure, ['tls', 'ssl', 'none'], true)) {
            save_setting('smtp_secure', $secure);
        } else {
            $errors[] = 'keamanan';
        }
        save_setting('smtp_user', mail_one_line((string)($_POST['smtp_user'] ?? '')));
        $pass = (string)($_POST['smtp_pass'] ?? '');
        if (trim($pass) !== '' && !str_starts_with($pass, '•')) { // field kosong / placeholder = sandi tak diubah
            save_setting('smtp_pass', $pass);
        }
        $from = mail_one_line((string)($_POST['mail_from'] ?? ''));
        if ($from === '' || filter_var($from, FILTER_VALIDATE_EMAIL) !== false) {
            save_setting('mail_from', $from);
        } else {
            $errors[] = 'alamat pengirim';
        }
        save_setting('mail_from_name', mb_substr(mail_one_line((string)($_POST['mail_from_name'] ?? '')), 0, 190));
        settings_reset();
        audit('MAIL_SETTINGS_SAVE', 'Tenant', 1, 'Pengaturan email diperbarui (mode ' . mail_mode() . ')' . ($errors !== [] ? ' — dilewati: ' . implode(', ', $errors) : ''));
        $vars['mailSaved'] = true;
        if ($errors !== []) {
            $vars['mailError'] = 'Sebagian isian dilewati karena tak valid: ' . implode(', ', $errors) . '.';
        }
        $render($vars);
        exit;
    }

    if ($route === '/pengaturan/email-uji') {
        // Kirim email uji — ke alamat yang diketik admin; hasilnya (suatu mode apa pun) tercatat di log
        $to = mail_one_line((string)($_POST['to'] ?? ''));
        $vars['mailTestTo'] = $to;
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $vars['mailError'] = 'Alamat email uji tak valid.';
        } else {
            $tpl = mail_test_template((string)setting('site_name'));
            $vars['mailResult'] = mail_send($to, $tpl['subject'], $tpl['html'], $tpl['text'], ['relatedType' => 'Test']);
        }
        $render($vars);
        exit;
    }
}

/* ═══════════ TAMPILAN & TEMA (v3.3.0) ═══════════
   Pilih tema panel: pribadi (sesi login) atau default sistem (role DIREKTUR).
   Pratinjau ?theme=<id> ditangani theme_active() (whitelist, hanya sesi). */
if ($route === '/tema') {
    admin_render('tema.php', [
        'themes' => theme_list(),
        'active' => theme_active(),
        'default' => theme_default(),
        'personal' => theme_is_personal(),
        'can_default' => theme_can_set_default($me),
        'saved' => isset($_GET['saved']),
        'title' => 'Tampilan & Tema',
    ]);
    exit;
}

if ($route === '/tema/pilih' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (string)($_POST['theme'] ?? '');
    $scope = (string)($_POST['scope'] ?? 'me');
    if (!theme_valid($id)) {
        http_response_code(422);
        exit('Tema tidak dikenal.');
    }
    if ($scope === 'all') {
        if (!theme_can_set_default($me)) {
            audit('THEME_DENY', 'Tenant', 1, 'Role ' . $me['role'] . ' mencoba mengubah tema default');
            http_response_code(403);
            exit('Hanya DIREKTUR yang boleh mengubah tema default untuk semua admin.');
        }
        theme_set_default($id);
        theme_clear_personal(); // admin ini ikut melihat default baru
        audit('THEME_DEFAULT', 'Tenant', 1, 'Tema admin default: ' . $id);
    } else {
        theme_set_personal($id);
        audit('THEME_PERSONAL', 'User', (int)$_SESSION['admin_id'], 'Tema admin pribadi: ' . $id);
    }
    header('Location: ' . admin_url('/tema?saved=1'));
    exit;
}

if ($route === '/tema/reset' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    theme_clear_personal();
    audit('THEME_RESET', 'User', (int)$_SESSION['admin_id'], 'Kembali ke tema default sistem');
    header('Location: ' . admin_url('/tema?saved=1'));
    exit;
}

/* ═══════════ LAPORAN ═══════════ */
if ($route === '/laporan') {
    admin_render('laporan.php', ['fin' => finance_summary(), 'stats' => admin_stats(), 'title' => 'Laporan']);
    exit;
}

/* ═══════════ LOGS ═══════════ */
if ($route === '/logs') {
    admin_render('logs.php', ['logs' => app_logs_tail(120), 'title' => 'Log Sistem']);
    exit;
}

/* ═══════════ ROOMING, BUS & BAGASI (Batch 3 — v2.0.0) ═══════════ */

/* Rooming: matriks penugasan kamar per kloter */
if (preg_match('~^/operasional/rooming/(\\d+)$~', $route, $__m)) {
    $depId = (int)$__m[1];
    $dep = departure_by_id($depId);
    if (!$dep) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    admin_render('operasional-rooming.php', [
        'dep' => $dep,
        'matrix' => rooming_matrix($depId),
        'conflicts' => room_conflicts($depId),
        'title' => 'Rooming — ' . $dep['code'],
    ]);
    exit;
}

if ($route === '/operasional/rooming/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    if (!departure_by_id($depId)) {
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    $rooms = (array)($_POST['room'] ?? []);
    $res = rooming_save($depId, $rooms);
    header('Location: ' . admin_url('/operasional/rooming/' . $depId . '?saved=' . $res['ok'] . ($res['fail'] ? '&err=' . $res['fail'] . ' baris ditolak' : '')));
    exit;
}

/* Bus: armada + seat map */
if (preg_match('~^/operasional/bus/(\\d+)$~', $route, $__m)) {
    $depId = (int)$__m[1];
    $dep = departure_by_id($depId);
    if (!$dep) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    admin_render('operasional-bus.php', [
        'dep' => $dep,
        'matrix' => rooming_matrix($depId),
        'fleet' => bus_fleet_of($depId),
        'conflicts' => bus_conflicts($depId),
        'title' => 'Bus & Kursi — ' . $dep['code'],
    ]);
    exit;
}

if ($route === '/operasional/bus/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    if (!departure_by_id($depId)) {
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    $fleetRes = bus_fleet_save($depId, (array)($_POST['fleet'] ?? []));
    $seatRes = bus_seats_save($depId, (array)($_POST['seat'] ?? []));
    $err = $seatRes['fail'] ? ($fleetRes['ok'] . ' armada tersimpan, ' . $seatRes['fail'] . ' kursi ditolak: ' . implode('; ', array_slice($seatRes['notes'], 0, 3))) : '';
    header('Location: ' . admin_url('/operasional/bus/' . $depId . '?saved=' . ($fleetRes['ok'] + $seatRes['ok']) . ($err ? '&err=' . rawurlencode($err) : '')));
    exit;
}

/* Bagasi: tag QR + scan */
if (str_starts_with($route, '/operasional/bagasi/cetak/')) {
    $depId = (int)substr($route, strlen('/operasional/bagasi/cetak/'));
    $dep = departure_by_id($depId);
    if (!$dep) {
        http_response_code(404);
        exit('Kloter tidak ditemukan');
    }
    require __DIR__ . '/views/operasional-bagasi-cetak.php';
    exit;
}
if (preg_match('~^/operasional/bagasi/(\\d+)$~', $route, $__m)) {
    $depId = (int)$__m[1];
    $dep = departure_by_id($depId);
    if (!$dep) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Kloter tidak ditemukan']);
        exit;
    }
    admin_render('operasional-bagasi.php', [
        'dep' => $dep,
        'tags' => bag_tags_of($depId),
        'stats' => bag_stats($depId),
        'hasil' => bag_last_scan_result(),
        'title' => 'Bagasi QR — ' . $dep['code'],
    ]);
    exit;
}

if ($route === '/operasional/bagasi/generate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    $res = bag_tags_generate($depId);
    header('Location: ' . admin_url('/operasional/bagasi/' . $depId . '?generated=' . $res['made']));
    exit;
}

if ($route === '/operasional/bagasi/scan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $depId = (int)($_POST['depId'] ?? 0);
    $code = trim((string)($_POST['code'] ?? ''));
    $kind = (string)($_POST['kind'] ?? 'in');
    $note = trim((string)($_POST['note'] ?? ''));
    $res = bag_scan_add($code, $kind, $note);
    bag_set_last_scan_result($code, $kind, $res);
    header('Location: ' . admin_url('/operasional/bagasi/' . $depId . ($res === true ? '?scanned=' . rawurlencode($code) : '?err=' . rawurlencode((string)$res))));
    exit;
}

/* ═══════════ KOMISI TIERED & PERMINTAAN STRUKTUR (Batch 4 — v3.0.0) ═══════════ */

/* Tier komisi */
if ($route === '/komisi/tier') {
    admin_render('komisi-tier.php', ['rows' => commission_tiers_all(), 'saved' => isset($_GET['saved']), 'title' => 'Komisi Tier (Kumulatif Tahunan)']);
    exit;
}

if ($route === '/komisi/tier/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $id = (int)($_POST['id'] ?? 0);
    $name = trim((string)($_POST['name'] ?? ''));
    $minBasis = (int)round((float)str_replace(['.', ','], '', (string)($_POST['minBasisAmount'] ?? '0')));
    $rateBps = (int)($_POST['rateBps'] ?? 0);
    $active = isset($_POST['active']) ? 1 : 0;
    if ($name === '' || $rateBps <= 0 || $rateBps > 5000) {
        header('Location: ' . admin_url('/komisi/tier?err=' . rawurlencode('Nama wajib & rateBps harus 1–5000.')));
        exit;
    }
    if ($id) {
        db()->prepare('UPDATE commission_tiers SET name=?, minBasisAmount=?, rateBps=?, active=? WHERE id=?')
            ->execute([$name, $minBasis, $rateBps, $active, $id]);
        audit('TIER_UPDATE', 'CommissionTier', $id, $name . ' — min ' . money($minBasis) . ' — ' . ($rateBps / 100) . '%');
    } else {
        $dup = db()->prepare('SELECT COUNT(*) c FROM commission_tiers WHERE name=?');
        $dup->execute([$name]);
        if ((int)$dup->fetch()['c'] > 0) {
            header('Location: ' . admin_url('/komisi/tier?err=' . rawurlencode('Nama tier sudah dipakai.')));
            exit;
        }
        db()->prepare('INSERT INTO commission_tiers (tenantId, agentId, name, minBasisAmount, rateBps, active) VALUES (1,NULL,?,?,?,?)')
            ->execute([$name, $minBasis, $rateBps, $active]);
        $id = (int)db()->query('SELECT MAX(id) i FROM commission_tiers')->fetch()['i'];
        audit('TIER_CREATE', 'CommissionTier', $id, $name . ' — min ' . money($minBasis) . ' — ' . ($rateBps / 100) . '%');
    }
    header('Location: ' . admin_url('/komisi/tier?saved=1'));
    exit;
}

/* Permintaan perubahan struktur (approval 2 level) */
if ($route === '/komisi/permintaan') {
    $f = ['status' => (string)($_GET['status'] ?? '')];
    admin_render('komisi-permintaan.php', [
        'data' => change_requests_admin($f, pg()), 'f' => $f,
        'err' => $_GET['err'] ?? null, 'saved' => isset($_GET['saved']),
        'title' => 'Permintaan Perubahan Komisi (Approval 2 Level)',
    ]);
    exit;
}

if ($route === '/komisi/permintaan/l1' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = cr_approve_level1((int)($_POST['id'] ?? 0));
    header('Location: ' . admin_url('/komisi/permintaan' . ($res === true ? '?saved=1' : '?err=' . rawurlencode((string)$res))));
    exit;
}

if ($route === '/komisi/permintaan/l2' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = cr_approve_level2((int)($_POST['id'] ?? 0));
    header('Location: ' . admin_url('/komisi/permintaan' . ($res === true ? '?saved=1' : '?err=' . rawurlencode((string)$res))));
    exit;
}

if ($route === '/komisi/permintaan/reject' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $res = cr_reject((int)($_POST['id'] ?? 0), trim((string)($_POST['reason'] ?? '')));
    header('Location: ' . admin_url('/komisi/permintaan' . ($res === true ? '?saved=1' : '?err=' . rawurlencode((string)$res))));
    exit;
}

/* Downline agen + usulan perubahan */
if (preg_match('~^/agen/downline/(\d+)$~', $route, $__m)) {
    $agentId = (int)$__m[1];
    $ag = agent_by_id($agentId);
    if (!$ag) {
        http_response_code(404);
        admin_render('403.php', ['title' => 'Agen tidak ditemukan']);
        exit;
    }
    admin_render('agen-downline.php', [
        'ag' => $ag, 'tree' => downline_tree($agentId), 'structures' => structures_of($agentId),
        'dash' => agent_dashboard_data($agentId),
        'agentsAll' => db()->prepare("SELECT id, code, displayName FROM agents WHERE status='aktif' AND id<>" . (int)$agentId . " ORDER BY code")->fetchAll(),
        'err' => $_GET['err'] ?? null, 'saved' => isset($_GET['saved']),
        'title' => 'Struktur Downline — ' . $ag['displayName'],
    ]);
    exit;
}

if ($route === '/agen/struktur/usulkan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $downlineId = (int)($_POST['downlineAgentId'] ?? 0);
    $res = cr_create(
        $downlineId,
        (string)($_POST['action'] ?? 'change_bps'),
        (int)($_POST['proposedBps'] ?? 0),
        (int)($_POST['proposedLevel'] ?? 1),
        trim((string)($_POST['reason'] ?? ''))
    );
    header('Location: ' . admin_url('/agen/downline/' . $downlineId . ($res === true ? '?saved=1' : '?err=' . rawurlencode((string)$res))));
    exit;
}

/* SPT Masa PPh 23 */
if ($route === '/laporan/spt-pph23/export') {
    $y = (int)($_GET['tahun'] ?? date('Y'));
    audit('SPT_EXPORT', 'Commission', null, 'Rekap SPT PPh 23 tahun ' . $y . ' diekspor');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="spt-pph23-' . $y . '.csv"');
    echo spt_pph23_csv($y);
    exit;
}

if ($route === '/laporan/spt-pph23') {
    $y = (int)($_GET['tahun'] ?? date('Y'));
    admin_render('laporan-spt.php', [
        'tahun' => $y, 'rows' => spt_pph23_rows($y),
        'title' => 'SPT Masa PPh 23 — ' . $y,
    ]);
    exit;
}

/* ---------- Portal Jamaah — monitor OTP (Batch 6) ---------- */
if ($route === '/portal-log') {
    $otps = [];
    try {
        $rows = db()->query(
            "SELECT id, phone, bookingCode, channel, attempts, consumedAt, expiresAt, createdAt
             FROM portal_otps ORDER BY id DESC LIMIT 50"
        )->fetchAll();
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $r) {
            $r['state'] = $r['consumedAt'] !== null ? 'dipakai' : ((string)$r['expiresAt'] > $now ? 'aktif' : 'kedaluwarsa');
            $otps[] = $r;
        }
    } catch (Throwable) {
    }
    $audits = [];
    try {
        $audits = db()->query(
            "SELECT actorName, actorRole, actionCode, summary, occurredAt FROM audit_events
             WHERE substr(actionCode, 1, 7) = 'PORTAL_' ORDER BY id DESC LIMIT 15"
        )->fetchAll();
    } catch (Throwable) {
    }
    admin_render('portal-log', [
        'stats' => portal_dashboard_stats(), 'otps' => $otps, 'audits' => $audits,
        'title' => 'Portal Jamaah (OTP)',
    ]);
    exit;
}

/* ---------- 404 admin ---------- */
http_response_code(404);
admin_render('403.php', ['title' => 'Halaman admin tidak ditemukan']);
