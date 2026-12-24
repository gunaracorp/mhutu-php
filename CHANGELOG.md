# Changelog MHUTU

Semua perubahan penting pada proyek ini didokumentasikan di file ini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/) + SemVer.

## [1.1.0] — 2026-12-25 — MANIFEST BAROKAH

Batch 1 selesai penuh: **Operasional Harian Dalam**. Plus identitas legal resmi:
**PT MHUTU GLOBAL SISTEM** dan ekosistem kemitraan (MoU muhdin.id, arofahajj.com).

### Ditambahkan
- **Modul Operasional Harian (Batch 1) — 17 modul admin:**
  - **Checklist dokumen per kloter**: matriks jamaah × 6 jenis dokumen
    (paspor, visa & Nusuk, foto 4x6, KTP, kartu vaksin, buku manasik);
    ubah status per sel (belum_ada/diajukan/terverifikasi), SIMPAN SEKALIAN,
    baris dokumen dibuat otomatis bila belum ada, ringkasan KPI per jenis dokumen.
  - **Papan kesiapan (readiness board)**: status READY / AT RISK / BLOCKED per item,
    penanda **hard blocker**, banner otomatis `SIAP BERANGKAT` / `BELUM SIAP`,
    tambah & hapus item kustom per kloter, checklist bawaan 6 item dibuat otomatis.
  - **Generator manifest berversi**: snapshot JSON jamaah + dokumen + kesiapan;
    **deteksi konflik otomatis** (dokumen belum terverifikasi, booking belum confirmed,
    paspor kedaluwarsa sebelum keberangkatan, hard blocker belum ready);
    **checksum SHA-256** mengunci tiap versi; riwayat versi tidak pernah ditimpa.
  - **Ekspor CSV jamaah per kloter** untuk bandara/hotel (UTF-8 BOM, separator
    titik-koma ramah Excel Indonesia, nama file berisi kode kloter + timestamp).
- **9 aksi audit baru**: DOC_STATUS_SET, CHECKLIST_SAVE, READINESS_INIT,
  READINESS_UPDATE, READINESS_ADD, READINESS_DELETE, MANIFEST_GENERATE,
  CSV_EXPORT — semua masuk rantai hash tamper-evident.
- **Identitas legal & ekosistem**:
  - Settings baru: `legal_entity`, `legal_desc`, `mou_partner`, `partner_arofah`.
  - Landing page: bar Legal & Ekosistem (PT MHUTU GLOBAL SISTEM · MoU muhdin.id
    hulu ke hilir · arofahajj.com).
  - Halaman Tentang: seksi "Legalitas & Ekosistem" (3 kartu, 3 bahasa ID/EN/AR).
  - Footer storefront: atribusi "dikelola oleh PT MHUTU GLOBAL SISTEM".
- **Migrasi formal `0002_batch1_operasional_identity`**: upgrade teks identitas
  bawaan v1.0.0 → v1.1.0 hanya bila belum dikustomisasi (idempoten & aman diulang).

### Diubah
- `site_long` bawaan → **"Manajemen Haji dan Umrah Terpadu"** (penamaan resmi MHUTU).
- `office_name` bawaan → **PT MHUTU GLOBAL SISTEM**.
- Meta deskripsi 3 bahasa menyebut PT MHUTU GLOBAL SISTEM.
- Codename rilis: KAABA EMAS → **MANIFEST BAROKAH**.

### Diperbaiki
- **Runtime bug v1.0.0**: `render()`/`admin_render()` menambahkan `.php` dobel
  (`home.php.php`) — terdeteksi saat pengujian runtime pertama (PHP 8.2 + SQLite),
  kini nama view dengan/tanpa `.php` keduanya diterima.
- Banner SVG diperbarui ke penamaan resmi + versi 1.1.0.
- README: seksi Identitas Legal & Ekosistem, alur kerja operasional (Mermaid),
  tabel 17 modul, roadmap Batch 1 DONE, ringkasan EN/AR diperbarui.

### Catatan
- Uji end-to-end lokal (SQLite + PHP 8.2): **29 PASS / 0 FAIL** — login & CSRF,
  seluruh halaman & aksi Batch 1, proteksi sesi, verifikasi rantai hash audit.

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
