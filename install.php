<?php
/**
 * ═══════════════════════════════════════════════════════════════
 *  MHUTU — Installer Web (langkah demi langkah, ramah pemula)
 * ═══════════════════════════════════════════════════════════════
 * Buka https://domain-anda/install.php setelah deploy. Installer akan:
 *   1. Memeriksa prasyarat server (PHP 8.1+, PDO, ekstensi)
 *   2. Membuat tabel (85 tabel porting blueprint 81 model) + seed data
 *   3. Membuat akun admin pertama Anda
 *   4. Menulis config.php (kredensial TIDAK pernah masuk git)
 *
 * Setelah selesai, file ini otomatis menonaktifkan dirinya sendiri.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

if ((cfg()['installed'] ?? false) === true) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Installer Terkunci — MHUTU</title></head>'
        . '<body style="font-family:sans-serif;text-align:center;padding:60px">'
        . '<h1>Installer terkunci</h1><p>Config.php sudah ditandai terpasang.</p>'
        . '<p><a href="/">Ke beranda MHUTU</a></p></body></html>';
    exit;
}

$step = (int)($_GET['step'] ?? 1);
$errors = [];
$ok = [];

/* ═══════════ Eksekusi pemasangan (POST step 2) ═══════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $driver = ($_POST['driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';

    $adminName  = trim((string)($_POST['admin_name'] ?? ''));
    $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
    $adminPass  = (string)($_POST['admin_pass'] ?? '');

    if ($adminName === '' || $adminPass === '') {
        $errors[] = 'Nama admin dan kata sandi wajib diisi.';
    }
    if ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email admin tidak valid.';
    }
    if ($adminPass !== '' && strlen($adminPass) < 10) {
        $errors[] = 'Kata sandi admin minimal 10 karakter. Pakai frasa panjang, mis. "KaabaMadinah2026!"';
    }
    if (!csrf_check()) {
        $errors[] = 'Token keamanan tidak valid — muat ulang halaman.';
    }

    $mysql = [
        'host' => trim((string)($_POST['db_host'] ?? 'localhost')),
        'port' => (int)($_POST['db_port'] ?? 3306),
        'name' => trim((string)($_POST['db_name'] ?? '')),
        'user' => trim((string)($_POST['db_user'] ?? '')),
        'pass' => (string)($_POST['db_pass'] ?? ''),
        'charset' => 'utf8mb4',
    ];
    if ($driver === 'mysql') {
        if ($mysql['name'] === '' || $mysql['user'] === '') {
            $errors[] = 'Nama database dan user database (dari cPanel → MySQL Databases) wajib diisi.';
        }
    }

    if ($errors === []) {
        // Uji koneksi
        try {
            if ($driver === 'mysql') {
                $test = new PDO(
                    "mysql:host={$mysql['host']};port={$mysql['port']};dbname={$mysql['name']};charset={$mysql['charset']}",
                    $mysql['user'],
                    $mysql['pass'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
            } else {
                $test = new PDO('sqlite:' . __DIR__ . '/data/mhutu.sqlite');
            }
            $ok[] = 'Koneksi database berhasil.';
        } catch (Throwable $e) {
            $errors[] = 'Gagal koneksi database: ' . $e->getMessage()
                . ($driver === 'mysql' ? ' — pastikan database SUDAH dibuat di cPanel → MySQL Databases dan user sudah di-ALL PRIVILEGES.' : '');
        }
    }

    if ($errors === []) {
        // Tulis config.php
        $config = [
            'installed' => true,
            'debug' => false,
            'force_no_rewrite' => isset($_POST['force_no_rewrite']),
            'base_url' => '',
            'env_file' => '',
            'admin_idle_minutes' => 60,
            'app_env' => 'production',
            'db' => [
                'driver' => $driver,
                'mysql' => $mysql,
                'sqlite_path' => __DIR__ . '/data/mhutu.sqlite',
            ],
            'session_name' => 'mhutu_sess',
            'session_lifetime' => 604800,
        ];
        $export = "<?php\n/**\n * MHUTU — Konfigurasi (DIBUAT OTOMATIS oleh installer " . MHUTU_VERSION . ")\n"
            . " * Jangan commit file ini ke git — kredensial berada di sini.\n */\n\nreturn "
            . var_export($config, true) . ";\n";
        $write = @file_put_contents(__DIR__ . '/config.php', $export, LOCK_EX);
        if ($write === false) {
            $errors[] = 'Tidak bisa menulis config.php. Ubah izin folder root menjadi writable (755/644), atau salin config-sample.php menjadi config.php dan isi manual.';
        } else {
            $ok[] = 'config.php ditulis (di luar git — lihat .gitignore).';
            // Reload config agar langkah berikut memakai nilai baru
            $GLOBALS['MHUTU_CONFIG'] = $config;
        }
    }

    if ($errors === []) {
        // Skema + seed
        try {
            require_once __DIR__ . '/app/schema.php';
            require_once __DIR__ . '/app/migrations.php';
            install_schema();
            $ok[] = '85 tabel dibuat (porting blueprint 81 model Prisma).';
            migrations_run();
            $stats = seed_data();
            $ok[] = 'Data awal dimuat: ' . $stats['inserted'] . ' baris (paket, kloter, agen, COA, jamaah contoh).';
        } catch (Throwable $e) {
            $errors[] = 'Gagal menyiapkan skema/seed: ' . $e->getMessage();
        }
    }

    if ($errors === []) {
        // Akun admin pertama
        try {
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $now = date('Y-m-d H:i:s');
            insert_ignore('users', [
                'publicId' => 'usr_admin_root', 'name' => $adminName, 'email' => $adminEmail,
                'role' => 'DIREKTUR', 'tenantId' => 1,
                'passwordHash' => $hash, 'passwordSalt' => null, 'passwordAlgo' => 'bcrypt',
                'passwordUpdatedAt' => $now, 'mustChangePassword' => 0,
                'mfaSecretEncrypted' => null, 'mfaEnabled' => 0, 'mfaConfirmedAt' => null,
                'mfaLastStepUsed' => null, 'mfaLastCodeUsed' => null,
                'createdAt' => $now, 'updatedAt' => $now,
            ]);
            save_setting('seed_done', MHUTU_VERSION);
            audit('INSTALL', 'Tenant', 1, 'MHUTU ' . MHUTU_VERSION . ' terpasang; admin: ' . $adminEmail);
            $ok[] = 'Akun admin dibuat: ' . htmlspecialchars($adminEmail);
            $step = 3;
        } catch (Throwable $e) {
            $errors[] = 'Gagal membuat akun admin: ' . $e->getMessage();
        }
    }
}

