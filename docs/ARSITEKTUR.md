# ARSITEKTUR — MHUTU PHP Murni

> Prinsip: **satu bahasa (PHP 8.2), nol dependensi runtime, nol langkah build.**
> Semua file siap jalan di `public_html` shared hosting cPanel mana pun.

```mermaid
flowchart LR
    subgraph Browser
        B[Browser jamaah / agen / admin]
    end
    subgraph Apache cPanel
        H[.htaccess\nsecurity + rewrite]
        F[index.php\nFront Controller]
        A[admin/index.php\nFront Controller Admin]
        J[api/index.php\nREST JSON]
    end
    subgraph app
        BS[bootstrap.php\nconfig · session · i18n]
        HP[helpers.php\ne() · csrf · audit()]
        SC[schema.php\n86 tabel dual-driver]
        MG[migrations.php]
        MD[models.php\nquery layer]
    end
    DB[(MySQL 8 / MariaDB\ntenant = 1]
    SQLite[(SQLite\ndemo lokal)]
    LG[data/logs/app.log\nJSONL]
    AS[assets/ css · js · svg]

    B --> H --> F
    B -->|/admin/*| H --> A
    B -->|/api/*| H --> J
    F --> BS --> HP
    F --> MD --> DB
    A --> BS
    J --> MD
    BS --> SC --> DB
    SC --> SQLite
    BS --> LG
    AS --> B
```

## Alur Request

1. **.htaccess** — pretty URL `/paket/x` → `index.php`; `/admin/*` → `admin/index.php`;
   blokir file sensitif; header keamanan; kompresi; cache aset.
2. **Front controller** (`index.php`) — parsing path 3 mode
   (mod_rewrite → PATH_INFO → `?r=`), bridge admin & API, maintenance mode,
   lalu pilih view.
3. **bootstrap.php** — konfigurasi (config.php dibuat installer), session hardening
   (httponly/samesite/secure), koneksi PDO (MySQL produksi / SQLite demo),
   settings KV dengan default, i18n ID/EN/AR, auto-install + auto-migrate +
   self-heal seeding.
4. **helpers.php** — `e()` escaping WAJIB, CSRF, throttle login, WA link,
   icon SVG inline, cache file, dan `audit()`.

## Audit Trail Tamper-Evident

```
hash(n) = sha256( hash(n-1) # tenantId|entryNo|actor|role|action|entity|id|corrId|time|detail )
```

- Baris n+1 menyimpan `prevHash` = hash baris n → **rantai per tenant**.
- Baris pertama berancha ke literal `GENESIS`.
- Verifikasi: `audit_verify_chain()` membandingkan ulang seluruh rantai;
  dashboard & halaman audit menampilkan status UTUH/TERPUTUS.
- Aturan disiplin: koreksi = baris baru, TIDAK pernah UPDATE baris lama.

## Keuangan Double-Entry

- `journal_post()` menolak jurnal bila Σ debit ≠ Σ credit atau kode akun tak dikenal.
- Sumber jurnal: `OPENING`, `MANUAL`, dan otomatis (`AUTO_*` roadmap).
- Neraca saldo & laba-rugi dihitung dari `journal_lines` — tidak ada angka manual.
- COA seed 28 akun standar: aset (1-xxxx), kewajiban (2-xxxx), modal (3-xxxx),
  pendapatan (4-xxxx), HPP (5-xxxx), beban (6-xxxx).

## Porting 81 Model Prisma → MySQL

