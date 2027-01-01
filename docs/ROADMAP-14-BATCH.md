# ROADMAP — 14 Batch MHUTU (Blueprint → PHP Murni)

> Blueprint asli: repo `gunaracorp/mhutu` (Next.js 16 + Prisma, 81 model, 530 test).
> Eksekusi: repo ini (`mhutu-php`, PHP 8.2 murni). Batch 0 selesai di v1.0.0.

Legenda status: **DONE** · 🔄 berjalan · ⏳ terjadwal

## Batch 0 — Fondasi & Porting Data (v1.0.0) — **DONE**
- [x] Framework PHP murni: bootstrap, settings, i18n ID/EN/AR, error log JSONL
- [x] 85 tabel dual-driver MySQL + SQLite (port penuh 81 model Prisma)
- [x] Migration system formal + self-heal seeding
- [x] Installer web 3 langkah + akun admin + health check
- [x] Storefront animasi + portal jamaah + API publik
- [x] Admin 15 modul: dashboard, jamaah, paket, kloter, booking, invoice,
      pembayaran+rekonsiliasi, jurnal double-entry, agen, komisi, audit, pengguna,
      pengaturan, laporan, log
- [x] Audit trail tamper-evident (rantai hash SHA-256 + verifikator)
- [x] Deployment cPanel Git (deploy/rollback 1-klik/autopull cron)
- [x] CI lint PHP + smoke test SQLite di GitHub Actions

## Batch 1 — Operasional Harian Dalam (v1.1.0 — MANIFEST BAROKAH) — **DONE**
- [x] Checklist dokumen jamaah per kloter di UI — matriks jamaah × 6 jenis dokumen,
      status per sel + SIMPAN SEKALIAN, baris dokumen dibuat otomatis bila belum ada
- [x] Readiness board visual per keberangkatan — READY/AT RISK/BLOCKED, hard blocker,
      banner SIAP BERANGKAT/BELUM SIAP, item kustom tambah/hapus, inisialisasi otomatis
- [x] Generator manifest v1 — snapshot JSON + deteksi konflik otomatis (dokumen,
      booking, paspor kedaluwarsa, hard blocker) + checksum SHA-256 + riwayat versi permanen
- [x] Export CSV jamaah per kloter (bandara/hotel) — UTF-8 BOM, separator ;, audit unduhan
- [x] Identitas legal: PT MHUTU GLOBAL SISTEM + seksi ekosistem 3 bahasa (MoU muhdin.id,
      arofahajj.com) + migrasi 0002 + perbaikan runtime render() `.php` dobel
- [x] Uji end-to-end SQLite + PHP 8.2: 29 PASS / 0 FAIL

## Batch 2 — Keuangan Menyeluruh (v1.2.0 — MIZAN EMAS) — **DONE**
- [x] Buku besar & buku per akun dari journal_lines — general ledger kronologis
      (filter akun/periode/kata kunci), ekspor CSV berversi audit, buku per akun
      dengan saldo awal + saldo berjalan sesuai saldo normal (D/K)
- [x] Invoice multi-line editor (invoice_lines) — uraian/qty/harga per baris,
      pajak & diskon, rekomputasi total transaksional, invoice terbayar terkunci
- [x] Recurring fee schedule (fee_schedules) — reshape ke bentuk blueprint:
      channel + feeBps + fixedFeeAmount + settlementDays, kalkulator instan,
      toggle aktif, seed 5 kanal standar
- [x] Kurs SAR/USD manual + revaluasi (fx_rates, revaluation_runs) — kurs manual
      terdokumentasi (sumber wajib), eksposur PO valas terbuka (kurs tertimbang),
      revaluasi 1-klik → jurnal otomatis seimbang, kurs PO terkunci (idempoten),
      riwayat revaluasi lengkap
- [x] Deteksi anomali dasar (anomaly_flags) — 6 pola deterministik: pembayaran
      ganda, overpayment, lompatan kurs, kurs PO meleset, invoice jatuh tempo,
      jurnal timpang; dedupe + alur tinjauan manusia (terbuka→ditinjau/diabaikan)
- [x] Migrasi formal 0003_batch2_keuangan + 13 aksi audit baru
- [x] Uji end-to-end SQLite + PHP 8.2: Batch 2 = 50 PASS / 0 FAIL; regresi Batch 1 = 29 PASS / 0 FAIL

## Batch 3 — Rooming, Bus & Bagasi (2 minggu) ⏳
- [ ] UI rooming (room_assignments) + deteksi bentrok kapasitas
- [ ] UI bus assignment (bus_assignments) + seat map sederhana
- [ ] Bag tag QR cetak massal (bag_tags, bag_scans; qrPayload `mhutu-bag-v1`)
- [ ] Scan bagasi in/out (bag_scans) via kamera HP (BarcodeDetector API)

