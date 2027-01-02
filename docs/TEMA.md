# SISTEM TEMA PANEL ADMIN — MHUTU v3.3.0

> Satu panel admin, tiga wajah. **AdminLTE 4** dan **Gentelella 2026 v4** terpasang
> sebagai tema pilihan di samping tema bawaan **MHUTU Klasik** — dipilih admin,
> tanpa build, tanpa CDN, tanpa menyentuh satu pun file view.

- Apa yang sudah berjalan sekarang: sistem tema lengkap (registri, pemilih, mode gelap,
  palet perintah, uji e2e). Lihat `tests/test-themes-e2e.sh` (120 asersi) dan CHANGELOG 3.3.0 / 3.4.0 / 3.5.0 / 3.6.0.
- Apa yang belum: lihat "Keterbatasan & langkah berikutnya" di dokumen ini.

## 1. Arsitektur

```
browser ──▶ admin/index.php
              └─ admin_render($view, $vars, $mode)        ← SATU-SATUNYA pintu (55 view)
                   ├─ ob_start(); require views/<view>.php → $content
                   └─ theme_layout($content, $vars, $mode)  (app/theme.php)
                         ├─ theme_active()  ?theme= → sesi → default sistem → 'mhutu'
                         ├─ themes/<id>/layout.php  (auth.php bila $mode='auth')
                         └─ fallback terakhir: admin/layout.php (tema bawaan)
```

| Komponen | Peran |
|---|---|
| `app/theme.php` | registri tema, prioritas tema aktif, menu bersama, `theme_layout()`, `theme_asset()` |
| `admin/layout.php` + `assets/css/admin.css` | **tema bawaan `mhutu`** — shell navy & emas, tidak berubah |
| `assets/css/admin-content.css` | gaya konten 55 view (`.kpi .panel .tbl .btn .chip …`) — dipakai **semua** tema + "pelindung" reset global |
| `themes/<id>/manifest.php` | metadata: nama, versi upstream, lisensi, kemampuan, warna pratinjau |
| `themes/<id>/layout.php` `auth.php` `head.php` | shell halaman, halaman login, `<head>` |
| `themes/<id>/bridge.css` | jembatan: palet tema → variabel konten, mode gelap, netralisasi tabrakan, cetak |
| `themes/<id>/vendor/…` | aset dist pihak ketiga (ikut di git) + lisensi + `README.md` berisi SHA-256 |
| `admin/views/tema.php` | halaman pemilih tema `/admin/tema` |

**Urutan CSS wajib** untuk tema eksternal:

```
(1) CSS dasar tema  →  (2) assets/css/admin-content.css  →  (3) themes/<id>/bridge.css
```

Tema eksternal **tidak boleh** memuat `assets/css/admin.css`: kelas `.sidebar`, `.topbar`,
`.main` milik shell bawaan akan menimpa shell tema dengan nama kelas yang sama.

### Prioritas tema aktif

1. `?theme=<id>` — pratinjau, hanya untuk sesi login. **Jalur pemulihan**: `/admin/?theme=mhutu`
   selalu aman, seburuk apa pun keadaan tema lain.
2. `$_SESSION['admin_theme']` — pilihan pribadi admin (hilang saat logout).
3. `settings.admin_theme` — default sistem; hanya role **DIREKTUR** yang boleh mengubahnya.
4. `mhutu` — tema bawaan. Folder/aset tema yang hilang atau rusak **jatuh ke sini**; panel tidak
   pernah blank (mis. setelah rollback deploy).

Semua perubahan tema tercatat di audit trail (`THEME_DEFAULT`, `THEME_PERSONAL`, `THEME_DENY`, `THEME_RESET`).

### Satu sumber menu

`theme_nav_items()` = 29 item (urutan sama dengan tema klasik). `theme_nav_groups()` mengelompokkannya
menjadi 9 grup untuk sidebar ber-treeview. Setiap item wajib muncul tepat satu kali — diperiksa
`test-themes-e2e.sh` (29 tautan di shell AdminLTE). Menambah modul = tambah satu baris di
`theme_nav_items()` dan masukkan path-nya ke satu grup.

### Mengapa konten tidak berubah di semua tema

`admin-content.css` memuat gaya konten mhutu apa adanya, lalu blok **pelindung** di akhir file
memakai `:where(.content)` (specificitas nol) untuk menormalkan reset global Bootstrap/Gentelella
(margin `<p>`, bobot `<th>`, garis-bawah tautan, dsb.) tanpa mengalahkan aturan kelas mhutu.
Tabrakan nama kelas yang benar-benar ada (`.btn*` `.alert` `.card` `.chip` `.form-row` `.line-row`)
dinetralkan di `bridge.css` — daftar definitif dihasilkan `scripts/css-collisions.js`.

## 2. Memakai

1. Masuk panel admin → menu **Tampilan & Tema** (`/admin/tema`).
2. **Pratinjau** tema lewat tombol pada kartunya (hanya sesi Anda).
3. Pilih tema + cakupan → **SIMPAN PILIHAN**:
   - *Hanya saya* — sampai logout atau diganti (semua role).
   - *Semua admin* — menjadi default sistem (hanya **DIREKTUR**).
4. Mode gelap: ikon bulan/matahari di header (tersimpan per-browser).

**Keluar sesi** (sejak 3.4.0) aman dari paksa-keluar: tombol "Keluar" di ketiga tema adalah form
**POST + token CSRF** (tema bawaan tampil seperti tautan lama). Membuka `/admin/logout` dengan GET
**tidak** mengakhiri sesi — hanya menampilkan halaman konfirmasi. Gentelella: bundle membuat form
keluar sendiri dari `<meta name="csrf-token">` dan mengirim kolom `_token` (alias `_csrf` yang
diterima `csrf_check()`); tanpa JS, tombol keluar di topbar tetap tersedia.

