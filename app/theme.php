<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  MHUTU — Theme Manager (panel admin multi-tema)
 * ═══════════════════════════════════════════════════════════════
 * Sejak v3.3.0 panel admin punya sistem tema. Sebuah tema = folder:
 *
 *   themes/<id>/manifest.php   metadata: nama, versi upstream, lisensi,
 *                               kemampuan, pratinjau warna
 *   themes/<id>/layout.php     shell halaman (dipanggil theme_layout())
 *   themes/<id>/auth.php       (opsional) halaman login mandiri
 *   themes/<id>/bridge.css      jembatan: palet/permukaan tema → gaya konten
 *   themes/<id>/vendor/…       aset dist pihak ketiga — IKUT DI GIT, nol build
 *
 * Tema bawaan 'mhutu' = admin/layout.php + assets/css/admin.css (tidak berubah).
 *
 * URUTAN CSS WAJIB untuk tema eksternal:
 *   (1) CSS dasar tema  →  (2) assets/css/admin-content.css  →  (3) bridge.css
 * File (2) berisi gaya konten 55 view + "pelindung" reset global. Tema eksternal
 * TIDAK boleh memuat assets/css/admin.css (kelas .sidebar/.topbar/.main milik
 * shell bawaan akan menimpa shell tema).
 *
 * PRIORITAS TEMA AKTIF:
 *   1. ?theme=<id>      pratinjau, hanya untuk sesi login ini. Juga jalur
 *                       pemulihan: /admin/?theme=mhutu selalu aman.
 *   2. $_SESSION['admin_theme']  pilihan pribadi admin
 *   3. setting 'admin_theme'     default sistem (diubah role DIREKTUR)
 *   4. 'mhutu'           fallback terakhir — panel tidak pernah blank karena
 *                       folder/aset tema hilang atau rusak (mis. setelah rollback).
 *
 * KEAMANAN: id tema hanya boleh [a-z0-9_-] dan harus ada di registri; layout tema
 * yang hilang → fallback tema bawaan + catat di log. File PHP tema tidak boleh
 * bisa dijalankan langsung (guard + themes/.htaccess).
 */

declare(strict_types=1);

/** Id tema bawaan — selalu tersedia, tidak bisa dihapus. */
function theme_default_id(): string
{
    return 'mhutu';
}

function themes_dir(): string
{
    return MHUTU_ROOT . '/themes';
}

/** Bentuk minimal manifest tema + nilai bawaan. */
function theme_manifest_defaults(): array
{
    return [
        'id' => '', 'name' => 'Tema', 'version' => '', 'desc' => '',
        'source' => '', 'license' => 'MIT', 'vendor' => [], 'supports' => [],
        'preview' => ['sidebar' => '#0d1b2a', 'accent' => '#c9a227', 'bg' => '#faf6ee'],
    ];
}

/**
 * Registri tema terpasang: id → manifest. 'mhutu' selalu pertama.
 * Folder tanpa manifest.php + layout.php yang valid dilewati (bukan error).
 * Cache per-request; $fresh = true membangun ulang (lihat theme_registry_reset()).
 */
function theme_list(bool $fresh = false): array
{
    static $list = null;
    if ($list !== null && !$fresh) {
        return $list;
    }
    $list = [theme_default_id() => array_merge(theme_manifest_defaults(), [
        'id' => theme_default_id(),
        'name' => 'MHUTU Klasik',
        'version' => MHUTU_VERSION,
        'desc' => 'Tema bawaan MHUTU — navy & emas, ringan, tanpa pustaka eksternal.',
        'license' => 'MIT (milik MHUTU)',
        'supports' => ['tanpa dependensi'],
    ])];
    foreach (glob(themes_dir() . '/*/manifest.php') ?: [] as $file) {
        $id = basename(dirname($file));
        if (!preg_match('~^[a-z0-9][a-z0-9_-]*$~', $id) || $id === theme_default_id() || !is_file(dirname($file) . '/layout.php')) {
            continue;
        }
        $m = require $file;
        if (!is_array($m) || trim((string)($m['name'] ?? '')) === '') {
            continue;
        }
        $m = array_merge(theme_manifest_defaults(), $m);
        $m['id'] = $id;
        foreach (['vendor', 'supports'] as $k) {
            $m[$k] = is_array($m[$k]) ? $m[$k] : [];
        }
        $m['preview'] = array_merge(theme_manifest_defaults()['preview'], is_array($m['preview']) ? $m['preview'] : []);
        $m['dir'] = dirname($file);
        $list[$id] = $m;
    }
    return $list;
}

