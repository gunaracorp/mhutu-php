<?php
/**
 * MHUTU — stub konstanta untuk PHPStan (BUKAN kode runtime, tidak pernah dimuat aplikasi)
 * ───────────────────────────────────────────────────────────────────────────────
 * PHPStan membuang define() yang nilainya hasil pemanggilan fungsi. Di app/bootstrap.php:
 *     define('MHUTU_ROOT', dirname(__DIR__));   // dirname() → tidak dikenal analisis
 *     define('MHUTU_VERSION', '3.4.0');         // literal → dikenal
 * Akibatnya tiap pemakaian MHUTU_ROOT dilaporkan "not found" (positif palsu). Berkas ini
 * hanya di-pindai lewat `scanFiles` di phpstan.neon agar konstanta itu dikenal analisis.
 * Nilainya jalur akar repo yang sesungguhnya supaya require berbasis MHUTU_ROOT ikut terurai.
 * Tambahkan konstanta ke berkas ini bila ada define() baru bernilai hasil fungsi di bootstrap.
 */
const MHUTU_ROOT = __DIR__ . '/../../';
