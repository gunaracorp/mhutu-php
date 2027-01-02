<?php
/**
 * MHUTU — Siapkan lingkungan UJI END-TO-END lokal (SQLite + seed + akun uji)
 * ═══════════════════════════════════════════════════════════════
 * Jalankan dari mana saja:   php tests/setup-demo.php [--force] [--theme=<id>]
 *   --force       timpa config.php yang sudah ada dengan konfigurasi demo SQLite
 *   --theme=<id>  set tema default panel admin (untuk menguji batch di tema itu)
 *
 * KEAMANAN: tanpa --force skrip MENOLAK berjalan bila config.php sudah ada —
 * tidak pernah menyentuh instalasi sungguhan (MySQL). Hanya untuk lokal/CI.
 * Akun uji (JANGAN di produksi): admin@mhutu.test (DIREKTUR), staf@mhutu.test (FINANCE)
 * kata sandi keduanya: SandiUji-2026!
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { // tak boleh dijalankan lewat web (bila repo diterapkan utuh)
    http_response_code(403);
    exit('CLI only');
}

$root = dirname(__DIR__);
chdir($root);
$force = in_array('--force', $argv ?? [], true);
$theme = null;
foreach ($argv ?? [] as $arg) {
    if (str_starts_with($arg, '--theme=')) {
        $theme = substr($arg, 8);
    }
}
if (is_file('config.php') && !$force) {
    fwrite(STDERR, "config.php sudah ada — tidak disentuh. Gunakan --force untuk demo SQLite.\n");
    exit(1);
}

$c = require 'config-sample.php';
$c['installed'] = true;
$c['debug'] = false;
$c['db']['driver'] = 'sqlite';
foreach (['sqlite', '-journal', '-wal', '-shm'] as $suffix) {
    @unlink($c['db']['sqlite_path'] . ($suffix === 'sqlite' ? '' : $suffix));
}
file_put_contents('config.php', "<?php return " . var_export($c, true) . ";\n");

require 'app/bootstrap.php'; // auto-install + migrasi + self-heal seeding
install_schema();
migrations_run();
$seed = seed_data();
if (empty($seed['errors']) && empty($seed['missing'])) {
    save_setting('seed_done', MHUTU_VERSION);
}
$now = date('Y-m-d H:i:s');
$st = db()->prepare(
    "INSERT OR IGNORE INTO users (publicId, name, email, role, tenantId, passwordHash, passwordAlgo, passwordUpdatedAt, mustChangePassword, mfaEnabled, createdAt, updatedAt)
     VALUES (?,?,?,?,1,?,'bcrypt',?,0,0,?,?)"
);
foreach ([['Admin Uji', 'admin@mhutu.test', 'DIREKTUR'], ['Staf Uji', 'staf@mhutu.test', 'FINANCE']] as [$name, $email, $role]) {
    $st->execute([public_id(), $name, $email, $role, password_hash('SandiUji-2026!', PASSWORD_DEFAULT), $now, $now, $now]);
}
if ($theme !== null) {
    if (!theme_set_default($theme)) {
        fwrite(STDERR, 'tema tidak dikenal: ' . $theme . "\n");
        exit(1);
    }
}
echo json_encode([
    'seed_inserted' => $seed['inserted'],
    'seed_errors' => count($seed['errors'] ?? []),
    'seed_missing' => count($seed['missing'] ?? []),
    'pilgrims' => admin_stats()['pilgrims'] ?? null,
    'packages' => count(packages_public()),
    'users' => db()->query('SELECT email, role FROM users ORDER BY id')->fetchAll(),
    'themes' => array_keys(theme_list()),
    'default_theme' => theme_default(),
    'audit_ok' => audit_verify_chain()['ok'],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