## Batch 4 — Agen Power Up (v3.0.0 — AMANAH EMAS) — **DONE**
- [x] Komisi tiered otomatis dari commission_tiers (kumulatif tahun berjalan)
      — akrual otomatis saat pembayaran direkonsiliasi, idempoten per receipt,
      tier khusus agen menang atas global (Silver/Gold/Platinum seeded)
- [x] Struktur downline 3 level + usulan perubahan + approval 2 level
      (commission_structures, commission_change_requests) — share Downline
      L1/L2/L3 otomatis, alasan wajib, jejak approvedByL1/approvedAtL1 + L2,
      diterapkan otomatis setelah approval level 2
- [x] Portal agen: target vs realisasi tahunan (annualTargetAmount) — progress
      bar di daftar agen + halaman downline (KPI target/realisasi/komisi/tier)
- [x] Rekap SPT Masa PPh 23 (potongan taxBps) — CSV UTF-8 BOM + titik-koma
      siap proses DJP + baris TOTAL
- [x] Migrasi formal 0005_batch4_agen + 8 aksi audit baru
- [x] Uji end-to-end SQLite + PHP 8.2: Batch 4 = 47 PASS / 0 FAIL; regresi
      berurutan B1 29 + B2 50 + B3 38 — total 164 asersi

## Batch 5 — Vault & Supplier 3-Way Match (3 minggu) ✅ v3.1.0 — AMANAH BERBUKTI
- [x] Upload dokumen jamaah → hash SHA-256 + blokir tipe berbahaya (vault_files)
      → `/admin/vault`: 38 ekstensi dilarang + daftar putih 18 ekstensi + MIME finfo,
      hash = identitas berkas, verifikasi ulang setiap unduhan (INTEGRITAS GAGAL =
      diblokir + audit VAULT_HASH_MISMATCH), verifikasi staf 3 status, hapus aman
      (berkas fisik hanya hilang bila hash tak dipakai baris lain)
- [x] PO bergaris (supplier_order_lines) + Goods Receipt + Faktur Supplier
      + Pembayaran → status 3-way match explainable (matchDetail)
      → `/admin/pembelian`: nilai PO = Σ qty×harga dihitung sistem; guard
      over-receipt; mesin match per garis (cocok/parsial/selisih + alasan yang
      bisa dibaca); faktur SELISIH diblokir dari pembayaran; bayar = jurnal
      otomatis AUTO_SUPPLIER_PAY (2-2100 debit, 1-1200/1-1100 credit)
- [x] Mutasi antar gudang + stock opname (warehouses, stock_movements, stock_opnames)
      → `/admin/gudang` + `/admin/gudang/opname`: satu pintu mutasi MASUK/KELUAR/
      MUTASI (2 jejak 1 referensi TRANSFER)/PENYESUAIAN; stok tak pernah minus;
      balanceAfter tiap baris; opname → selisih otomatis jadi PENYESUAIAN berjejak

> Uji: `tests/test-batch5-e2e.sh` — 55 asersi end-to-end (vault + match + gudang + audit).

## Batch 6 — Portal Jamaah OTP (1 minggu) ✅ v3.2.0
- [x] Login OTP 6 digit (portal_otps: codeHash SHA-256+pepper, expiry 10 menit,
      attempts ≤5, sekali pakai, batas 5 permintaan/nomor/jam) — telepon dicocokkan
      PENUH dengan jamaah booking; kanal demo (kode tampil sekali) atau WhatsApp
      gateway (`wa_gateway_url` di Pengaturan); nomor tak pernah lewat URL
      → `/portal` → `/portal/verify` → sesi portal terpisah dari admin
- [x] Halaman status lengkap read-only `/portal/status`: itinerary (paket/kloter/
      hotel/maskapai), jamaah & dokumen (chip 6 dokumen + vault), tagihan
      (invoice + bukti bayar + progress bar + sisa), rooming, bus & kursi,
      bagasi (tag + status)
- [x] QR boarding pass jamaah `/portal/boarding` — per jamaah, siap cetak,
      payload `mhutu-board-v1|booking|kloter|bp|nama|checksum8` anti-palsu
- [x] Monitor admin `/admin/portal-log` (statistik 24 jam + OTP terakhir + jejak
      audit portal) + panel dashboard Batch 6 + kanal OTP di Pengaturan

> Uji: `tests/test-batch6-e2e.sh` — 60 asersi end-to-end (alur OTP penuh + status
> 7 seksi + boarding QR + proteksi sesi + monitor admin).