/* ═══════════ Prasyarat ═══════════ */
$phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
$pdoOk = extension_loaded('pdo');
$myOk  = extension_loaded('pdo_mysql');
$liOk  = extension_loaded('pdo_sqlite');
$mbOk  = extension_loaded('mbstring');
$sslOk = extension_loaded('openssl');
$mailExtOk = extension_loaded('ctype') && extension_loaded('filter') && extension_loaded('hash'); // PHPMailer (app/mail.php)
$gdOk = extension_loaded('gd'); // kode QR boarding pass & kwitansi PDF (app/qrcode.php, app/pdf.php)
$rootWritable = is_writable(__DIR__);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Installer — MHUTU <?= MHUTU_VERSION ?></title>
<style>
:root{--ink:#1a1410;--gold:#c9a227;--gold2:#e8c96a;--cream:#faf6ee;--green:#1e7a46;--red:#b3261e}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;background:linear-gradient(135deg,#0d1b2a 0%,#16283c 60%,#1b3a5b 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;color:var(--ink)}
.card{background:var(--cream);max-width:760px;width:100%;border-radius:20px;overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.45)}
.head{background:linear-gradient(135deg,#123456,#0d1b2a);padding:28px 34px;color:#f4e9d8}
.head h1{font-size:26px;letter-spacing:1px}
.head .sub{color:var(--gold2);font-size:14px;margin-top:6px}
.body{padding:30px 34px}
.step{display:inline-block;background:var(--gold);color:#0d1b2a;font-weight:700;border-radius:999px;padding:4px 14px;font-size:13px;margin-bottom:14px}
h2{font-size:19px;margin-bottom:14px}
table.req{width:100%;border-collapse:collapse;margin:10px 0 18px;font-size:14px}
table.req td{padding:9px 10px;border-bottom:1px solid #e7ddc9}
.badge{display:inline-block;padding:2px 12px;border-radius:999px;font-weight:700;font-size:12px}
.badge.y{background:#e2f3e8;color:var(--green)}.badge.n{background:#fdecea;color:var(--red)}
label{display:block;font-weight:600;font-size:13.5px;margin:14px 0 6px}
input,select{width:100%;padding:11px 13px;border:1.5px solid #d8ccae;border-radius:10px;font-size:14.5px;background:#fff}
input:focus,select:focus{outline:2px solid var(--gold);border-color:var(--gold)}
.hint{font-size:12.5px;color:#7a6f57;margin-top:4px}
.btn{display:inline-block;background:linear-gradient(135deg,var(--gold),#b8860b);color:#0d1b2a;font-weight:800;border:0;border-radius:12px;padding:13px 30px;font-size:15px;cursor:pointer;margin-top:20px;letter-spacing:.3px}
.btn:hover{filter:brightness(1.08)}
.alert{border-radius:12px;padding:13px 16px;font-size:14px;margin:10px 0}
.alert.err{background:#fdecea;color:var(--red);border:1px solid #f5c6c2}
.alert.ok{background:#e2f3e8;color:var(--green);border:1px solid #bfe3cd}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:0 18px}
.footer{background:#f3ecd9;padding:16px 34px;font-size:12.5px;color:#7a6f57;text-align:center}
code{background:#efe6cf;padding:1px 6px;border-radius:5px;font-size:13px}
</style>
</head>
<body>
<div class="card">
  <div class="head">
    <h1>Installer MHUTU <span style="color:var(--gold2)"><?= MHUTU_VERSION ?></span></h1>
    <div class="sub"><?= e(MHUTU_CODENAME) ?> — Manajemen Haji &amp; Umrah Terpadu Terpercaya</div>
  </div>
  <div class="body">

  <?php if ($step === 1): ?>
    <span class="step">LANGKAH 1 dari 3 — Prasyarat</span>
    <h2>Pemeriksaan Server</h2>
    <table class="req">
      <tr><td>PHP minimal 8.1 (disarankan 8.2)</td><td><span class="badge <?= $phpOk ? 'y' : 'n' ?>"><?= $phpOk ? 'OK ' . PHP_VERSION : 'GAGAL' ?></span></td></tr>
      <tr><td>Ekstensi PDO</td><td><span class="badge <?= $pdoOk ? 'y' : 'n' ?>"><?= $pdoOk ? 'OK' : 'GAGAL' ?></span></td></tr>
      <tr><td>Ekstensi PDO MySQL (produksi cPanel)</td><td><span class="badge <?= $myOk ? 'y' : 'n' ?>"><?= $myOk ? 'OK' : 'TIDAK ADA' ?></span></td></tr>
      <tr><td>Ekstensi PDO SQLite (mode demo)</td><td><span class="badge <?= $liOk ? 'y' : 'n' ?>"><?= $liOk ? 'OK' : 'TIDAK ADA' ?></span></td></tr>
      <tr><td>Ekstensi mbstring (teks Arab)</td><td><span class="badge <?= $mbOk ? 'y' : 'n' ?>"><?= $mbOk ? 'OK' : 'TIDAK ADA' ?></span></td></tr>
      <tr><td>Ekstensi openssl</td><td><span class="badge <?= $sslOk ? 'y' : 'n' ?>"><?= $sslOk ? 'OK' : 'TIDAK ADA' ?></span></td></tr>
      <tr><td>Ekstensi ctype + filter + hash (kirim email, PHPMailer)</td><td><span class="badge <?= $mailExtOk ? 'y' : 'n' ?>"><?= $mailExtOk ? 'OK' : 'TIDAK ADA' ?></span></td></tr>
      <tr><td>Ekstensi gd (kode QR & kwitansi PDF)</td><td><span class="badge <?= $gdOk ? 'y' : 'n' ?>"><?= $gdOk ? 'OK' : 'TIDAK ADA' ?></span></td></tr>
      <tr><td>Folder aplikasi writable (untuk config.php &amp; data/)</td><td><span class="badge <?= $rootWritable ? 'y' : 'n' ?>"><?= $rootWritable ? 'OK' : 'GAGAL — chmod 755' ?></span></td></tr>
    </table>
    <?php if (!$phpOk): ?>
      <div class="alert err">Versi PHP hosting Anda <?= PHP_VERSION ?>. Di cPanel buka <strong>MultiPHP Manager</strong> → pilih PHP 8.2 lalu ulangi.</div>
    <?php endif; ?>
    <a class="btn" href="install.php?step=2">LANJUT KE LANGKAH 2 — Database &amp; Admin</a>

  <?php elseif ($step === 2): ?>
    <span class="step">LANGKAH 2 dari 3 — Database &amp; Akun Admin</span>
    <?php foreach ($errors as $er): ?><div class="alert err"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" action="install.php?step=2" autocomplete="off">
      <?= csrf_field() ?>
      <h2>Database</h2>
      <label>Driver</label>
      <select name="driver" id="driver">
        <option value="mysql" selected>MySQL (produksi cPanel — wajib)</option>
        <option value="sqlite">SQLite (demo lokal saja)</option>
      </select>
      <div class="grid2">
        <div><label>Host MySQL</label><input name="db_host" value="localhost"></div>
        <div><label>Port</label><input name="db_port" value="3306" inputmode="numeric"></div>
        <div><label>Nama database</label><input name="db_name" placeholder="cpaneluser_mhutu"><div class="hint">cPanel → MySQL Databases → Create New Database</div></div>
        <div><label>User database</label><input name="db_user"><div class="hint">Jangan lupa Add User To Database → ALL PRIVILEGES</div></div>
        <div><label>Password database</label><input name="db_pass" type="password"></div>
      </div>
      <h2 style="margin-top:22px">Akun Admin Pertama</h2>
      <div class="grid2">
        <div><label>Nama lengkap</label><input name="admin_name" placeholder="Nama Anda"></div>
        <div><label>Email login</label><input name="admin_email" type="email" placeholder="anda@mhutu.web.id"></div>
        <div><label>Kata sandi (min. 10 karakter)</label><input name="admin_pass" type="password"><div class="hint">Pakai frasa panjang unik. Ini akun super admin.</div></div>
      </div>
      <label style="display:flex;gap:8px;align-items:center;margin-top:16px;font-weight:500">
        <input type="checkbox" name="force_no_rewrite" style="width:auto"> Hosting saya tidak mendukung pretty URL (404 saat buka /paket) — pakai format /index.php/...
      </label>
      <button class="btn" type="submit">PASANG MHUTU SEKARANG</button>
    </form>

  <?php else: ?>
    <span class="step">SELESAI — LANGKAH 3 dari 3</span>
    <h2>MHUTU Terpasang</h2>
    <?php foreach ($ok as $o): ?><div class="alert ok"><?= e($o) ?></div><?php endforeach; ?>
    <div class="alert err" style="background:#fff4e3;color:#8a5a00;border-color:#f2d492">
      <strong>Wajib dilakukan sekarang:</strong> hapus / ganti nama file <code>install.php</code> via File Manager cPanel agar installer tidak bisa diakses orang lain.
    </div>
    <p style="font-size:14.5px;margin-top:10px">Selanjutnya:</p>
    <ol style="font-size:14.5px;line-height:2;margin:8px 0 0 22px">
      <li>Buka <a href="/admin">panel admin (/admin)</a> dan login dengan email admin tadi.</li>
      <li>Ganti nama travel, kontak, dan harga di <strong>Admin → Pengaturan</strong>.</li>
      <li>Update paket &amp; kloter di menu <strong>Paket</strong> dan <strong>Keberangkatan</strong>.</li>
      <li>Panduan lengkap: <code>docs/PANDUAN-CPANEL-GIT.md</code></li>
    </ol>
    <a class="btn" href="/admin">MASUK PANEL ADMIN</a>
  <?php endif; ?>

  </div>
  <div class="footer">MHUTU <?= MHUTU_VERSION ?> — <?= e(MHUTU_CODENAME) ?> · PHP 8.2 murni · MySQL/SQLite · siap cPanel Git auto-deploy</div>
</div>
</body>
</html>