/** Bangun ulang cache registri tema (dipanggil uji unit & alat diagnostik; permintaan normal tak perlu). */
function theme_registry_reset(): void
{
    theme_list(true);
}

function theme_valid(string $id): bool
{
    return isset(theme_list()[$id]);
}

/** Manifest tema (id tidak dikenal → manifest tema bawaan). */
function theme_manifest(string $id): array
{
    $l = theme_list();
    return $l[$id] ?? $l[theme_default_id()];
}

/** Hanya DIREKTUR yang boleh mengubah tema default untuk semua admin. */
function theme_can_set_default(array $me): bool
{
    return strtoupper((string)($me['role'] ?? '')) === 'DIREKTUR';
}

/** Default sistem tersimpan di settings (self-healing bila id-nya sudah tidak ada). */
function theme_default(): string
{
    $d = setting('admin_theme', theme_default_id());
    return theme_valid($d) ? $d : theme_default_id();
}

function theme_set_default(string $id): bool
{
    if (!theme_valid($id)) {
        return false;
    }
    save_setting('admin_theme', $id);
    settings_reset(); // pembacaan theme_default() dalam request yang sama melihat nilai baru
    return true;
}

function theme_set_personal(string $id): bool
{
    if (!theme_valid($id)) {
        return false;
    }
    $_SESSION['admin_theme'] = $id;
    return true;
}

function theme_clear_personal(): void
{
    unset($_SESSION['admin_theme']);
}

/** Tema pribadi yang SAAT INI terpakai (tersimpan di sesi, valid, dan bukan default sistem)? */
function theme_is_personal(): bool
{
    $s = $_SESSION['admin_theme'] ?? '';
    // id yang sudah tak ada di registri → tema aktifnya adalah default, jadi bukan tema pribadi
    return is_string($s) && theme_valid($s) && $s !== theme_default();
}

/**
 * Tema aktif untuk request ini. Lihat urutan prioritas di atas.
 * ?theme=<id> yang valid disimpan ke sesi (pratinjau) — whitelist ketat,
 * nilai asing diabaikan.
 */
function theme_active(): string
{
    $q = $_GET['theme'] ?? '';
    if (is_string($q) && $q !== '' && theme_valid($q)) {
        if (($_SESSION['admin_theme'] ?? '') !== $q) {
            $_SESSION['admin_theme'] = $q;
        }
        return $q;
    }
    $s = $_SESSION['admin_theme'] ?? '';
    if (is_string($s) && theme_valid($s)) {
        return $s;
    }
    return theme_default();
}

/** Data admin yang login untuk header/menu tema. */
function theme_user(): array
{
    return [
        'id' => (int)($_SESSION['admin_id'] ?? 0),
        'name' => (string)($_SESSION['admin_name'] ?? 'Admin'),
        'role' => (string)($_SESSION['admin_role'] ?? ''),
    ];
}

