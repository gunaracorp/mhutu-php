# Changelog MHUTU

Semua perubahan penting pada proyek ini didokumentasikan di file ini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/) + SemVer.

## [1.0.0] — 2026-12-25 — KAABA EMAS

Rilis perdana: porting penuh blueprint Next.js/Prisma (81 model data, 14 batch
spesifikasi) menjadi aplikasi **PHP 8.2 murni tanpa framework**, siap cPanel.

### Ditambahkan
- **85 tabel database** (81 model blueprint + settings + migrations + contact_messages)
  dengan kompiler DDL dual-driver MySQL + SQLite.
- **Core framework**: bootstrap dengan error-log JSONL terpusat, settings KV,
  i18n 3 bahasa (ID/EN/AR + RTL), URL helper 3-mode (rewrite/PATH_INFO/query).
- **Audit trail tamper-evident**: rantai hash SHA-256 per tenant + verifikasi
  integritas di dashboard & halaman audit.
- **Keuangan double-entry**: jurnal wajib seimbang, COA 28 akun standar haji & umrah,
  neraca saldo + laba rugi dari jurnal.
- **Storefront**: landing animasi (typewriter, counters, star twinkle, kaaba float),
  katalog paket multibahasa, detail paket + kloter, portal jamaah publik,
  kontak anti-spam, FAQ, 404, maintenance mode.
- **Panel admin 15 modul**: dashboard + grafik SVG, jamaah (CRUD + dokumen),
  paket (multibahasa), keberangkatan, booking + jamaah multi-select,
  invoice + faktur cetak, pembayaran + rekonsiliasi otomatis,
  jurnal double-entry, agen (3 mode komisi), komisi + tandai dibayar,
  audit trail, pengguna (bcrypt), pengaturan lengkap, laporan, log sistem.
- **API REST JSON**: packages, departures, stats, health — rate limit 120/menit
  + API key opsional.
- **Installer web 3 langkah** dengan pemeriksaan prasyarat + pembuatan akun admin.
- **Deployment cPanel**: `.cpanel.yml`, deploy.sh (rsync + arsip rilis retensi 5),
  rollback.sh 1-klik, autopull.sh cron helper, .htaccess keamanan penuh.
- **Keamanan**: CSRF semua form, throttle login, bcrypt, session hardening,
  proteksi file sensitif, blokir eksekusi PHP di uploads.
- **CI GitHub Actions**: lint sintaks PHP semua file tiap push.
- **README terlengkap** dengan banner animasi SVG, diagram Mermaid, tabel fitur,
  panduan cepat, API docs, dan roadmap.

### Catatan
- Blueprint asli Next.js/Prisma tetap tersimpan di repo `mhutu` sebagai referensi
  spesifikasi; repo `mhutu-php` 100% PHP tanpa satu pun file JavaScript framework.
