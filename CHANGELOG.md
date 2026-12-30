# Changelog MHUTU

Semua perubahan penting pada proyek ini didokumentasikan di file ini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/) + SemVer.

## [2.0.0] — 2026-12-30 — MUSAFIR TERATUR

Batch 3 selesai penuh: **Rooming, Bus & Bagasi**. *Musafir* (مسافر) = musafir
perjalanan — seluruh logistik fisik keberangkatan kini terkendali sistem:
kamar, kursi bus, dan koper jamaah semuanya punya jejak digital tamper-evident.

### Mengapa naik ke versi MAYOR (1.2.0 → 2.0.0)? — tetap bertahap

Kenaikan versi tidak pernah melompat tanpa alasan. Alasan (penyebab) v2.0.0:

1. **Cakupan modul baru yang utuh** — 3 modul operasional fisik (rooming, bus,
   bagasi QR) berdiri di atas 4 tabel blueprint baru yang untuk pertama kalinya
   dipakai end-to-end di UI (`room_assignments`, `bus_assignments`, `bag_tags`,
   `bag_scans`) — perubahan perilaku aplikasi yang signifikan, bukan tambalan.
2. **Alur kerja operasional berubah permanen** — urutan kerja harian kini:
   Dokumen → Kesiapan → **Rooming → Bus → Bagasi** → Manifest → CSV; panel admin
   bertambah 3 halaman + 1 halaman cetak, sehingga pengguna lama perlu tahu ini
   adalah "MHUTU generasi berbeda" (2.x), bukan pembaruan kecil.
3. **Komponen infrastruktur baru**: QR generator ISO 18004 murni-PHP (port dari
   proyek KOMPRESA gunaracorp) — kemampuan platform baru yang nanti dipakai ulang
   (boarding manifest, portal jamaah).
4. **Tetap bertahap** — perjalanan versi: `v1.0.0` (fondasi 85 tabel) → `v1.1.0`
   (operasional harian) → `v1.2.0` (keuangan menyeluruh) → **`v2.0.0` (logistik
   perjalanan)** → berikutnya `v3.0.0` (ekosistem agen & muhdin.id). Satu batch =
   satu rilis = satu alasan. Tidak ada versi tanpa penyebab.

### Ditambahkan
- **Modul Rooming (kamar) — UI + logika lengkap:**
  - Matriks penugasan kamar per kloter (tombol SIMPAN SEKALIAN), upsert per
    jamaah, hotel default mengikuti paket.
  - **Deteksi bentrok kapasitas**: penghuni melebihi kapasitas tipe
    (Single 1 / Double 2 / Triple 3 / Quad 4) + deteksi **tipe kamar campur**.
  - Rekap penghuni per kamar dengan chip status (OK / LEBIH / TIPE CAMPUR).
- **Modul Bus & Seat Map:**
  - Armada per kloter (busNo, plat, pengemudi, kapasitas) disimpan sebagai
    baris `bus_assignments` dengan `bookingPilgrimId=0` — setia pada blueprint.
  - **Seat map visual** per bus (grid kursi, kursi terisi emas + nama jamaah).
  - **Deteksi bentrok kursi**: nomor kursi ganda dalam satu bus + kursi di luar
    kapasitas armada.
  - Penugasan kursi massal + validasi bus belum terdaftar (ditolak dengan alasan).
- **Modul Bagasi QR:**
  - **Bag tag per jamaah** (`bag_tags`) dengan kode `BT-yy-NNNNNN` dan payload
    `mhutu-bag-v1|{code}|{departureId}|{pilgrimId}` — idempoten (jamaah yang
    sudah punya tag tidak dibuat ulang).
  - **Generator QR ISO 18004 murni-PHP** (`app/qrcode.php`, port KOMPRESA):
    Reed–Solomon GF(2^8), 8 pola mask + penalti, PNG via GD — nol dependensi.
  - **Halaman cetak massal** siap print (grid 2 kolom, QR base64, aman
    page-break, tombol CETAK) di `/admin/operasional/bagasi/cetak/{depId}`.
  - **Scan muat/keluar** (`bag_scans`) via kamera HP (**BarcodeDetector API**,
    fallback input manual) — urutan dipatuhi: `dibuat → dimuat → dikeluarkan`;
    scan dobel/urutan salah **ditolak dengan pesan jelas**; hasil scan dikirim
    via sesi (tidak bocor di URL).
  - Statistik tag & scan (dibuat/dimuat/dikeluarkan + total scan in/out).
- **3 tombol aksi baru di papan operasional** (Rooming, Bus, Bagasi per kloter)
  + urutan kerja operasional diperbarui.
- **Migrasi formal `0004_batch3_logistik`**: sinkron schema + seed armada demo
  (Bus A) untuk kloter pertama bila belum ada armada.
- **5 aksi audit baru**: ROOM_ASSIGN_SAVE, BUS_FLEET_SAVE, BUS_ASSIGN_SAVE,
  BAG_TAG_GENERATE, BAG_SCAN — semua masuk rantai hash tamper-evident.

### Diubah
- Panel admin kini **24 halaman** (3 modul Batch 3 + 1 halaman cetak).
- README: 24 modul fitur, tabel panel admin, roadmap Batch 3 DONE, ringkasan
  EN/AR diperbarui, struktur folder.