## Rilis sampingan — Sistem Tema Panel Admin (v3.3.0 — WAJAH TERPILIH) ✅
- [x] Theme Manager (`app/theme.php`): registri tema, prioritas, fallback, audit
- [x] Tema AdminLTE 4.10.6 + Bootstrap 5.3.9 dan Gentelella 4.2.2 dari dist npm resmi (MIT)
- [x] Halaman "Tampilan & Tema" (pribadi / default sistem untuk DIREKTUR), mode gelap
- [x] Gaya konten terpisah dari shell (`admin-content.css`) + pelindung reset global
- [x] Uji e2e 64 asersi + keenam batch × 3 tema + job CI; dokumentasi `docs/TEMA.md`
- [ ] Langkah berikutnya: tema storefront publik; POST + CSRF untuk logout; komponen
      interaktif konten (DataTable, date-picker, grafik) — rujukan `docs/OPEN-SOURCE-RADAR.md`

## Batch 7 — HRIS & Payroll (3 minggu) ⏳
- [ ] Master karyawan + absensi + cuti (employees, attendance_records, leave_requests)
- [ ] Payroll run: PPh 21 TER manual + slip PDF (payroll_runs, payroll_items)
- [ ] Otomatis posting jurnal payroll (source=AUTO_PAYROLL)

## Batch 8 — Aset & Penyusutan (1 minggu) ⏳
- [ ] Daftar aset tetap (fixed_assets) + run penyusutan bulanan (depreciation_runs)
- [ ] Jurnal otomatis penyusutan (source=AUTO_DEPRECIATION)

## Batch 9 — SaaS Multi-Tenant (4 minggu) ⏳
- [ ] Tenant provisioning + subdomain (tenants sudah ada, isolation per tenantId)
- [ ] Langganan BASIC/PRO/ENTERPRISE + period + past_due
      (subscription_plans, tenant_subscriptions)
- [ ] Onboarding checklist tenant baru (onboarding_tasks)
- [ ] Rate limit & kuota per plan (maxUsers, maxBookingsPerMonth, maxStorageMb)

## Batch 10 — Keamanan Tier 2 (2 minggu) ⏳
- [ ] MFA TOTP (mfaSecretEncrypted AES-256-GCM) + kode cadangan (mfa_backup_codes)
- [ ] Riwayat sandi + wajib ganti (password_histories, mustChangePassword)
- [ ] Manajemen sesi: daftar perangkat + cabut (user_sessions)
- [ ] CSP header + rotasi log

## Batch 11 — CRM & Pemasaran (2 minggu) ⏳
- [ ] Pipeline lead kanan→kiri + aktivitas (leads, crm_activities)
- [ ] Konversi lead→jamaah→booking (convertedPilgrimId)
- [ ] Broadcast WhatsApp stub (broadcast_messages)
- [ ] Survei pasca-ibadah + skor (survey_responses)

## Batch 12 — Perencanaan Tahunan (1 minggu) ⏳
- [ ] Rencana tahunan multi-lensa (annual_plans, annual_plan_targets, annual_plan_lenses)
- [ ] Realisasi vs target dari penjualan terekonsiliasi
- [ ] Laporan dewan: PDF ringkas

## Batch 13 — Integrasi Nusuk & Pihak Ketiga (3 minggu) ⏳
- [ ] Ekspor data jamaah format Nusuk/PIHK (CSV/JSON skema resmi)
- [ ] Sinkronisasi visa (staging manual dulu, API menyusul bila akses diberikan)
- [ ] SISKOHAT/Kemenag export kloter (checklist regulasi di policy_items)
- [ ] Gateway pembayaran (Midnin/Xendit stub) → receipts.providerRef

## Batch 14 — AI Ringan & Polishing (2 minggu) ⏳
- [ ] Ringkasan otomatis kloter (template PHP, tanpa dependensi)
- [ ] Rekomendasi harga paket dari histori okupansi
- [ ] Dark mode admin + mobile PWA (manifest + SW sederhana)
- [ ] Penyempurnaan a11y + perf (cache halaman publik)

---

## Prinsip Porting (diikuti sejak Batch 0)
1. **Spesifikasi > kode**: tabel/relasi mengikuti blueprint Prisma 1:1 (camelCase),
   sehingga dokumen `AI_PROJECT_STATE.md` lama tetap valid sebagai keputusan arsitektur.
2. **Satu bahasa**: semua logika server PHP 8.2 murni; JS hanya interaksi DOM vanilla.
3. **Bukti audit dulu**: setiap fitur baru WAJIB memanggil `audit()` — rantai hash
   tidak boleh putus.
4. **Deployment tanpa drama**: tidak boleh ada langkah build; semua file siap jalan
   di public_html; update = pull di cPanel.
5. **Definisi DONE per batch**: fitur dipakai end-to-end di admin nyata + tercatat
   di audit trail + lulus lint CI + didokumentasikan di CHANGELOG.