| Blueprint (Prisma) | Tabel PHP | Catatan |
|---|---|---|
| Tenant, User, UserSession, PasswordHistory, MfaBackupCode | tenants, users, user_sessions, password_histories, mfa_backup_codes | keamanan inti |
| SubscriptionPlan, TenantSubscription | subscription_plans, tenant_subscriptions | SaaS |
| Lead, CrmActivity | leads, crm_activities | CRM |
| Pilgrim, DocumentItem, Consent, VaultFile | pilgrims, document_items, consents, vault_files | jamaah & privasi |
| Package, Departure, ReadinessCheck | packages, departures, readiness_checks | produk |
| Booking, BookingPilgrim | bookings, booking_pilgrims | transaksi |
| Invoice, InvoiceLine, Receipt, Allocation, Refund | invoices, invoice_lines, receipts, allocations, refunds | tagihan & pelunasan |
| JournalEntry, JournalLine | journal_entries, journal_lines | double-entry |
| FxRate, RevaluationRun, FeeSchedule, AnomalyFlag | fx_rates, revaluation_runs, fee_schedules, anomaly_flags | keuangan lanjut |
| Agent, CommissionTier, Commission, CommissionStructure, CommissionChangeRequest | agents, commission_tiers, commissions, commission_structures, commission_change_requests | komisi |
| Supplier, SupplierOrder(+Line), GoodsReceipt(+Line), SupplierInvoice(+Line), SupplierPayment | supplier_* / goods_receipt_* | 3-way match |
| Warehouse, InventoryItem, StockMovement, StockOpname(+Line), KitRequirement | warehouses, inventory_items, stock_movements, stock_opname_*, kit_requirements | gudang |
| ManifestVersion, BagTag, BagScan, RoomAssignment, BusAssignment | manifest_versions, bag_tags, bag_scans, room_assignments, bus_assignments | operasional lapangan |
| Employee, AttendanceRecord, LeaveRequest, JobCandidate, PayrollRun, PayrollItem | employees, attendance_records, leave_requests, job_candidates, payroll_runs, payroll_items | HRIS |
| FixedAsset, DepreciationRun | fixed_assets, depreciation_runs | aset |
| CaseFile, CaseUpdate, OutboxEvent | case_files, case_updates, outbox_events | insiden & event |
| PolicyItem, ComplianceItem, License | policy_items, compliance_items, licenses | kepatuhan |
| AuditEvent, AuditArchive, RetentionRun | audit_events, audit_archives, retention_runs | bukti audit |
| ConfigItem, OnboardingTask, Notification, BroadcastMessage, SopDocument, ActionDraft, PortalOtp, SurveyResponse | config_items, onboarding_tasks, notifications, broadcast_messages, sop_documents, action_drafts, portal_otps, survey_responses | dukungan |
| AnnualPlan(+Target,+Lens) | annual_plans, annual_plan_targets, annual_plan_lenses | perencanaan |
| — tambahan sistem | settings, migrations, contact_messages | infrastruktur |

Penamaan kolom mengikuti blueprint (camelCase) agar mapping 1:1 dan dokumen
keputusan lama (`DECISION_LOG.md`, `AI_PROJECT_STATE.md`) tetap berlaku.

## Sistem Tema Panel Admin (v3.3.0)

```mermaid
flowchart LR
    R[admin_render
satu pintu 55 view] --> TL[theme_layout
app/theme.php]
    TL -->|'mhutu'| L0[admin/layout.php
+ admin.css]
    TL -->|'adminlte'| L1[themes/adminlte/layout.php
+ bridge.css]
    TL -->|'gentelella'| L2[themes/gentelella/layout.php
+ bridge.css]
    L0 & L1 & L2 --> C[admin-content.css
gaya konten + pelinduh reset]
```

- **Urutan CSS tema eksternal:** CSS dasar tema → `admin-content.css` → `bridge.css`.
  `admin.css` (shell navy) hanya untuk tema bawaan — kelasnya (`.sidebar .topbar .main`)
  akan menimpa shell tema.
- **Prioritas tema aktif:** `?theme=` (pratinjau sesi) → `$_SESSION['admin_theme']` →
  `settings.admin_theme` (DIREKTUR) → `mhutu`. Tema rusak/hilang → fallback tema bawaan.
- **Aset**: dist resmi (MIT) ikut di git, tanpa CDN — nol request browser ke pihak ketiga.
  SHA-256 tiap file tercatat di `themes/<id>/README.md`. Rincian: `docs/TEMA.md`.

## Keamanan

- **Input**: PDO prepared statements 100%; CSRF token semua POST; validasi & cast.
- **Output**: `e()` (htmlspecialchars) di setiap echo view.
- **Auth**: bcrypt (`password_hash`), throttle 5 percobaan/15 menit, idle timeout,
  session regenerate saat login, cookie httponly+samesite+secure.
- **File**: blokir akses config/`.env`/sqlite via FilesMatch; uploads tanpa eksekusi PHP;
  skrip PHP tema/layout tidak bisa dijalankan langsung (guard + `themes/.htaccess`).
- **Kredensial**: `config.php` di luar git; opsi `env_file` KEY=VALUE di luar webroot.

## Deployment

```
GitHub push → cPanel Git Version Control (pull) → Deploy HEAD Commit
   → .cpanel/deploy.sh:
      1. arsipkan rilis aktif → ~/mhutu-releases/<ts>  (retensi 5)
      2. rsync repo → ~/public_html  (exclude config.php, data runtime, .git)
      3. tulis .last-deploy.txt
   → rollback: /bin/bash .cpanel/rollback.sh [--ya | <id>]
```