- Codename rilis: MIZAN EMAS → **MUSAFIR TERATUR**.

### Diperbaiki
- Routing prefix `str_starts_with` pada halaman baru diganti regex tepat
  (`^/operasional/rooming/\d+$` dst) agar jalur POST `/save`, `/generate`,
  `/scan` tidak tertangkap handler view (bug ditemukan & dipatahkan oleh uji).

### Catatan uji
- Uji end-to-end lokal (SQLite + PHP 8.2): **Batch 3: 38 PASS / 0 FAIL**;
  regresi Batch 1 = **29 PASS / 0 FAIL**, Batch 2 = **50 PASS / 0 FAIL**
  — total **117 asersi** lulus dalam satu sesi uji yang sama.

## [1.2.0] — 2026-12-25 — MIZAN EMAS

Batch 2 selesai penuh: **Keuangan Menyeluruh**. *Mizan* (ميزان) = timbangan —
keseimbangan buku yang bisa dibuktikan, kini sampai ke buku besar, kurs valas,
dan deteksi anomali.

### Ditambahkan
- **Modul Keuangan Menyeluruh (Batch 2) — 4 modul admin baru + 1 editor:**
  - **Buku besar**: general ledger kronologis dari `journal_lines` (baca-saja),
    filter akun/periode/kata kunci, KPI debit vs credit (selisih Rp 0),
    **ekspor CSV** (UTF-8 BOM + separator titik-koma), dan **buku per akun**
    dengan saldo awal + saldo berjalan sesuai saldo normal akun.
  - **Editor garis invoice multi-baris**: ubah uraian/qty/harga per baris,
    tambah baris, pajak & diskon, rekomputasi total otomatis (transaksional);
    invoice yang sudah dibayar otomatis **terkunci** dengan alasan jelas.
  - **Fee channel pembayaran**: aturan fee per kanal (bps + fee tetap + hari
    settlement) 1:1 dengan blueprint (`fee_schedules` di-reshape ke bentuk
    blueprint via migrasi 0003), kalkulator instan per nominal, toggle
    aktif/nonaktif, seed 5 kanal standar.
  - **Kurs & revaluasi valas**: kurs manual terdokumentasi (sumber wajib
    dicatat) dengan riwayat berversi; eksposur PO supplier valas terbuka
    (kurs tertimbang); revaluasi 1-klik → **jurnal otomatis seimbang**
    (rugi: Dr 6-6800 / Cr 2-2100; laba: dibalik), kurs PO terkunci ke kurs
    baru agar idempoten, riwayat `revaluation_runs` lengkap dengan jurnalRef.
  - **Deteksi anomali**: 6 pola deterministik — DUP_PEMBAYARAN (referensi
    sama >1 receipt), PEMBAYARAN_LEBIH (total terima > net booking),
    KURS_LOMPAT (pergerakan >5%), KURS_PO_MELESEN (kurs PO vs kurs terbaru
    >5%), INVOICE_OVERDUE (lewat jatuh tempo belum lunas),
    JURNAL_TIDAK_SEIMBANG (pertahanan terakhir). Dedupe per (kind, refId)
    terbuka; alur tinjauan manusia: terbuka → ditinjau/diabaikan.
- **13 aksi audit baru**: INVOICE_LINES_UPDATE, FEE_CREATE, FEE_UPDATE,
  FEE_TOGGLE, FX_RATE_SET, REVALUATION_RUN, ANOMALY_SCAN, ANOMALY_RESOLVE,
  BUKUBESAR_EXPORT — semua masuk rantai hash tamper-evident.
- **Ikon SVG baru**: ledger, exchange, repeat, alert, calc (nol dependensi).
- **Migrasi formal `0003_batch2_keuangan`**: reshape `fee_schedules` ke bentuk
  blueprint (sadar-driver MySQL/SQLite), seed kurs SAR 4.300 & USD 15.800
  (bertanda WAJIB diganti kurs resmi berdokumen), seed 5 kanal fee, dan
  2 PO valas demo untuk uji revaluasi (dipanggil setelah `seed_data()` karena
  migrasi berjalan sebelum self-heal seeding).

### Diubah
- Panel admin kini **20 menu** (4 modul Batch 2 + editor invoice).
- README: 21 modul fitur, alur kerja keuangan (Mermaid), tabel panel admin,
  roadmap Batch 2 DONE, ringkasan EN/AR diperbarui.
- Codename rilis: MANIFEST BAROKAH → **MIZAN EMAS**.

### Diperbaiki
- Pemindaian invoice jatuh tempo: query HAVING non-agregat diganti subquery
  (kompatibel SQLite & MySQL).

### Catatan
- Uji end-to-end lokal (SQLite + PHP 8.2): **Batch 2: 50 PASS / 0 FAIL**;
  regresi Batch 1 tetap **29 PASS / 0 FAIL** — total 79 asersi.
- Seed kurs adalah **nilai demo** — produksi wajib mengganti dengan kurs
  resmi berdokumen (BI mid / nilai kontrak) sebelum revaluasi nyata.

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