| Tema | Default sistem? | Perlu disetujui DIREKTUR |
|---|---|---|
| `mhutu` — MHUTU Klasik | bawaan | — |
| `adminlte` — AdminLTE 4.10.6 + Bootstrap 5.3.9 | tidak (pilihan) | ya |
| `gentelella` — Gentelella 4.2.2 (vanilla JS) | tidak (pilihan) | ya |

> Default sistem sengaja **tetap MHUTU Klasik** saat rilis 3.3.0: dua tema baru dapat dipilih
> satu klik, tanpa mengubah tampilan seluruh staf pada saat deploy. Ubah default bila sudah
> terbukti nyaman dipakai sehari-hari.

## 3. Menambah tema baru

1. Buat `themes/<id>/` (`[a-z0-9_-]`) berisi:
   - `manifest.php` — `return ['name' => …, 'version' => …, 'license' => …, 'vendor' => […],
     'supports' => […], 'preview' => ['sidebar' => …, 'accent' => …, 'bg' => …]];`
     (sertakan guard `function_exists('theme_layout')` seperti manifest yang ada).
   - `layout.php` — shell halaman. Variabel yang tersedia: `$content $title $me $theme $theme_id
     $cur $auth $mode`. Bungkus konten dengan `<div class="content">` agar gaya konten dan
     pelindung berlaku.
   - `auth.php` (opsional) — halaman login tanpa shell.
   - `bridge.css` — minimal: pemetaan variabel (`.content { --panel: …; --line: …; --ink: … }`),
     aturan cetak, netralisasi tabrakan.
   - `vendor/…` — hanya file dist yang dibutuhkan + lisensi + `README.md` (SHA-256).
2. Muat CSS dalam urutan wajib di atas; jangan CDN.
3. Uji: `bash tests/test-themes-e2e.sh` + jalankan enam batch dengan tema sebagai default —
   DB demo dibuat ulang **sebelum setiap batch** (lihat pola di §4: beberapa batch mengubah data).
4. Perbarui kartu di `admin/views/tema.php` tidak perlu — halaman itu membaca registri.

## 4. Uji

```bash
php tests/setup-demo.php --force --theme=adminlte     # DB demo SQLite + 2 akun uji + tema default
php -S 127.0.0.1:8077 router.php &                    # batch 1–5 + uji tema
php -S 127.0.0.1:8086 router.php &                   # batch 6 (portal OTP)
bash tests/test-themes-e2e.sh
for B in 1 2 3 4 5 6; do php tests/setup-demo.php --force --theme=adminlte; bash tests/test-batch$B-e2e.sh; done
```

Akun uji (HANYA di demo SQLite lokal/CI): `admin@mhutu.test` (DIREKTUR) dan `staf@mhutu.test`
(FINANCE), kata sandi `SandiUji-2026!`. `setup-demo.php` menolak berjalan bila `config.php`
sudah ada tanpa `--force`.

Uji manual cepat: laci seluler (viewport 390px), rail sidebar, toggle gelap, palet Ctrl+K
(Gentelella), filter menu + treeview + layar penuh (AdminLTE), cetak invoice (selalu terang).

**Deploy cPanel** (`.cpanel/deploy.sh`): jalur rsync menyalin `themes/` apa adanya; jalur
cadangan tanpa rsync dan `.cpanel/rollback.sh` menyalin per item dan **memuat `themes`** sejak
3.3.0. Aset `themes/*/vendor/` ikut ke git lewat pengecualian di `.gitignore` (aturan `vendor/`
yang lama mengabaikannya) — dijaga oleh langkah "Tema utuh di git & skrip deploy" di CI.
Sesudah deploy, buka `/admin/tema`: bila hanya satu tema yang tercantum, `themes/` belum
terpasang di tujuan.

## 5. Keterbatasan & langkah berikutnya

- **Bahasa UI milik JS tema**: label bawaan bundle Gentelella berbahasa Inggris (menu pengguna:
  "Profile", "Sign out?", palet perintah). Shell milik mhutu sepenuhnya Indonesia. Memperbaikinya
  berarti menambal bundle upstream — sengaja tidak dilakukan.
- **Tanpa Control Sidebar / widget demo AdminLTE**: hanya shell + interaksi inti yang diaktifkan.
- **Font**: kedua tema memakai font sistem (bukan Source Sans 3 / Inter dari CDN). Bila ingin
  Inter asli, self-host `@fontsource-variable/inter` (OFL) di `themes/gentelella/vendor/fonts`.
- Belum ada tema untuk **storefront publik** (`views/*.php`); sistem tema saat ini khusus panel admin.
- **Grafik dashboard (v3.5.0) memakai ECharts milik MHUTU** (`assets/vendor/echarts` + `assets/js/charts.js`),
  bukan widget grafik bundel Gentelella: bundel itu menginisialisasi otomatis elemen `[data-chart]` lalu
  mencoba memuat chunk ECharts-nya sendiri yang tidak ikut di-vendor (error konsol). Karena itu atribut
  milik MHUTU bernama `data-mhutu-chart`. DataTables/Tom Select **milik bundel Gentelella tidak dipakai** — v3.6.0
  memakai salinan milik MHUTU di `assets/vendor/` (`data-mhutu-table` / `data-mhutu-select`, hanya dimuat di
  halaman yang memakainya; warna lewat token CSS di `admin-content.css`). flatpickr belum dipakai — kandidat ada
  di `docs/OPEN-SOURCE-RADAR.md`.
