<div align="center">

<img src="docs/assets/banner-mhutu.svg" alt="MHUTU — Manajemen Haji & Umrah Terpadu Terpercaya" width="100%">

# MHUTU — Manajemen Haji dan Umrah Terpadu

**The World's Most Complete Pure-PHP Hajj & Umrah Management Platform**
**Dikembangkan & dioperasikan PT MHUTU GLOBAL SISTEM** — sistem resmi untuk arofahajj.com & kerja sama MoU muhdin.id

[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white&style=for-the-badge)](https://www.php.net/releases/8.2/)
[![Zero Framework](https://img.shields.io/badge/Framework-NONE%20(100%25%20PHP)-c9a227?style=for-the-badge)](#-mengapa-php-murni)
[![Zero Build](https://img.shields.io/badge/Build-NO%20BUILD%20STEP-1e7a46?style=for-the-badge)](#-instalasi-kilat)
[![MySQL](https://img.shields.io/badge/DB-MySQL%20%7C%20SQLite-4479A1?logo=mysql&logoColor=white&style=for-the-badge)](#-arsitektur)
[![cPanel Ready](https://img.shields.io/badge/Deploy-cPanel%20Git%201--Klik-F06A6A?logo=cpanel&logoColor=white&style=for-the-badge)](#-deployment-cpanel-git-auto-deploy)
[![License MIT](https://img.shields.io/badge/License-MIT-black?logo=opensourceinitiative&logoColor=white&style=for-the-badge)](LICENSE)
[![Version](https://img.shields.io/badge/v3.6.0-DAFTAR%20DAN%20DOKUMEN-e8c96a?style=for-the-badge)](CHANGELOG.md)

**Bahasa dokumentasi:** 🇮🇩 Indonesia (utama) · 🇬🇧 [English](#-english-quick-summary) · 🇸🇦 [العربية](#-ملخص-سريع-بالعربية)

*Satu bahasa. Satu server. Satu klik update. Nol drama.*

</div>

---

## Daftar Isi

- [Mengapa MHUTU Ada](#-mengapa-mhutu-ada)
- [Tiga Pilar Pembeda](#-tiga-pilar-pembeda-dari-blueprint-100x)
- [Fitur Lengkap (21 Modul)](#-fitur-lengkap-21-modul-terintegrasi)
- [Perbandingan Kemampuan](#-perbandingan-kemampuan)
- [Arsitektur](#-arsitektur)
- [Model Data: 86 Tabel](#-model-data-86-tabel-porting-penuh)
- [Instalasi Kilat](#-instalasi-kilat)
- [Deployment cPanel Git Auto-Deploy](#-deployment-cpanel-git-auto-deploy)
- [Panel Admin](#-panel-admin)
- [Sistem Tema Panel Admin](#-sistem-tema-panel-admin-v330--wajah-terpilih)
- [Kirim Email](#-kirim-email-v350--waktu-dan-kiriman)
- [Grafik Dashboard](#-grafik-dashboard-v350--waktu-dan-kiriman)
- [Tabel & Kotak Pilih](#-tabel--kotak-pilih-v360--daftar-dan-dokumen)
- [PDF Resmi](#-pdf-resmi-v360--daftar-dan-dokumen)
- [Portal Jamaah](#-portal-jamaah)
- [API Publik](#-api-publik)
- [Keamanan Berlapis](#-keamanan-berlapis)
- [Roadmap 14 Batch](#-roadmap-14-batch)
- [Struktur Proyek](#-struktur-proyek)
- [Referensi Konfigurasi](#-referensi-konfigurasi)
- [Pertanyaan Umum](#-pertanyaan-umum)
- [Pemecahan Masalah](#-pemecahan-masalah)
- [Kontribusi](#-kontribusi)
- [Lisensi](#-lisensi)

---

## 🕋 Mengapa MHUTU Ada

Menyelenggarakan ibadah umrah dan haji adalah **titipan yang mulia** — namun sistem
yang biasa dipakai penyelenggara: spreadsheet tercecer, keuangan sulit diaudit,
data jamaah saling tabrakan di beberapa Excel, dan kloter bergantung pada catatan
manual yang bisa hilang kapan saja.

MHUTU menjawabnya dengan keputusan yang berani dan sengaja:

| Keputusan | Alasan |
|---|---|
| **100% PHP murni — tanpa framework** | Pemilik bisa memahami & memelihara sendiri. Tidak ada Node.js, npm, composer, webpack, atau DevOps. |
| **Satu bahasa untuk semua** | Server (PHP), template (PHP), migrasi (PHP), CLI (PHP). Belajar sekali, jalan di mana-mana. |
| **Berjalan di hosting biasa** | Shared hosting cPanel standar — PHP 8.2 + MySQL. Tanpa VPS, tanpa Docker, tanpa serverless. |
| **Update = 1 klik** | cPanel Git Version Control menarik dari GitHub; script deploy aman + rollback 1-klik. |
| **Amanah yang bisa dibuktikan** | Audit trail tamper-evident + keuangan double-entry sejak baris pertama. |

> **Porting penuh**: MHUTU PHP di-build dari blueprint matang 81 model data
> (Next.js/Prisma, 14 batch spesifikasi, 530 test) dan diulang kembali dari nol
> menjadi PHP murni — tanpa satu pun file JavaScript framework.

---

## ⭐ Tiga Pilar Pembeda (dari Blueprint 100x)

### 1. 🛡️ Audit Trail Tamper-Evident

Setiap aksi penting dicatat dengan **rantai hash SHA-256**:

```
hash(n) = sha256( hash(n-1) # tenantId|entryNo|actor|role|action|entity|id|time|detail )
```

- Baris berikutnya menyimpan hash baris sebelumnya — baris pertama berancha ke `GENESIS`.
- Mengubah/menghapus catatan lama langsung di database = **rantai terputus = terdeteksi**.
- Dashboard & halaman Audit menampilkan status integritas real-time: `UTUH ✅` / `TERPUTUS ❌`.
- Aturan disiplin: koreksi selalu **menambah** baris baru, tidak pernah mengubah lama.

### 2. 💰 Keuangan Double-Entry Sejati

- Setiap jurnal **wajib seimbang**: Σ debit = Σ credit — sistem *menolak* jika tidak.
- Neraca saldo & laba-rugi dihitung **langsung dari jurnal** — angka tidak bisa "dibuat-baiki".
- COA seed 28 akun standar haji & umrah: aset, kewajiban, modal, pendapatan, HPP, beban.
- Rekonsiliasi otomatis: pembayaran → alokasi invoice → status booking → akrual komisi.

### 3. 📜 Kepatuhan Berversi

- Aturan regulasi disimpan sebagai **kebijakan berversi**: yurisdiksi (ID/Saudi/global),
  penerbit, tanggal efektif, pemilik review, URL sumber resmi.
- Modul lain merujuk versi kebijakan — **tidak ada aturan yang dikeraskan di kode**.
- Readiness check kloter dengan *hard blocker*: visa/tiket/hotel tidak siap = keberangkatan tertahan.

---

## 🏢 Identitas Legal & Ekosistem (v1.1.0)

MHUTU **bukan proyek anonim** — badan hukum dan kemitraannya resmi:

| Entitas | Peran | Bukti |
|---|---|---|
| **PT MHUTU GLOBAL SISTEM** | Badan hukum pengembang & pengelola sistem | Entitas korporat — akuntabilitas, keamanan data, kelangsungan jaminan |
| **muhdin.id** | Mitra MoU resmi | **Memfasilitasi SELURUH anggota muhdin.id dari hulu ke hilir** — rekrutmen jamaah, pendampingan, manasik, penyelenggaraan perjalanan ibadah |
| **arofahajj.com** | Pengguna sistem | MHUTU menjadi tulang punggung operasional — dari katalog paket sampai manifest keberangkatan |

> **MHUTU = Manajemen Haji dan Umrah Terpadu.** Nama sistem, janji produk, dan
> struktur legalnya berjalan seiring: satu sistem untuk seluruh rantai layanan
> perjalanan ibadah — dari lead pertama sampai jamaah kembali dengan selamat.
>
> Ekosistem ini juga tampil publik di storefront: bar legal di landing page +
> seksi "Legalitas & Ekosistem" di halaman Tentang (3 bahasa: ID/EN/AR).

---

## 🚀 Fitur Lengkap (27 Modul Terintegrasi)

| # | Modul | Status | Detail |
|---|---|---|---|
| 1 | **Manajemen Jamaah** | ✅ Penuh | CRUD, pencarian, dokumen per jamaah (6 jenis), riwayat booking, paspor ter-mask |
| 2 | **Katalog Paket** | ✅ Penuh | Multibahasa ID/EN/AR, hotel Makkah-Madinah, maskapai, harga, slug SEO |
| 3 | **Keberangkatan (Kloter)** | ✅ Penuh | Kapasitas, terisi, sisa kursi real-time, sales cutoff, status 5 tahap |
| 4 | **Operasional Harian** ⭐ v1.1.0 | ✅ Penuh | **Checklist dokumen matriks per kloter · papan kesiapan (readiness) dengan hard blocker · generator manifest berversi + checksum SHA-256 + deteksi konflik otomatis · ekspor CSV jamaah untuk bandara/hotel** |
| 5 | **Rooming (Kamar)** ⭐ v2.0.0 | ✅ Penuh | **Penugasan kamar massal per kloter · deteksi bentrok kapasitas (Single 1/Double 2/Triple 3/Quad 4) · deteksi tipe kamar campur · rekap penghuni per kamar** |
| 6 | **Bus & Seat Map** ⭐ v2.0.0 | ✅ Penuh | **Armada per kloter (plat, pengemudi, kapasitas) · seat map visual per bus · deteksi kursi ganda & di luar kapasitas · penugasan kursi massal** |
| 7 | **Bagasi QR** ⭐ v2.0.0 | ✅ Penuh | **Bag tag per jamaah dengan QR `mhutu-bag-v1` murni-PHP (ISO 18004) · cetak massal siap print · scan muat/keluar via kamera HP (BarcodeDetector) atau manual · urutan scan dipatuhi** |
| 8 | **Komisi Tier Kumulatif** ⭐ v3.0.0 | ✅ Penuh | **Tier berbasis akumulasi penjualan tahun berjalan (Silver/Gold/Platinum + kustom) · akrual otomatis saat pembayaran direkonsiliasi · tier khusus agen menang atas global** |
| 9 | **Jaringan Downline 3 Level** ⭐ v3.0.0 | ✅ Penuh | **Pohon jaringan visual · share komisi L1/L2/L3 otomatis ke upline · tata kelola usulan perubahan dengan approval 2 level (jejak nama & waktu per level)** |
| 10 | **Portal Agen & PPh 23** ⭐ v3.0.0 | ✅ Penuh | **Target vs realisasi tahunan (progress bar) · KPI komisi & tier · rekap SPT Masa PPh 23 per agen + ekspor CSV siap DJP** |
| 11 | **Vault Dokumen SHA-256** ⭐ v3.1.0 | ✅ Penuh | **Hash SHA-256 dari isi berkas sebagai identitas dokumen · blokir 38 ekstensi berbahaya + daftar putih 18 ekstensi · verifikasi hash ulang setiap unduhan (INTEGRITAS GAGAL = diblokir + audit) · terikat jamaah · verifikasi staf 3 status** |
| 12 | **Booking** | ✅ Penuh | Multi-jamaah, diskon, agen, 5 status, nilai otomatis dari paket |
| 13 | **Invoice & Faktur** | ✅ Penuh | Terbitkan dari booking, nomor otomatis, faktur cetak/PDF, jatuh tempo |
| 14 | **Pembayaran & Rekonsiliasi** | ✅ Penuh | 4 kanal, alokasi otomatis ke invoice, update status booking, jejak audit |
| 15 | **Keuangan Double-Entry** | ✅ Penuh | Jurnal wajib seimbang, COA 28 akun, posting manual, neraca + laba rugi |
| 16 | **Buku Besar** ⭐ v1.2.0 | ✅ Penuh | **General ledger kronologis · buku per akun dengan saldo berjalan sesuai saldo normal · filter akun/periode/kata kunci · ekspor CSV berversi audit** |
| 17 | **Kurs & Revaluasi Valas** ⭐ v1.2.0 | ✅ Penuh | **Kurs manual terdokumentasi (SAR/USD/MYR/EGP) · eksposur PO valas terbuka · revaluasi 1-klik → jurnal rugi/laba kurs otomatis seimbang · riwayat revaluasi berversi** |
| 18 | **Fee Channel Pembayaran** ⭐ v1.2.0 | ✅ Penuh | **Aturan fee per channel (bps + tetap + settlement) · kalkulator fee instan · toggle aktif/nonaktif · seed 5 kanal standar** |
| 19 | **Deteksi Anomali** ⭐ v1.2.0 | ✅ Penuh | **6 pola deterministik: pembayaran ganda, overpayment, lompatan kurs, kurs PO meleset, invoice jatuh tempo, jurnal timpang · keputusan tetap manusia** |
| 20 | **Agen & Komisi** | ✅ Penuh | 3 mode komisi (bps/fixed/**tiered kumulatif**) — akrual otomatis saat pembayaran direkonsiliasi, share downline 3 level, target vs realisasi, PPh 23 |
| 21 | **Audit Trail** | ✅ Penuh | Rantai hash SHA-256 + verifikator integritas + 20+ jenis aksi tercatat |
| 22 | **Keamanan Pengguna** | ✅ Penuh | bcrypt, throttle login, idle timeout, peran (5 role), riwayat sandi (data) |
| 23 | **Portal Jamaah OTP & QR Boarding** ⭐ v3.2.0 | ✅ Penuh | **Login OTP 6 digit (hash SHA-256+pepper, sekali pakai, 10 menit, terkunci 5× salah, batas 5 req/jam) · telepon dicocokkan PENUH · halaman status 7 seksi: dokumen, tagihan + progress bar, itinerary, rooming, bus, bagasi · QR boarding pass ber-checksum siap cetak · monitor admin OTP + audit portal** |
| 24 | **API Publik REST** | ✅ Penuh | 5 endpoint JSON, rate limit 120/menit, API key opsional |
| 25 | **Pembelian 3-Way Match** ⭐ v3.1.0 | ✅ Penuh | **PO bergaris (nilai = Σ qty×harga, tak bisa diketik) · Goods Receipt parsial/penuh dengan guard over-receipt · faktur supplier bergaris · mesin match explainable per garis (cocok/parsial/selisih + alasan) · faktur SELISIH diblokir dari pembayaran · bayar = jurnal otomatis AUTO_SUPPLIER_PAY** |
| 26 | **Gudang & Mutasi Stok** ⭐ v3.1.0 | ✅ Penuh | **Satu pintu mutasi MASUK/KELUAR/MUTASI antar gudang (2 jejak 1 referensi)/PENYESUAIAN · stok tak pernah minus · balanceAfter tiap baris · gudang bertambah · stok rendah ditandai** |
| 27 | **Stock Opname** ⭐ v3.1.0 | ✅ Penuh | **Hitung fisik per gudang · selisih sistem-vs-fisik otomatis jadi PENYESUAIAN berjejak · tiga angka jujur (sistem, fisik, selisih) berdampingan** |
| 18 | **SaaS Multi-Tenant** | 🟡 Fondasi | Tabel + plan BASIC/PRO/ENTERPRISE seeded, isolation per tenantId siap |
| 19 | **Gudang & Supplier** | ✅ **v3.1.0** | 12 tabel + UI penuh (PO bergaris, 3-way match, mutasi, opname) — selesai Batch 5 |
| 20 | **HRIS & Payroll** | 🟡 Skema | 6 tabel siap (karyawan, absensi, cuti, payroll + PPh 21 TER) — Batch 7 |
| 21 | **Kepatuhan & Vault** | 🟡 Sebagian | Policy engine, lisensi, compliance calendar — vault hash ✅ selesai Batch 5 |

### Alur Kerja Operasional Harian (Batch 1)

```mermaid
flowchart LR
    A["Kloter dibuat"] --> B["Checklist Dokumen<br/>matriks jamaah × 6 dokumen"]
    B --> C["Papan Kesiapan<br/>visa · tiket · hotel · kit · manasik · bus"]
    C --> D{"Hard blocker<br/>ready semua?"}
    D -- "ya" --> E["GENERATE MANIFEST<br/>snapshot + checksum SHA-256"]
    D -- "belum" --> F["Konflik tercatat<br/>otomatis di manifest"]
    F --> E
    E --> G["Ekspor CSV<br/>bandara · hotel"]
```

- **Checklist dokumen**: satu halaman matriks (jamaah × paspor/visa/foto/KTP/vaksin/manasik),
  ubah status langsung per sel, SIMPAN SEKALIAN — setiap perubahan masuk audit trail.
- **Papan kesiapan**: status READY / AT RISK / BLOCKED per item + penanda **hard blocker**;
  banner hijau `SIAP BERANGKAT` / merah `BELUM SIAP` dihitung otomatis; item kustom bisa ditambah/dihapus.
- **Manifest berversi**: setiap generate = versi baru (v1, v2, …) yang **tidak pernah ditimpa**;
  sistem mendeteksi konflik (dokumen belum terverifikasi, booking belum confirmed,
  paspor kedaluwarsa sebelum keberangkatan, hard blocker belum ready) dan mengunci semuanya
  dengan checksum SHA-256 — data berubah 1 karakter = checksum berubah = manipulasi terbaca.
- **Ekspor CSV**: satu klik unduh daftar jamaah kloter (UTF-8 BOM, siap dibuka Excel,
  separator titik-koma ramah Excel Indonesia) — setiap unduhan tercatat di audit.

### Alur Kerja Keuangan Menyeluruh (Batch 2)

```mermaid
flowchart LR
    A["Invoice terbit"] --> B["Edit garis multi-baris\n(rekomputasi total otomatis)"]
    B --> C["Pembayaran masuk\nalokasi otomatis"]
    C --> D["Jurnal double-entry\nwajib seimbang"]
    D --> E["BUKU BESAR\nkronologis + saldo berjalan"]
    E --> F{"Pindai anomali\n6 pola deterministik"}
    F -- "bersih" --> G["Laporan siap audit"]
    F -- "bendera" --> H["Manusia meninjau\n→ ditinjau / diabaikan"]
    H --> G
    I["Kurs manual terdokumentasi"] --> J["Revaluasi PO valas\njurnal rugi/laba kurs"]
    J --> D
```

- **Buku besar**: turunan baca-saja dari `journal_lines` — tidak ada koreksi manual;
  buku per akun menghitung **saldo berjalan** sesuai saldo normal (debit-normal vs credit-normal).
- **Kurs manual**: setiap kurs WAJIB mencatat sumber (mis. “BI mid 25/12” atau lampiran kontrak PO)
  — prinsip *explainable accounting*. Revaluasi menutup eksposur PO dengan jurnal otomatis:
  rugi → Dr Beban Lain-lain / Cr Utang Supplier; laba → dibalik. Kurs PO terkunci ke kurs baru
  agar jalan berikutnya tidak menghitung selisih yang sama dua kali (idempoten).
- **Fee channel**: `fee = nominal × bps/10.000 + fee tetap` — seed 5 kanal (transfer BCA,
  VA Mandiri/BNI, tunai, gateway 2,9% + Rp2.500). Kalkulator instan per nominal.
- **Anomali**: bendera **tidak pernah mengubah data otomatis** — hanya menandai;
  keputusan manusia tercatat (ditinjau/diabaikan) di audit trail tamper-evident.

**Bonus lintas modul:** 🌐 i18n 3 bahasa + RTL penuh · 📊 dashboard grafik SVG animasi ·
📱 responsif + PWA-ready · 🧰 installer web 3 langkah · 🩺 health check ·
📜 log JSONL terpusat · 🔁 migrasi formal · 🗄️ MySQL **dan** SQLite (demo) ·
🚀 deploy/rollback 1-klik · 🤖 CI GitHub Actions.

---

## ⚔️ Perbandingan Kemampuan

Dibandingkan pola umum platform travel haji-umrah di Indonesia (ERP SaaS generik,
aplikasi Next.js/Laravel dengan banyak bahasa, atau sistem spreadsheet):

| Kemampuan | MHUTU PHP | ERP SaaS Umum | Spreadsheet Manual |
|---|---|---|---|
| Audit trail tamper-evident | ✅ Rantai hash SHA-256 | ❌/🟡 log biasa | ❌ |
| Keuangan double-entry dari jurnal | ✅ Wajib seimbang | 🟡 bervariasi | ❌ |
| Kepatuhan berversi (yurisdiksi + review) | ✅ Policy engine | ❌ | ❌ |
| Bahasa stack yang harus dipelajari | **1 (PHP)** | 3-5 (TS/React/SQL/infra) | 0 tapi rawan |
| Jalankan di shared hosting cPanel | ✅ | ❌ umumnya butuh VPS | ✅ |
| Update via cPanel Git 1-klik + rollback | ✅ Bawaan | ❌ | ❌ |
| Kloter + readiness hard blocker | ✅ | 🟡 | 🟡 manual |
| Komisi dari dana terekonsiliasi | ✅ | 🟡 | ❌ |
| Buku besar + revaluasi valas + deteksi anomali | ✅ bawaan v1.2.0 | 🟡 modul tambahan | ❌ |
| Multi-bahasa + Arab RTL | ✅ 3 bahasa | 🟡 | ❌ |
| Biaya infrastruktur bulanan | 💸 Rp0 (hosting ada) | 💸💸💸 SaaS fee | 💸 |

> Filosofinya: **fitur sekelas ERP, kesederhanaan sekelas file tunggal.**

---

## 🏛️ Arsitektur

```mermaid
flowchart LR
    B[Browser] --> H[".htaccess<br/>security + rewrite"]
    H --> F["index.php<br/>Front Controller"]
    H --> A["admin/index.php"]
    H --> J["api/index.php"]
    subgraph APP["app/ — PHP murni"]
        BS["bootstrap.php<br/>config · session · i18n"]
        HP["helpers.php<br/>e() · CSRF · audit()"]
        SC["schema.php<br/>86 tabel dual-driver"]
        MD["models.php<br/>prepared statements"]
    end
    F --> APP
    A --> APP
    J --> MD
    APP --> DB[("MySQL 8 / MariaDB<br/>produksi cPanel")]
    APP --> SQ[("SQLite<br/>demo lokal")]
    APP --> LG["data/logs/app.log<br/>JSONL terpusat"]
```

**Stack lengkap:**

| Lapisan | Teknologi | Catatan |
|---|---|---|
| Bahasa | PHP 8.2 (min 8.1) | `declare(strict_types=1)` di semua file |
| Database | MySQL 8/MariaDB + PDO | fallback SQLite otomatis (mode demo) |
| Server web | Apache + mod_rewrite | bridge nginx/built-in tersedia |
| Frontend | HTML5 + CSS vanilla + JS vanilla | animasi CSS/SVG; pustaka UI di-vendor di `assets/vendor/` (baris Grafik, Tabel) — tanpa CDN |
| Grafik | SVG inline (fallback) + Apache ECharts 6.1.0 di-vendor (`assets/vendor/`) | interaktif di dashboard, sadar mode gelap; tanpa ECharts SVG tetap tampil |
| Email | PHPMailer 7.5.3 di-vendor di `app/lib/` | satu-satunya pustaka PHP runtime (LGPL-2.1, tanpa Composer, berkas tak diubah, hash tercatat); bawaan mode SPOOL — tanpa pengiriman nyata |
| Tabel & pilihan | DataTables 3.1.8 + Tom Select 2.7.0 di-vendor (`assets/vendor/`) | urut/cari 26 tabel daftar, 14 kotak pilih dapat dicari; hanya dimuat di halaman yang memakainya; tanpa JS tetap HTML biasa |
| Dokumen PDF | FPDF 1.9.0 di-vendor di `app/lib/` | faktur & kwitansi PDF (QR, terbilang) untuk arsip/cetak + lampiran email; tanpa FPDF panel tetap tampil |
| CI | GitHub Actions | `php -l` semua file · smoke test seed SQLite · analisis statis PHPStan · uji unit PHPUnit · uji e2e (tema + email + 6 batch) + keutuhan vendor |

---

## 🗃️ Model Data: 86 Tabel (Porting Penuh)

Porting 1:1 dari blueprint Prisma (81 model) + 3 tabel sistem + 1 tabel kontak + 1 tabel email (`mail_log`, v3.5.0).

<details>
<summary><b>📋 Klik untuk membuka daftar lengkap 86 tabel</b></summary>

**Inti SaaS & Keamanan** — `tenants` · `users` · `user_sessions` · `mfa_backup_codes` · `password_histories` · `subscription_plans` · `tenant_subscriptions`

**CRM & Jamaah** — `leads` · `crm_activities` · `pilgrims` · `document_items` · `consents` · `vault_files`

**Agen & Komisi** — `agents` · `commission_tiers` · `commissions` · `commission_structures` · `commission_change_requests`

**Paket & Keberangkatan** — `packages` · `departures` · `readiness_checks` · `room_assignments` · `bus_assignments` · `manifest_versions` · `bag_tags` · `bag_scans` · `kit_requirements` · `survey_responses`

**Booking & Tagihan** — `bookings` · `booking_pilgrims` · `invoices` · `invoice_lines` · `receipts` · `allocations` · `refunds`

**Keuangan** — `journal_entries` · `journal_lines` · `accounts` · `fx_rates` · `revaluation_runs` · `fee_schedules` · `anomaly_flags`

**Supplier & Gudang** — `suppliers` · `supplier_orders` · `supplier_order_lines` · `goods_receipts` · `goods_receipt_lines` · `supplier_invoices` · `supplier_invoice_lines` · `supplier_payments` · `warehouses` · `inventory_items` · `stock_movements` · `stock_opnames` · `stock_opname_lines` · `fixed_assets` · `depreciation_runs`

**HRIS** — `employees` · `attendance_records` · `leave_requests` · `job_candidates` · `payroll_runs` · `payroll_items`

**Kepatuhan & Sistem** — `licenses` · `compliance_items` · `policy_items` · `audit_events` · `audit_archives` · `case_files` · `case_updates` · `outbox_events` · `config_items` · `onboarding_tasks` · `notifications` · `broadcast_messages` · `sop_documents` · `action_drafts` · `portal_otps` · `retention_runs` · `annual_plans` · `annual_plan_targets` · `annual_plan_lenses` · `settings` · `migrations` · `contact_messages`

</details>

---

## ⚡ Instalasi Kilat

### Jalur A — cPanel Git (REKOMENDASI, untuk pemilik non-teknis)

```mermaid
flowchart LR
    A[cPanel<br/>MySQL Databases] --> B[cPanel<br/>Git Version Control<br/>clone dari GitHub]
    B --> C[Pull or Deploy<br/>Update from Git]
    C --> D[Deploy HEAD Commit]
    D --> E[Buka /install.php<br/>isi DB + akun admin]
    E --> F[Hapus install.php<br/>SELESAI — live!]
```

Lengkap bergambar tombol-per-tombol: **[docs/PANDUAN-CPANEL-GIT.md](docs/PANDUAN-CPANEL-GIT.md)**

### Jalur B — Manual FTP

1. Unduh repo → upload ke `public_html` (biarkan `config.php` tidak ada).
2. Buat database MySQL di cPanel → jalankan `https://domain/install.php`.
3. Ikuti installer 3 langkah. Selesai.

### Jalur C — Local Development (server bawaan PHP)

```bash
git clone https://github.com/gunaracorp/mhutu-php.git
cd mhutu-php
php -S localhost:8000 router.php
# buka http://localhost:8000 → diarahkan ke installer
# pilih driver SQLite saat install → tanpa MySQL pun jalan!
```

> 💡 **Mode SQLite** membuat demo jalan di laptop tanpa MySQL — pas untuk
> mencoba sebelum naik ke hosting.

### Setelah Instalasi

| URL | Fungsi |
|---|---|
| `https://domain/` | Landing animasi + katalog paket |
| `https://domain/portal` | Portal jamaah OTP (login kode booking + OTP 6 digit) |
| `https://domain/admin` | Panel admin (login pakai akun installer) |
| `https://domain/api/health` | API status |
| `https://domain/cek-mhutu.php` | Diagnosa server (hapus setelah yakin) |

Data awal tersedia otomatis: 4 paket ibadah, 4 kloter, 3 agen, 6 jamaah contoh,
booking + invoice + pembayaran contoh, jurnal pembuka seimbang, COA 28 akun —
supaya semua grafik dan laporan langsung hidup. **Ganti dengan data asli Anda
lalu hapus seed saat go-live.**

---

## 🚀 Deployment cPanel Git Auto-Deploy

File kunci:

```
.cpanel.yml          ← titik masuk cPanel Git (WAJIB di root repo)
.cpanel/deploy.sh    ← arsip rilis lama (retensi 5) + rsync aman ke public_html
.cpanel/rollback.sh  ← rollback 1-klik (interaktif / --ya / <timestamp>)
.cpanel/autopull.sh  ← cron helper: deploy otomatis tiap interval
```

**Yang dijamin TIDAK tersentuh deploy:** `config.php` (kredensial), database
SQLite, `data/uploads/`, `data/logs/`, `data/cache/`, `.git/`.

**Rollback darurat** (cPanel → Terminal):

```bash
/bin/bash .cpanel/rollback.sh          # daftar arsip → pilih nomor
/bin/bash .cpanel/rollback.sh --ya     # langsung ke rilis sebelumnya
```

---

## 🧑‍💼 Panel Admin

20 modul, semuanya hidup dengan data seed:

| Menu | Isi |
|---|---|
| Dashboard | 6 KPI (jamaah, booking, penjualan, dana, komisi, invoice) + grafik SVG tren 14 hari + **status integritas rantai hash** + aktivitas terbaru |
| Jamaah | CRUD + pencarian + detail (dokumen 6 jenis, riwayat booking) |
| Paket | CRUD multibahasa (ID/EN/AR), hotel, maskapai, harga |
| Keberangkatan | CRUD kloter, kapasitas vs terisi, sisa kursi otomatis |
| Operasional ⭐ Batch 1 | Hub checklist dokumen · papan kesiapan · manifest berversi · CSV kloter |
| Rooming ⭐ v2.0.0 | Penugasan kamar massal · deteksi bentrok kapasitas · rekap penghuni per kamar |
| Bus & Kursi ⭐ v2.0.0 | Armada (plat/pengemudi/kapasitas) · seat map visual · deteksi kursi ganda |
| Bagasi QR ⭐ v2.0.0 | Tag QR per jamaah · cetak massal · scan muat/keluar (kamera/manual) · status dipatuhi |
| Booking | Multi-jamaah, agen, diskon, nilai otomatis, detail lengkap |
| Invoice | Terbitkan dari booking + faktur siap cetak/PDF + **editor garis multi-baris (Batch 2)** |
| Pembayaran | Catat + **rekonsiliasi otomatis** (alokasi, status, komisi) |
| Jurnal Umum | Posting double-entry — sistem **menolak** jurnal timpang |
| Buku Besar ⭐ Batch 2 | General ledger + buku per akun (saldo berjalan) + filter + CSV |
| Kurs & Revaluasi ⭐ Batch 2 | Kurs manual terdokumentasi + revaluasi PO valas + riwayat |
| Fee Pembayaran ⭐ Batch 2 | Aturan fee per channel + kalkulator + toggle |
| Anomali ⭐ Batch 2 | Pindai 6 pola + tinjauan manusia (ditinjau/diabaikan) |
| Agen | 3 mode komisi, PPh 23, target tahunan |
| Komisi | Daftar terakrual → tandai dibayar |
| Komisi Tier ⭐ v3.0.0 | Editor tier kumulatif tahunan + akrual otomatis (tiered/rate/fixed) + share downline L1–L3 |
| Permintaan Komisi ⭐ v3.0.0 | Usulan perubahan bps/level → approval L1 → L2 → diterapkan otomatis (jejak 2 level) |
| SPT PPh 23 ⭐ v3.0.0 | Rekap per agen (bruto, potongan, netto) + ekspor CSV siap DJP |
| Downline Agen ⭐ v3.0.0 | Pohon 3 level + target vs realisasi YTD + ajukan perubahan struktur |
| Vault Dokumen ⭐ v3.1.0 | Upload ber-hash SHA-256 + blokir tipe berbahaya + verifikasi hash saat unduh |
| Pembelian & Supplier ⭐ v3.1.0 | PO bergaris + GR + faktur + papan 3-way match explainable + pembayaran supplier |
| Gudang & Inventori ⭐ v3.1.0 | Item + mutasi MASUK/KELUAR/MUTASI/PENYESUAIAN + gudang + riwayat balanceAfter |
| Stock Opname ⭐ v3.1.0 | Hitung fisik per gudang → selisih otomatis dipesuaikan berjejak |
| Audit Trail | Semua event + verifikasi rantai hash |
| Laporan | Neraca saldo, laba-rugi, ringkasan operasional |
| Pengguna | Kelola akun + peran + reset sandi |
| Pengaturan | Identitas, kontak, SEO, statistik, API key, maintenance, audit on/off |
| Tampilan & Tema ⭐ v3.3.0 | Pilih tema panel — MHUTU Klasik / AdminLTE 4 / Gentelella — pribadi atau default sistem (DIREKTUR), mode gelap |
| Log Sistem | Log JSONL 120 baris terakhir |

---

## 🎨 Sistem Tema Panel Admin (v3.3.0 — WAJAH TERPILIH)

Panel admin punya **tiga tema** yang bisa dipilih admin — tanpa build, tanpa CDN, dan tanpa
mengubah satu pun file view. Dua tema open-source populer dipasang dari dist resmi (MIT),
lisensi disertakan dan SHA-256 setiap file tercatat (`themes/*/README.md`).

| Tema | Upstream | Dasar | Kekuatan | Mode gelap |
|---|---|---|---|---|
| **MHUTU Klasik** (bawaan) | — | CSS milik sendiri | ringan, navy & emas | — |
| **AdminLTE 4** | [ColorlibHQ/AdminLTE](https://github.com/ColorlibHQ/AdminLTE) 4.10.6 · Bootstrap 5.3.9 | vanilla JS | sidebar treeview + **filter menu**, layar penuh, menu warna terang/gelap/otomatis | ✓ |
| **Gentelella 2026 v4** | [ColorlibHQ/gentelella](https://github.com/ColorlibHQ/gentelella) 4.2.2 | vanilla JS, tanpa Bootstrap | **palet perintah Ctrl+K** berisi 29 modul MHUTU, sidebar rail, laci seluler | ✓ |

- **Cara pakai:** menu admin **Tampilan & Tema** → pratinjau → pilih *Hanya saya* atau *Semua admin* (role DIREKTUR). Perubahan tercatat di audit trail.
- **Aman secara desain:** default sistem tetap MHUTU Klasik; tema dengan aset hilang/rusak otomatis jatuh ke tema bawaan; jalur pemulihan `/admin/?theme=mhutu` selalu hidup.
- **Konten tidak berubah:** 55 view memakai satu stylesheet konten (`admin-content.css`) yang "diperkuat" terhadap reset Bootstrap/Gentelella, lalu dijembatani tiap tema (`bridge.css`) — termasuk mode gelap.

```bash
php tests/setup-demo.php --force --theme=adminlte   # DB demo SQLite + 2 akun uji + tema default
php -S 127.0.0.1:8077 router.php                    # → http://127.0.0.1:8077/admin/tema
bash tests/test-themes-e2e.sh                        # 120 asersi (shell, izin, fallback, JSON island, keluar sesi, tanggal Hijriah, grafik dashboard, tabel & kotak pilih)
bash tests/test-pdf-e2e.sh                           # PDF (v3.6.0): unduhan faktur & kwitansi, tepi id/tenant/login, audit, lampiran email, tautan panel — 41 asersi (37 di CI)
```

Rincian arsitektur, cara menambah tema, keterbatasan yang jujur: **[docs/TEMA.md](docs/TEMA.md)**.
Rujukan pustaka open-source berikutnya yang layak dipakai: **[docs/OPEN-SOURCE-RADAR.md](docs/OPEN-SOURCE-RADAR.md)**.

---

## 📧 Kirim Email (v3.5.0 — WAKTU DAN KIRIMAN)

Email lewat **PHPMailer 7.5.3 di-vendor** (`app/lib/PHPMailer/`, LGPL-2.1, tanpa Composer, berkas
tidak diubah; tiap berkas tercatat SHA-256 + hash blob Git dan diperiksa CI). Fungsi `mail()` bawaan
PHP tidak dipakai. **Bawaan mode SPOOL: pesan hanya ditulis ke berkas — tidak ada email nyata yang
terkirim** sampai DIREKTUR menyetel SMTP. Tabel `mail_log` mencatat tiap percobaan; kegagalan kirim juga masuk audit trail.

- **Pemicu:** mencatat pembayaran → kwitansi ke email tiap jamaah pada booking (kegagalan email tak
  menggagalkan pencatatan); tombol *Kirim Email Uji* di `Pengaturan → Email & SMTP` (hanya DIREKTUR).
- **Aman secara desain:** injeksi header dinetralkan (CR/LF dilipat), sandi SMTP tidak pernah
  dirender, `data/` (termasuk antrean email) tidak dapat diambil lewat web, mode SMTP tanpa host
  jatuh ke SPOOL — tidak pernah kirim ke "tujuan mana pun" secara diam-diam.
- **Rahasia:** `MHUTU_SMTP_PASS` lewat environment, `SetEnv`, atau berkas `env_file` di `config.php`.

Uji: unit `MailTest` (10 uji), e2e `tests/test-mail-e2e.sh` (61 asersi: spool/off/**SMTP sungguhan ke
SMTP tiruan lokal**/port tertutup/kait kwitansi/peran/CSRF), `tests/vendor-check.php`. Panduan lengkap:
**[docs/EMAIL.md](docs/EMAIL.md)**.

---
## 📊 Grafik Dashboard (v3.5.0 — WAKTU DAN KIRIMAN)

Dua grafik interaktif di Dashboard: **tren 14 hari** (batang nilai booking + garis pembayaran
ter-rekonsiliasi) dan **status booking** (donat), di atas **Apache ECharts 6.1.0 di-vendor**
(`assets/vendor/echarts/`, Apache-2.0, tanpa CDN, hash tercatat — dimuat **hanya** di Dashboard).

- **Bertahap & selalu terbaca**: tanpa JavaScript/ECharts, grafik batang SVG + tabel data tetap tampil.
- **Ikut tema**: warna diambil dari variabel CSS tema dan digambar ulang saat mode gelap berganti
  (tema bawaan, AdminLTE, Gentelella). Data disiapkan server sebagai JSON (`app/charts.php`).

Uji: unit `ChartTest` (6), asersi e2e di `tests/test-themes-e2e.sh`, `tests/browser-charts-check.sh` (Chrome).

---
## 🗂️ Tabel & Kotak Pilih (v3.6.0 — DAFTAR DAN DOKUMEN)

Daftar admin bisa **diurutkan & dicari** (DataTables 3.1.8 di-vendor) dan formulir dengan daftar panjang memakai
**kotak pilih yang bisa dicari** (Tom Select 2.7.0 di-vendor) — keduanya di `assets/vendor/`, tanpa CDN, hash tercatat.

- **Ringan & bertahap**: aset hanya dimuat di halaman yang memakainya (`data-mhutu-table` / `data-mhutu-select`);
  tanpa JavaScript tabel tetap terbaca dan `<select>` tetap berfungsi. Paginasi daftar tetap milik server.
- **Kenal data MHUTU**: tanggal `dd-mm-yyyy`/ISO, "2 Januari 2027", angka `Rp 1.234.567` / `12,5%` terurut benar.
- **Ikut tema**: warna lewat token CSS dari variabel tema (tema bawaan, AdminLTE, Gentelella — terang & gelap).

Uji: unit `UiAssetsTest`, Node `tests/js/tables-detectors.js`, 18 asersi e2e di `tests/test-themes-e2e.sh`,
`tests/browser-ui-check.sh` (Chrome).

---
## 📄 PDF Resmi (v3.6.0 — DAFTAR DAN DOKUMEN)

**Faktur** dan **kwitansi pembayaran** sebagai PDF baku — **FPDF 1.9.0 di-vendor** di `app/lib/fpdf/`
(tanpa Composer, berkas tak diubah, hash blob Git tercatat), disusun `app/pdf.php` dengan kop, kaki, dan
warna MHUTU.

- **Kwitansi**: nama jamaah, jumlah, kanal, terbilang bahasa Indonesia, **kode QR** verifikasi, tempat
  meterai, dua blok tanda tangan; status selain terkonsiliasi ditandai "BELUM SAH".
- **Faktur**: tabel item, subtotal/pajak/diskon/total/dibayar/sisa, lanjut halaman bila item panjang.
- Unduh dari halaman faktur (*Unduh PDF*), daftar tagihan, dan daftar pembayaran (*Kwitansi PDF*); tiap
  unduhan tercatat di audit trail. Email kwitansi **dilampirkan PDF**-nya.
- Teks dari database disanitasi (tanpa karakter kendali, dibatasi CP1252 font inti); FPDF hilang → panel
  tetap menampilkan halaman HTML dan email tetap terkirim tanpa lampiran.

Uji: unit `PdfTest`, `tests/test-pdf-e2e.sh` (bila ada `qpdf`/`pdftotext`: validitas pembaca umum + teks).

---
## 🕌 Portal Jamaah OTP (v3.2.0 — JAMAAH TERHUBUNG)

Halaman publik `/portal` kini memakai **login OTP 6 digit** — tanpa password,
tanpa ribet, tapi jauh lebih kuat dari sekadar cek 4 digit:

1. **Langkah 1 — Masuk**: jamaah memasukkan **kode booking + nomor telepon**.
   Telepon dicocokkan **PENUH** (dinormalisasi 62→0) dengan salah satu jamaah
   di booking — bukan 4 digit terakhir seperti portal lama.
2. **Langkah 2 — OTP**: kode 6 digit dikirim via **WhatsApp gateway**
   (produksi) atau ditampilkan di halaman verifikasi dalam **mode demo**
   (uji/demo tanpa gateway). OTP disimpan sebagai **hash SHA-256 + pepper**,
   sekali pakai, kedaluwarsa 10 menit, **terkunci setelah 5 kali salah**,
   maksimal **5 permintaan per nomor per jam**.
3. **Langkah 3 — Status lengkap** (`/portal/status`, hanya baca):
   - **Rencana perjalanan** — paket, kloter, tanggal, hotel Makkah/Madinah, maskapai
   - **Jamaah & dokumen** — chip status 6 dokumen per jamaah + dokumen ber-hash di vault
   - **Tagihan & pembayaran** — invoice, bukti bayar, progress bar terbayar, sisa tagihan
   - **Rooming** — nomor kamar, tipe, hotel · **Bus & kursi** · **Bagasi** — kode tag
   - **QR boarding pass** (`/portal/boarding`) — per jamaah, siap cetak, QR ber-checksum
     8 hex anti-pemalsuan (payload `mhutu-board-v1|booking|kloter|bp|nama|checksum`)

> Privasi: data yang tampil hanya milik jamaah yang lolos OTP; nomor telepon
> tidak pernah lewat URL; sesi portal terpisah dari sesi admin; seluruh
> aktivitas (request, verifikasi, gagal, terkunci) masuk **audit trail
> tamper-evident**; monitor di `/admin/portal-log`.

---

## 🕌 Portal Jamaah (versi lama 1.0—3.1, sudah diganti OTP)

Halaman publik `/portal`: jamaah memasukkan **kode booking + nomor telepon**
(sistem mencocokkan 4 digit terakhir) dan langsung melihat:

- Status booking (draft / menunggu bayar / konfirmasi / selesai)
- Paket, kloter, tanggal berangkat, hotel
- Rincian: total tagihan, sudah dibayar, **sisa tagihan**
- Tombol langsung ke WhatsApp untuk follow-up

> Privasi: tanpa login, tanpa data sensitif utuh, tanpa enumerasi kode
> (gagal = pesan generik).

---

## 🔌 API Publik

```
GET /api                → daftar endpoint
GET /api/health         → status sistem (monitoring uptime)
GET /api/packages       → katalog paket terpublikasi
GET /api/packages/{slug}→ detail paket + kloter terbuka
GET /api/departures     → semua kloter terbuka (sisa kursi)
GET /api/stats          → statistik agregat
```

- Rate limit **120 req/menit/IP**, opsional kunci via header `X-Api-Key`.
- Data pribadi jamaah **tidak diekspos** — by design.
- Dokumentasi penuh + contoh cURL: [docs/API-DOCUMENTATION.md](docs/API-DOCUMENTATION.md)

---

## 🔐 Keamanan Berlapis

| Lapis | Implementasi |
|---|---|
| Injection | 100% PDO prepared statements; nol query string concat dengan input user |
| XSS | `e()` (htmlspecialchars ENT_QUOTES) di setiap output view |
| CSRF | Token per-session, dipaksa semua POST (`csrf_guard()`) |
| Brute force | Throttle login 5 percobaan/15 menit per sesi |
| Kata sandi | `password_hash()` bcrypt; riwayat sandi (tabel siap) |
| Session | httponly + samesite Lax + secure auto-HTTPS, regenerate saat login, idle timeout 60 menit |
| File sensitif | `.htaccess` blokir `config.php`, `.env`, `*.sqlite`, `install.lock`; folder `data/` (DB, log, antrean email, unggahan), `app/` dan `tests/` ditolak (403) — unggahan hanya lewat `/admin/vault/download` |
| Email | PHPMailer (SMTP + STARTTLS); `mail()` bawaan tak dipakai; CR/LF dilipat (anti injeksi header); sandi tak pernah dirender; tiap percobaan tercatat |
| Upload | Folder uploads tanpa eksekusi PHP (`FilesMatch` deny) |
| Log | Error JSONL terpusat + log PHP + viewer admin; `display_errors` off di produksi |
| Kredensial | `config.php` di luar git; opsi `env_file` di luar webroot |
| Audit | Semua aksi admin → rantai hash tamper-evident |

---

## 🗺️ Roadmap 14 Batch

Dari fondasi (selesai) menuju super web app penuh — detail tiap batch:
**[docs/ROADMAP-14-BATCH.md](docs/ROADMAP-14-BATCH.md)**

| Batch | Tema | Status |
|---|---|---|
| 0 | Fondasi PHP + 85 tabel + admin inti + deploy | ✅ **v1.0.0** |
| 1 | Operasional harian dalam (dokumen, readiness board, manifest, CSV) | ✅ **v1.1.0** |
| 2 | Keuangan menyeluruh (buku besar, kurs, revaluasi, anomali) | ✅ **v1.2.0** |
| 3 | Rooming, bus & bagasi QR | ✅ **v2.0.0** |
| 4 | Agen power up (tiered, downline, approval 2 level, SPT PPh 23) | ✅ **v3.0.0** |
| 5 | Vault dokumen + supplier 3-way match | ✅ **v3.1.0** |
| 6 | Portal jamaah OTP | ✅ **v3.2.0** |
| 7 | HRIS & payroll | ⏳ |
| 8 | Aset & penyusutan | ⏳ |
| 9 | SaaS multi-tenant penuh | ⏳ |
| 10 | Keamanan tier 2 (MFA TOTP, sesi) | ⏳ |
| 11 | CRM & pemasaran | ⏳ |
| 12 | Perencanaan tahunan | ⏳ |
| 13 | Integrasi Nusuk/PIHK/SISKOHAT + gateway | ⏳ |
| 14 | AI ringan + polishing + PWA | ⏳ |

---

## 📁 Struktur Proyek

```
mhutu-php/
├── .cpanel.yml              # titik masuk cPanel Git deploy
├── .cpanel/                 # deploy.sh · rollback.sh · autopull.sh
├── .github/workflows/ci.yml # lint + smoke SQLite + PHPStan + PHPUnit + e2e tema/email/batch + keutuhan vendor
├── .htaccess                # keamanan + pretty URL
├── index.php                # front controller storefront
├── admin/                   # panel admin (index + layout + 48 view, termasuk Operasional, Keuangan, Logistik & Ekosistem Agen)
├── api/index.php            # REST JSON
├── app/
│   ├── bootstrap.php        # config · session · DB · i18n · auto-install
│   ├── helpers.php          # e() · csrf · audit() · ikon · WA
│   ├── schema.php           # 86 tabel dual-driver + seed
│   ├── migrations.php       # migrasi formal
│   ├── models.php          # query layer
│   ├── theme.php            # Theme Manager panel admin (v3.3.0)
│   ├── mail.php              # kirim email — spool/SMTP/off, log, kwitansi (v3.5.0)
│   ├── pdf.php               # dokumen PDF resmi — faktur & kwitansi, FPDF di-vendor (v3.6.0)
│   └── lib/PHPMailer/       # PHPMailer 7.5.3 di-vendor (LGPL-2.1, hash tercatat) — satu-satunya pustaka runtime
├── views/                   # storefront (layout + 9 halaman)
├── assets/
│   ├── css/                 # mhutu.css · admin.css (shell bawaan) · admin-content.css (konten semua tema)
│   ├── js/                 # mhutu.js (interaksi) · hijri.js (tanggal Hijriah) · charts.js (grafik dashboard)
│   ├── vendor/echarts/      # Apache ECharts 6.1.0 di-vendor (hanya dimuat di dashboard)
│   ├── vendor/datatables/    # DataTables 3.1.8 (tabel daftar: urut + cari)
│   ├── vendor/tom-select/    # Tom Select 2.7.0 (kotak pilih yang bisa dicari)
│   └── img/logo-mhutu.svg   # logo Kaaba beranimasi
├── themes/                  # AdminLTE 4 · Gentelella v4 — manifest, layout, bridge.css, vendor dist (nol build)
├── tests/                   # uji unit + e2e batch 1–6 + tema + email + setup-demo + vendor-check + fake-smtp
├── lang/                    # id.php · en.php · ar.php
├── data/
│   ├── seed/                # faqs.json · testimonials.json
│   ├── uploads/ logs/ cache/ backup/   # runtime (tak dilayani lewat web)
│   └── mail-spool/          # antrean email mode SPOOL (dibuat saat perlu)
├── config-sample.php        # template config (installer → config.php)
├── install.php              # installer web 3 langkah
├── migrate.php              # CLI migrasi
├── cek-mhutu.php            # health check
├── docs/                    # panduan cPanel · arsitektur · tema · email · radar open-source · roadmap · API
├── README.md · CHANGELOG.md · LICENSE · VERSION
```

---

## 🧾 Referensi Konfigurasi

`config.php` dibuat installer — berikut seluruh opsi (lihat `config-sample.php`):

| Kunci | Default | Arti |
|---|---|---|
| `installed` | `false` | `true` menonaktifkan installer |
| `debug` | `false` | tampilkan error (hanya dev!) |
| `force_no_rewrite` | `false` | pakai `/index.php/paket` bila mod_rewrite mati |
| `base_url` | `''` | deteksi otomatis bila kosong |
| `env_file` | `''` | file KEY=VALUE di luar webroot untuk kredensial |
| `admin_idle_minutes` | `60` | timeout sesi admin |
| `app_env` | `production` | `staging` = noindex global + banner admin |
| `db.driver` | `mysql` | `sqlite` untuk demo |
| `db.mysql.*` | — | host/port/name/user/pass/charset (utf8mb4 wajib) |
| `session_name` / `session_lifetime` | `mhutu_sess` / 7 hari | — |

Pengaturan runtime (Admin → Pengaturan) disimpan di tabel `settings`.

**Email (v3.5.0, lihat [`docs/EMAIL.md`](docs/EMAIL.md))** — variabel environment menang atas pengaturan:
`MHUTU_SMTP_HOST`, `MHUTU_SMTP_PORT`, `MHUTU_SMTP_SECURE` (`tls|ssl|none`), `MHUTU_SMTP_USER`,
`MHUTU_SMTP_PASS` (bisa juga ditulis di berkas `env_file` di atas). Mode bawaan **SPOOL**: tidak ada
pengiriman nyata.

---

## ❓ Pertanyaan Umum

<details>
<summary><b>Kenapa PHP murni, bukan Laravel/Next.js?</b></summary>
Karena tujuannya: pemilik non-teknis bisa memelihara, hosting mana pun bisa
menjalankan, dan update cukup klik. Framework besar = kebutuhan tim + build step
+ vendor lock — justru sumber drama untuk kasus ini.
</details>

<details>
<summary><b>Apakah data seed contoh aman dihapus?</b></summary>
Ya — semua seed idempoten dan tidak menyentuh data Anda setelah ditimpa.
Untuk mulai bersih: buat booking/paket asli, hapus baris contoh via admin.
</details>

<details>
<summary><b>Bisa pakai domain + subdomain multi-travel (SaaS)?</b></summary>
Tabel `tenants`, `subscription_plans`, `tenant_subscriptions` sudah siap.
Isolasi per `tenantId` dirancang sejak skema — UI provisioning menyusul Batch 9.
</details>

<details>
<summary><b>Bagaimana backup terbaik?</b></summary>
cPanel → Backup (database SQL + folder `data/uploads`). Script deploy sudah
mengarsipkan kode otomatis tiap rilis; data runtime memang sengaja tidak disentuh.
</details>

---

## 🔧 Pemecahan Masalah

| Gejala | Penyebab | Obat |
|---|---|---|
| HTTP 500 | PHP < 8.1 | MultiPHP Manager → 8.2 |
| `/paket` 404 | mod_rewrite mati | set `force_no_rewrite => true` |
| Koneksi DB gagal | user belum ALL PRIVILEGES | cPanel MySQL Databases → Add User To Database |
| Aksen Arab rusak | charset bukan utf8mb4 | pastikan `charset => utf8mb4` |
| Upload gagal | izin folder | `data/uploads` → 755 |
| Komponen grafik kosong | belum ada booking 14 hari | normal — muncul setelah data masuk |
| Audit chain TERPUTUS | ada UPDATE manual DB lama | investigasi segera; koreksi = baris baru |

Masih macet? Buka `cek-mhutu.php` — semua baris GAGAL punya petunjuk obat.

---

## 🤝 Kontribusi

```bash
# 1. Fork & clone
# 2. Buat branch fitur
git checkout -b fitur/nama-fitur
# 3. Jaga disiplin proyek:
#    - PHP 8.2 strict. Pustaka runtime hanya lewat proses vendor: rilis resmi + SHA-256/hash blob
#      tercatat + lisensi longgar + dibaca ulang LICENSE (lihat docs/OPEN-SOURCE-RADAR.md)
#    - setiap aksi penting memanggil audit()
#    - semua output view lewat e()
#    - tabel baru = update mhutu_tables() + migrasi formal
# 4. Pastikan CI hijau (php -l + smoke test + PHPStan + uji e2e)
# 5. Pull request ke main
```

Setiap perubahan penting dicatat di [CHANGELOG.md](CHANGELOG.md).

---

## 📄 Lisensi

[MIT](LICENSE) — bebas dipakai, diubah, dan dikomersialkan untuk penyelenggaraan ibadah.

**Pustaka/aset pihak ketiga di repo** (berkas tidak diubah, lisensi disertakan, SHA-256 tercatat):
PHPMailer 7.5.3 — LGPL-2.1-only (`app/lib/PHPMailer/`); Apache ECharts 6.1.0 — Apache-2.0 (`assets/vendor/echarts/`);
DataTables 3.1.8 — MIT (`assets/vendor/datatables/`); Tom Select 2.7.0 — Apache-2.0 (`assets/vendor/tom-select/`);
FPDF 1.9.0 — izin bebas ala MIT tanpa syarat pemberitahuan (`app/lib/fpdf/`);
AdminLTE, Gentelella, Bootstrap — MIT (`themes/*/vendor/`).

---

<div align="center">

### 🕋 Dibangun dengan niat yang benar, untuk amanah yang bisa dibuktikan

**MHUTU v3.6.0 — DAFTAR DAN DOKUMEN** · PHP 8.2 · MySQL · cPanel Git Ready · **PT MHUTU GLOBAL SISTEM**

*One language. One server. One click. Zero drama.*

</div>

---

<!-- ==================== SEKUNDPENGIRIM: RINGKASAN BAHASA LAIN ==================== -->

## 🇬🇧 English Quick Summary

**MHUTU** is the world's most complete **pure-PHP 8.2** (zero framework, zero build
step) Hajj & Umrah travel management platform, fully ported from an 81-model Prisma
blueprint into **86 MySQL/SQLite tables**. Highlights:

- **Tamper-evident audit trail** — chained SHA-256 hashes, live integrity verification
- **True double-entry finance** — unbalanced journals are rejected; trial balance & P&L derive from journals
- **Versioned compliance engine** — jurisdiction, issuer, effective & review dates
- **28 modules**: pilgrims, packages, departures (kloter), **daily operations (v1.1.0:
  document checklist matrix, readiness board with hard blockers, versioned departure
  manifest with SHA-256 checksum & auto conflict detection, CSV export)**, bookings,
  invoices & print + **multi-line invoice editor (v1.2.0)**, payment reconciliation,
**rooming with capacity-conflict detection, bus fleet & visual seat map, QR bag tags with load/unload scans (v2.0.0)**,
**cumulative commission tiers auto-accrued on reconciliation, 3-level downline distribution, two-level change approvals, annual target vs actual portal, SPT PPh 23 withholding recap with DJP-ready CSV export (v3.0.0)**,
**SHA-256 document vault with dangerous-type blocking & re-verification on every download, line-item purchase orders with goods receipts, supplier invoices and an explainable 3-way match engine (matched/partial/discrepancy — discrepancy blocks payment), supplier payments with auto journal, warehouse stock movements with balanceAfter, cross-warehouse transfers, and physical count adjustments (v3.1.0)**,
**pilgrim portal with 6-digit OTP sign-in (SHA-256+pepper hashed, single-use, 10-minute expiry, locks after 5 wrong tries, 5 requests/phone/hour), full phone match, 7-section read-only status page (documents, billing with progress bar, itinerary, rooming, bus, baggage), printable checksummed QR boarding passes, admin OTP monitor (v3.2.0)**,
  double-entry journals, **general ledger with running balance per account,
  documented manual FX rates & revaluation with auto journal, payment-channel fee
  schedules with instant calculator, deterministic 6-pattern anomaly detection (v1.2.0)**,
  agents & commissions, audit trail, user security, public pilgrim portal, REST API,
  SaaS multi-tenant foundation, HRIS schema, compliance schema
- **Legal identity**: developed & operated by **PT MHUTU GLOBAL SISTEM**; official MoU
  with **muhdin.id** serving all members end-to-end; designated system for **arofahajj.com**
- **cPanel Git 1-click deploy** with release archives and instant rollback
- **v3.5.0 "WAKTU DAN KIRIMAN"**: Hijri dates beside Gregorian ones (browser `Intl`, zero libraries),
  transactional email through vendored PHPMailer (SPOOL by default — nothing is sent until SMTP is
  configured), ECharts dashboard (trend + booking status) that follows the light/dark theme
- **v3.6.0 "DAFTAR DAN DOKUMEN"**: admin lists sortable & searchable (vendored DataTables) and searchable
  select boxes (vendored Tom Select) — assets loaded only on pages that use them; official invoice &
  receipt PDFs with a verification QR code (vendored FPDF), attached to receipt e-mails
- **3 languages** (Indonesian, English, Arabic with RTL), animated landing page,
  web installer, health check, CI

Run it on any standard cPanel shared hosting: PHP 8.2 + MySQL. No Node.js,
no npm, no composer, no DevOps. Full guide: [docs/PANDUAN-CPANEL-GIT.md](docs/PANDUAN-CPANEL-GIT.md).

## 🇸🇦 ملخص سريع بالعربية

**MHUTU** منصة إدارة رحلات الحج والعمرة الأكثر اكتمالاً في العالم، مبنية بـ
**PHP 8.2 الخالص** (بدون إطارات عمل، بدون خطوات بناء)، ومُنقولة بالكامل من مخطط
81 نموذج بيانات إلى **86 جدول MySQL/SQLite**:

- **سجل تدقيق مضاد للتلاعب** بسلاسل هاش SHA-256 مع تحقق حي من السلامة
- **محاسبة قيد مزدوج حقيقية** — يرفض النظام القيود غير المتوازنة
- **محرك امتثال موثّق بالإصدارات** (الاختصاص، الجهة المصدرة، تواريخ السريان والمراجعة)
- **28 وحدة**: الحجاج، الباقات، الرحلات، **العمليات اليومية (v1.1.0: قائمة الوثائق، لوحة الجاهزية، بيان الإقلاع الإصداري مع تشيكسم SHA-256 وكشف التعارضات التلقائي، تصدير CSV)**، الحجوزات، الفواتير + **محرر بنود متعدد (v1.2.0)**، التسوية، القيود المزدوجة، **توزيع الغرف مع كشف تعارضات السعة، أسطول الحافلات وخريطة المقاعد، بطاقات أمتعة QR مع مسح تحميل/تنزيل (v2.0.0)**، **عمولات متدرجة تراكمية تُستحق تلقائياً عند التسوية، شبكة توزيع ثلاثية المستويات، موافقات تغيير على مستويين، بوابة الهدف مقابل الإنجاز السنوي، ملخص استقطاع ضريبة المادة 23 مع تصدير CSV جاهز (v3.0.0)**، **خزينة وثائق بعلامة التجزئة SHA-256 مع حظر الأنواع الخطرة وإعادة التحقق عند كل تنزيل، أوامر شراء متعددة البنود مع استلام البضائع وفواتير الموردين ومحرك مطابقة ثلاثي مفسّر (مطابق/جزئي/مخالف — المخالف يُحظر من الدفع)، مدفوعات الموردين بقيود تلقائية، حركات مخزون بأرصدة محفوظة وتحويلات بين المستودعات وتعديلات الجرد (v3.1.0)**، **بوابة الحاج بدخول OTP من 6 أرقام (هاش SHA-256 + فلفلة، استخدام واحد، انتهاء 10 دقائق، قفل بعد 5 محاولات، 5 طلبات/رقم/ساعة)، مطابقة الهاتف الكاملة، صفحة حالة من 7 أقسام للقراءة فقط (المستندات، الفواتير مع شريط التقدم، خط سير الرحلة، الغرف، الحافلات، الأمتعة)، بطاقات صعود قابلة للطباعة بمجموع تحقق، مراقب OTP للمشرف (v3.2.0)**، **دفتر الأستاذ العام برصيد جارٍ، أسعار صرف يدوية موثقة وإعادة تقييم بقيود تلقائية، جداول رسوم قنوات الدفع مع حاسبة فورية، كشف شذوذ حتمي بستة أنماط (v1.2.0)**،
  الوكلاء والعمولات، سجل التدقيق، الأمان، بوابة الحاج، REST API، أساس SaaS متعدد المستأجرين
- **الهوية القانونية**: تطوير وتشغيل **PT MHUTU GLOBAL SISTEM**؛ مذكرة تفاهم رسمية مع **muhdin.id** لخدمة جميع الأعضاء من المنبع إلى المصلب؛ النظام المعتمد لـ **arofahajj.com**
- **نشر بنقرة واحدة عبر cPanel Git** مع أرشيف الإصدارات والتراجع الفوري
- **الإصدار 3.5.0 (WAKTU DAN KIRIMAN)**: تواريخ هجرية بجانب التواريخ الميلادية (عبر `Intl`، بلا مكتبات)،
  بريد إلكتروني عبر PHPMailer المضمّن (الوضع الافتراضي SPOOL — لا يُرسل شيء قبل ضبط SMTP)،
  رسوم لوحة التحكم عبر ECharts تتبع الوضع الفاتح/الداكن
- **الإصدار 3.6.0 (DAFTAR DAN DOKUMEN)**: جداول لوحة الإدارة قابلة للترتيب والبحث (DataTables مضمّنة) وقوائم
  اختيار قابلة للبحث (Tom Select) — تُحمّل الأصول في الصفحات التي تستخدمها فقط؛ فواتير ووصولات PDF رسمية
  برمز تحقق QR (FPDF مضمّنة) تُرفق مع بريد الوصولات
- **ثلاث لغات** (الإندونيسية، الإنجليزية، العربية مع دعم RTL كامل)

يعمل على أي استضافة cPanel عادية: PHP 8.2 + MySQL فقط.
