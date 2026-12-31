<?php
/**
 * MHUTU — Contoh Konfigurasi
 * ═══════════════════════════════════════════════════════════════
 * Installer web (install.php) akan otomatis membuat file `config.php`
 * berdasarkan template ini. Konfigurasi manual:
 *   1. Salin file ini menjadi `config.php`
 *   2. Isi kredensial database MySQL dari cPanel
 *   3. Ubah 'installed' menjadi true
 *
 * PANDUAN LENGKAP: docs/PANDUAN-CPANEL-GIT.md
 */

return [
    // true setelah instalasi selesai (menonaktifkan installer)
    'installed' => false,

    // Mode debug: true hanya untuk pengembangan, WAJIB false di production
    'debug' => false,

    // Paksa URL tanpa mod_rewrite (set true jika pretty URL 404 di hosting:
    // link otomatis memakai format /index.php/paket — kompatibel semua shared hosting)
    'force_no_rewrite' => false,

    // Basis URL tanpa slash di akhir, mis. 'https://mhutu.web.id'
    // Kosongkan '' untuk deteksi otomatis dari request.
    'base_url' => '',

    // Secrets management: arahkan ke file KEY=VALUE DI LUAR webroot agar
    // kredensial DB tidak pernah tersimpan di repo/hosting root. Contoh:
    //   /home/usercpanel/.mhutu.env berisi:
    //     MHUTU_DB_HOST=localhost
    //     MHUTU_DB_NAME=cpaneluser_mhutu
    //     MHUTU_DB_USER=cpaneluser_mhutu
    //     MHUTU_DB_PASS=rahasia
    //     MHUTU_DEBUG=false
    'env_file' => '',

    // Timeout sesi panel admin menit idle — default 60
    'admin_idle_minutes' => 60,

    // Pepper untuk hash OTP portal & payload QR boarding (Batch 6).
    // WAJIB diganti dengan string acak sendiri di production (mis. 32+ karakter acak).
    'otp_pepper' => 'ubah-saya-di-production-' . 'ganti-dengan-string-acak',

    // Lingkungan aplikasi: 'production' (default) atau 'staging'.
    // Staging = seluruh halaman otomatis noindex (header + banner merah admin)
    'app_env' => 'production',

    'db' => [
        // 'mysql' = production (wajib), 'sqlite' = mode demo/offline tanpa MySQL
        'driver' => 'mysql',

        'mysql' => [
            'host'    => 'localhost',
            'port'    => 3306,
            'name'    => 'cpaneluser_mhutu',  // nama database dari cPanel → MySQL Databases
            'user'    => '',                  // user database dari cPanel
            'pass'    => '',                  // password database dari cPanel
            'charset' => 'utf8mb4',           // WAJIB utf8mb4 (mendukung teks Arab)
        ],

        // Dipakai hanya bila driver = 'sqlite' (mode demo lokal)
        'sqlite_path' => __DIR__ . '/data/mhutu.sqlite',
    ],

    'session_name'     => 'mhutu_sess',
    'session_lifetime' => 604800, // 7 hari
];
