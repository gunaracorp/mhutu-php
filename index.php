<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  MHUTU — Front Controller Storefront
 * ═══════════════════════════════════════════════════════════════
 * Semua request lewat sini. Router mendukung:
 *   1. Pretty URL   : /paket/umroh-9-hari-comfort      (mod_rewrite via .htaccess)
 *   2. PATH_INFO    : /index.php/paket/umroh-...       (tanpa mod_rewrite)
 *   3. Query param  : /index.php?r=/paket/umroh-...    (fallback terakhir)
 */

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

/* ---------- Jalankan installer bila belum terpasang ---------- */
if ((cfg()['installed'] ?? false) !== true && basename($_SERVER['SCRIPT_NAME']) !== 'install.php') {
    header('Location: /install.php');
    exit;
}

/* ---------- Maintenance mode ---------- */
if (setting('maintenance') === '1' && !admin_logged_in()) {
    http_response_code(503);
    require __DIR__ . '/views/maintenance.php';
    exit;
}

/* ---------- Route path parsing ---------- */

function route_path(): string
{
    if (isset($_GET['r'])) {
        return '/' . trim((string)$_GET['r'], '/');
    }
    $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    // buang /index.php prefix (mode PATH_INFO)
    $uri = preg_replace('~^/index\.php(?=/|$)~', '', $uri) ?? $uri;
    return '/' . trim($uri, '/');
}

$path = route_path();
$GLOBALS['__route_path'] = $path;

/* ---------- Bridge panel admin ----------
   Apache: .htaccess mengarahkan /admin/* ke admin/index.php.
   Bridge ini menjamin /admin tetap hidup di nginx, PHP built-in server,
   dan mode force_no_rewrite (/index.php/admin/...). */
if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    $_SERVER['MHUTU_ADMIN_BRIDGE'] = '1';
    $_SERVER['MHUTU_ADMIN_PATH'] = '/' . trim(substr($path, 6), '/');
    chdir(__DIR__ . '/admin');
    require __DIR__ . '/admin/index.php';
    exit;
}

/* ---------- Bridge API ---------- */
if ($path === '/api' || str_starts_with($path, '/api/')) {
    $_SERVER['MHUTU_API_PATH'] = '/' . trim(substr($path, 4), '/');
    require __DIR__ . '/api/index.php';
    exit;
}

/* ---------- View renderer ---------- */

function render(string $view, array $vars = [], string $layout = 'layout'): void
{
    $view = preg_replace('~\.php$~', '', $view); // terima 'home' atau 'home.php'
    extract($vars, EXTR_SKIP);
    if ($layout === '') {
        // Halaman mandiri (mis. boarding pass cetak) — tanpa layout storefront
        require __DIR__ . '/views/' . $view . '.php';
        return;
    }
    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/views/' . $layout . '.php';
}

/* ---------- Router storefront ---------- */