/** Dua huruf awal nama untuk avatar. */
function theme_initials(string $name): string
{
    $parts = preg_split('~\s+~u', trim($name)) ?: [];
    $ini = '';
    foreach (array_slice(array_filter($parts), 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $ini !== '' ? $ini : 'A';
}

/**
 * URL aset statis tema (di-root web, dilayani langsung oleh Apache/PHP server).
 * Cache-buster = filemtime → ikut berubah hanya bila filenya berubah.
 * $id sudah divalidasi pemanggil (id dari registri).
 */
function theme_asset(string $id, string $rel): string
{
    $rel = '/' . ltrim($rel, '/');
    $file = themes_dir() . '/' . $id . $rel;
    $v = is_file($file) ? (string)filemtime($file) : MHUTU_ASSET_VER;
    return '/themes/' . $id . $rel . '?v=' . $v;
}

/** Aset tema aktif. */
function theme_url(string $rel): string
{
    return theme_asset(theme_active(), $rel);
}

/** JSON aman untuk disematkan di <script> (menahan </script>, &, <, >). */
function theme_json(array $data): string
{
    return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';
}

/* ================= Navigasi admin (satu sumber untuk semua tema) ================= */

/** Menu flat, urutan sama dengan tema klasik. Tema bawaan memakai ini langsung. */
function theme_nav_items(): array
{
    return [
        ['path' => '/', 'icon' => 'chart', 'label' => 'Dashboard'],
        ['path' => '/jamaah', 'icon' => 'users', 'label' => 'Jamaah'],
        ['path' => '/paket', 'icon' => 'plane', 'label' => 'Paket'],
        ['path' => '/keberangkatan', 'icon' => 'kaaba', 'label' => 'Keberangkatan'],
        ['path' => '/operasional', 'icon' => 'clock', 'label' => 'Operasional'],
        ['path' => '/booking', 'icon' => 'book', 'label' => 'Booking'],
        ['path' => '/invoice', 'icon' => 'doc', 'label' => 'Invoice'],
        ['path' => '/pembayaran', 'icon' => 'wallet', 'label' => 'Pembayaran'],
        ['path' => '/jurnal', 'icon' => 'bank', 'label' => 'Jurnal Umum'],
        ['path' => '/bukubesar', 'icon' => 'ledger', 'label' => 'Buku Besar'],
        ['path' => '/kurs', 'icon' => 'exchange', 'label' => 'Kurs & Revaluasi'],
        ['path' => '/fee', 'icon' => 'repeat', 'label' => 'Fee Pembayaran'],
        ['path' => '/anomali', 'icon' => 'alert', 'label' => 'Anomali'],
        ['path' => '/portal-log', 'icon' => 'eye', 'label' => 'Portal Jamaah'],
        ['path' => '/vault', 'icon' => 'upload', 'label' => 'Vault Dokumen'],
        ['path' => '/pembelian', 'icon' => 'cart', 'label' => 'Pembelian & Supplier'],
        ['path' => '/gudang', 'icon' => 'box', 'label' => 'Gudang & Inventori'],
        ['path' => '/gudang/opname', 'icon' => 'check', 'label' => 'Stock Opname'],
        ['path' => '/agen', 'icon' => 'refresh', 'label' => 'Agen'],
        ['path' => '/komisi', 'icon' => 'star', 'label' => 'Komisi'],
        ['path' => '/komisi/tier', 'icon' => 'calc', 'label' => 'Komisi Tier'],
        ['path' => '/komisi/permintaan', 'icon' => 'edit', 'label' => 'Permintaan Komisi'],
        ['path' => '/laporan/spt-pph23', 'icon' => 'scale', 'label' => 'SPT PPh 23'],
        ['path' => '/audit', 'icon' => 'shield', 'label' => 'Audit Trail'],
        ['path' => '/laporan', 'icon' => 'scale', 'label' => 'Laporan'],
        ['path' => '/pengguna', 'icon' => 'lock', 'label' => 'Pengguna'],
        ['path' => '/pengaturan', 'icon' => 'sun', 'label' => 'Pengaturan'],
        ['path' => '/logs', 'icon' => 'eye', 'label' => 'Log Sistem'],
        ['path' => '/tema', 'icon' => 'moon', 'label' => 'Tampilan & Tema'],
    ];
}

/**
 * Menu berkelompok untuk tema ber-treeview. Setiap item nav harus muncul
 * tepat satu kali (diperiksa tests/test-themes-e2e.sh).
 */
function theme_nav_groups(): array
{
    $by = [];
    foreach (theme_nav_items() as $it) {
        $by[$it['path']] = $it;
    }
    // label, ikon grup, lalu path anggota (urutan = urutan tampil di sidebar)
    $spec = [
        ['label' => 'Utama', 'icon' => 'chart', 'paths' => ['/']],
        ['label' => 'Jamaah & Produk', 'icon' => 'kaaba', 'paths' => ['/jamaah', '/paket', '/keberangkatan', '/operasional']],
        ['label' => 'Penjualan', 'icon' => 'book', 'paths' => ['/booking', '/invoice', '/pembayaran']],
        ['label' => 'Keuangan', 'icon' => 'bank', 'paths' => ['/jurnal', '/bukubesar', '/kurs', '/fee', '/anomali']],
        ['label' => 'Portal & Dokumen', 'icon' => 'eye', 'paths' => ['/portal-log', '/vault']],
        ['label' => 'Pengadaan', 'icon' => 'box', 'paths' => ['/pembelian', '/gudang', '/gudang/opname']],
        ['label' => 'Agen & Komisi', 'icon' => 'star', 'paths' => ['/agen', '/komisi', '/komisi/tier', '/komisi/permintaan']],
        ['label' => 'Laporan', 'icon' => 'scale', 'paths' => ['/laporan', '/laporan/spt-pph23', '/audit']],
        ['label' => 'Sistem', 'icon' => 'lock', 'paths' => ['/pengguna', '/pengaturan', '/tema', '/logs']],
    ];
    $out = [];
    foreach ($spec as $g) {
        $items = [];
        foreach ($g['paths'] as $p) {
            if (isset($by[$p])) {
                $items[] = $by[$p];
            }
        }
        $out[] = ['label' => $g['label'], 'icon' => $g['icon'], 'items' => $items];
    }
    return $out;
}

/**
 * Path menu yang paling cocok untuk halaman sekarang (pencocokan prefiks
 * terpanjang: /komisi/tier tidak menyalakan /komisi). Mengembalikan null bila
 * halaman bukan bagian dari menu.
 */
function theme_nav_active(array $items, string $cur): ?string
{
    $best = null;
    foreach ($items as $it) {
        $p = $it['path'];
        $hit = $p === '/'
            ? ($cur === '/' || $cur === '')
            : ($cur === $p || str_starts_with($cur, $p . '/'));
        if ($hit && ($best === null || strlen($p) > strlen($best))) {
            $best = $p;
        }
    }
    return $best;
}

/* ================= Render layout ================= */

/**
 * Rangkai $content (hasil render view) dengan shell tema aktif.
 * $mode 'auth' → halaman login mandiri (themes/<id>/auth.php bila ada).
 * Tema eksternal yang layoutnya hilang → fallback tema bawaan + log.
 * Variabel yang tersedia di file layout: $content $title $me $theme $theme_id
 * $cur $mode $auth.
 */
function theme_layout(string $content, array $vars = [], string $mode = 'shell'): void
{
    $id = theme_active();
    $vars = array_merge($vars, [
        'content' => $content,
        'title' => (string)($vars['title'] ?? 'Admin'),
        'me' => $vars['me'] ?? theme_user(),
        'auth' => $mode === 'auth',
        'mode' => $mode,
    ]);
    $vars['theme'] = theme_manifest($id);
    $vars['theme_id'] = $id;
    $vars['cur'] = admin_path();

    if ($id !== theme_default_id()) {
        $file = themes_dir() . '/' . $id . '/' . ($vars['auth'] && is_file(themes_dir() . '/' . $id . '/auth.php') ? 'auth.php' : 'layout.php');
        if (is_file($file)) {
            extract($vars, EXTR_SKIP);
            require $file;
            return;
        }
        error_log('[MHUTU] tema "' . $id . '" tanpa layout — fallback tema bawaan');
        $vars['theme_id'] = $id = theme_default_id();
        $vars['theme'] = theme_manifest($id);
    }
    extract($vars, EXTR_SKIP);
    require MHUTU_ROOT . '/admin/layout.php';
}