switch (true) {
    case $path === '/' || $path === '/home':
        render('home.php', [
            'meta' => [
                'title' => setting('site_name') . ' — ' . t('hero_title'),
                'desc'  => setting('meta_default_id'),
            ],
            'packages' => packages_public(4),
        ]);
        break;

    case $path === '/paket':
        render('paket.php', [
            'meta' => ['title' => 'Paket Umrah & Haji — ' . setting('site_name'), 'desc' => 'Daftar paket perjalanan ibadah'],
            'packages' => packages_public(24),
        ]);
        break;

    case str_starts_with($path, '/paket/') && $path !== '/paket/':
        $slug = trim(substr($path, 7), '/');
        $pkg = package_by_slug($slug);
        if (!$pkg) {
            http_response_code(404);
            render('404.php', ['meta' => ['title' => 'Halaman tidak ditemukan']]);
            break;
        }
        render('paket-detail.php', [
            'meta' => ['title' => tf($pkg, 'name') . ' — ' . setting('site_name'), 'desc' => excerpt_of(tf($pkg, 'description'), 150)],
            'pkg' => $pkg,
            'departures' => departures_open((int)$pkg['id']),
        ]);
        break;

    /* ---------- Portal Jamaah OTP (Batch 6) ---------- */

    case $path === '/portal':
        render('portal.php', [
            'meta' => ['title' => 'Portal Jamaah — ' . setting('site_name'), 'desc' => 'Masuk dengan kode booking & OTP: status dokumen, tagihan, itinerary, rooming, bagasi, QR boarding'],
            'err'  => match ($_GET['err'] ?? '') {
                'sesi'  => 'Sesi portal Anda sudah berakhir. Silakan masuk kembali.',
                'input' => 'Lengkapi kode booking dan nomor telepon (minimal 8 digit).',
                'booking' => 'Kode booking tidak ditemukan atau sudah dibatalkan.',
                'phone' => 'Nomor telepon tidak cocok dengan jamaah mana pun di booking tersebut.',
                'limit' => 'Batas 5 permintaan OTP per jam terlewati. Coba lagi nanti atau hubungi kami via WhatsApp.',
                'wa_gagal' => 'Gagal mengirim OTP via WhatsApp. Coba lagi atau hubungi kami.',
                'kedaluwarsa' => 'Kode OTP kedaluwarsa. Minta kode baru.',
                'terkunci' => 'OTP dikunci setelah 5 kali salah. Minta kode baru.',
                'salah' => 'Kode OTP salah.',
                default => null,
            },
            'channel' => portal_channel(),
        ]);
        break;

    case $path === '/portal/otp' && $_SERVER['REQUEST_METHOD'] === 'POST':
        csrf_guard();
        $res = portal_otp_request((string)($_POST['code'] ?? ''), (string)($_POST['phone'] ?? ''));
        header('Location: ' . u($res['ok'] ? '/portal/verify' : '/portal?err=' . $res['error']));
        exit;

    case $path === '/portal/verify' && $_SERVER['REQUEST_METHOD'] === 'GET':
        if (portal_logged_in()) {
            header('Location: ' . u('/portal/status'));
            exit;
        }
        $ctx = $_SESSION['portal_otp_ctx'] ?? null;
        if (!is_array($ctx) || (int)($ctx['exp'] ?? 0) < time()) {
            header('Location: ' . u('/portal?err=sesi'));
            exit;
        }
        $demo = null;
        if (($_SESSION['portal_demo_exp'] ?? 0) > time() && !empty($_SESSION['portal_demo_code'])) {
            $demo = (string)$_SESSION['portal_demo_code']; // mode demo: kode tampil sekali
            unset($_SESSION['portal_demo_code'], $_SESSION['portal_demo_exp']);
        }
        render('portal-verify.php', [
            'meta' => ['title' => 'Verifikasi OTP — Portal Jamaah — ' . setting('site_name'), 'desc' => 'Masukkan 6 digit kode OTP'],
            'ctx' => $ctx, 'demo' => $demo,
            'err' => match ($_GET['err'] ?? '') {
                'salah' => 'Kode OTP salah. ' . ((int)($_GET['sisa'] ?? 5)) . ' kesempatan tersisa sebelum kode dikunci.',
                'terkunci' => 'OTP dikunci setelah 5 kali salah. Minta kode baru.',
                'kedaluwarsa' => 'Kode OTP kedaluwarsa. Minta kode baru.',
                default => null,
            },
        ]);
        break;

    case $path === '/portal/verify' && $_SERVER['REQUEST_METHOD'] === 'POST':
        csrf_guard();
        $ctx = $_SESSION['portal_otp_ctx'] ?? null;
        if (!is_array($ctx) || (int)($ctx['exp'] ?? 0) < time()) {
            header('Location: ' . u('/portal?err=sesi'));
            exit;
        }
        $res = portal_otp_verify((string)$ctx['code'], (string)$ctx['phone'], (string)($_POST['otp'] ?? ''));
        if ($res['ok']) {
            unset($_SESSION['portal_otp_ctx']);
            header('Location: ' . u('/portal/status'));
        } else {
            $loc = '/portal/verify';
            if ($res['error'] === 'salah') {
                $loc .= '?err=salah&sisa=' . (int)($res['sisa'] ?? 0);
            } else {
                $loc .= '?err=' . $res['error'];
            }
            header('Location: ' . u($loc));
        }
        exit;

    case $path === '/portal/status':
        portal_require();
        render('portal-status.php', [
            'meta' => ['title' => 'Status Perjalanan — Portal Jamaah — ' . setting('site_name'), 'desc' => 'Status lengkap perjalanan ibadah Anda'],
            'pack' => portal_pack((int)$_SESSION['portal']['bookingId']),
        ]);
        break;

    case $path === '/portal/boarding':
        portal_require();
        render('portal-boarding.php', [
            'pack' => portal_pack((int)$_SESSION['portal']['bookingId']),
        ], '');
        break;

    case $path === '/portal/logout':
        portal_logout();
        header('Location: ' . u('/portal?keluar=1'));
        exit;

    case $path === '/kontak':
        $sent = false;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_guard();
            if (contact_rate_exceeded()) {
                $error = 'Terlalu banyak pesan. Tunggu beberapa menit.';
            } else {
                contact_rate_hit();
                db()->prepare(
                    "INSERT INTO contact_messages (tenantId, name, email, phone, subject, message, status, createdAt)
                     VALUES (1,?,?,?,?,?,?,?)"
                )->execute([
                    trim((string)($_POST['name'] ?? '')), trim((string)($_POST['email'] ?? '')),
                    trim((string)($_POST['phone'] ?? '')), trim((string)($_POST['subject'] ?? '')),
                    trim((string)($_POST['message'] ?? '')), 'baru', date('Y-m-d H:i:s'),
                ]);
                audit('CONTACT_MESSAGE', 'ContactMessage', null, 'Pesan dari ' . ($_POST['name'] ?? 'anon'));
                $sent = true;
            }
        }
        render('kontak.php', ['meta' => ['title' => 'Kontak — ' . setting('site_name')], 'sent' => $sent, 'error' => $error ?? null]);
        break;

    case $path === '/tentang':
        render('tentang.php', ['meta' => ['title' => 'Tentang Kami — ' . setting('site_name')]]);
        break;

    case $path === '/faq':
        render('faq.php', [
            'meta' => ['title' => 'FAQ — ' . setting('site_name')],
            'faqs' => all_faqs(),
        ]);
        break;

    default:
        http_response_code(404);
        render('404.php', ['meta' => ['title' => 'Halaman tidak ditemukan — ' . setting('site_name')]]);
}
