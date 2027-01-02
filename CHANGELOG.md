# Changelog MHUTU

Semua perubahan penting pada proyek ini didokumentasikan di file ini.
Format mengikuti [Keep a Changelog](https://keepachangelog.com/) + SemVer.

## [3.6.0] — 2027-01-02 — DAFTAR DAN DOKUMEN

Dua langkah terakhir rencana adopsi open-source (`docs/OPEN-SOURCE-RADAR.md` §9): langkah 5 (tabel daftar &
kotak pilih — DataTables + Tom Select) dan langkah 7 (PDF resmi — FPDF). Dengan ini langkah 1–8 seluruhnya
kini dikerjakan. Dikembangkan di cabang `feat/v3.6.0-tabel-pdf` di atas 3.5.0 (PR #3); masuk ke `main` setelah
penggabungan. Angka uji terakhir di cabang: unit 85 uji / 1.988 asersi; e2e tema 120, email 61, PDF 41;
matriks 6 batch × 3 tema 906 PASS / 0 FAIL.

### Ditambahkan

- **Tabel daftar bisa diurutkan & dicari — DataTables 3.1.8 di-vendor** (`assets/vendor/datatables/`, MIT;
  `datatables.net` + gaya bawaan `datatables.net-dt`, tarball npm resmi dicek terhadap `integrity`/`shasum`,
  SHA-256 tiap berkas di `SHA256SUMS.json`, diperiksa CI oleh `tests/vendor-check.php`). **Penyempurnaan bertahap**:
  tanpa JavaScript/aset, tabel HTML asli tetap utuh dan terbaca; paginasi daftar tetap milik server. Aset
  **hanya dimuat di halaman** yang tabelnya ditandai `data-mhutu-table` (`admin_extra_assets()` di `app/helpers.php`
  memeriksa isi halaman yang sudah dirender; dashboard dan halaman lain tak memuat apa pun).
- 26 tabel daftar di 26 halaman: 15 daftar lengkap (urut + kotak cari + info — mis. audit trail, log aplikasi,
  laporan laba rugi, SPT PPh 23, pengguna, paket, keberangkatan, papan operasional) dan 11 daftar yang sudah
  dicari + dipaginasi server (mode `"urut"`: hanya mengurutkan baris halaman itu — kotak cari ganda membingungkan).
  Urutan awal tetap dari server; kolom tanpa judul (aksi) dan `.no-sort` tak bisa diurutkan/dicari.
- Jenis data dikenali dari format MHUTU (`assets/js/tables.js`): tanggal `dd-mm-yyyy` & ISO, "2 Januari 2027"
  (dengan pelengkap Hijriah), angka gaya Indonesia (`Rp 1.234.567`, `12,5%`, `1.234,56`) → terurut benar, bukan
  alfabetis; tanggal tak sah (31-04, 29-02 non-kabisat) ditolak. Teks antarmuka & `aria-label` bahasa Indonesia.
- Warna, batas, dan jarak sel lewat token CSS `--dt-*` pada `.dt-container` (bukan `:root`: variabel tema gelap
  ditimpa `bridge.css` pada `.content`/`body`, dan variabel CSS diselesaikan pada elemen tempat ia dideklarasikan)
  → benar di tema bawaan, AdminLTE, Gentelella, terang & gelap.
- **Kotak pilih yang bisa dicari — Tom Select 2.7.0 di-vendor** (`assets/vendor/tom-select/`, Apache-2.0; build
  `base` tanpa plugin + gaya dasar). Untuk daftar panjang: 13 select bertanda pada 9 tampilan formulir, beberapa
  tampil berulang per baris (kloter/agen/jamaah pada booking
  baru, akun di jurnal umum, item & supplier pembelian, item gudang, jamaah vault, paket keberangkatan, filter akun
  buku besar); pilihan 3–5 opsi tetap `<select>` asli. `<select>` asli tetap ada di formulir (nilai terkirim sama,
  `required` tetap berlaku), urutan opsi tetap dari server, select yang muncul kemudian (baris formulir ditambah
  JS) dipasang otomatis (`assets/js/selects.js`).
- **Uji**: `tests/unit/UiAssetsTest.php` (7 uji; suite 67 → 74 uji, 1.739 → 1.856 asersi; 6 mutasi
  `admin_extra_assets()` semuanya membuat uji gagal); `tests/js/tables-detectors.js` (Node, 31 pemeriksaan
  pendeteksi — ikut CI; 4 mutasi terbunuh); 18 asersi e2e di `tests/test-themes-e2e.sh` (102 → 120: aset,
  penanda, batas muatan per halaman, 3 shell, sumber HTML tetap tabel/select biasa); `tests/browser-ui-check.sh`
  (Chrome — bukan CI): urut naik/turun/hapus urutan, cari → nol hasil → kembali, pilih opsi → `<select>` asli &
  `FormData` ikut (termasuk pilihan ganda), 3 tema terang/gelap + ponsel, konsol bersih.

- **PDF resmi: faktur & kwitansi — FPDF 1.9.0 di-vendor** (`app/lib/fpdf/`, 18 berkas tak diubah, tiap
  berkas = hash blob Git tree resmi tag `1.9.0`; `license.txt` salinan utuh — izin bebas tanpa syarat
  pemberitahuan). `app/pdf.php` menyusun A4 dengan kop, kaki, warna MHUTU: **faktur** (tabel item, subtotal/
  pajak/diskon/total/dibayar/sisa, lanjut halaman bila item panjang) dan **kwitansi** (nama jamaah, jumlah, kanal,
  terbilang bahasa Indonesia, **kode QR** verifikasi, tempat meterai, dua blok tanda tangan; status selain
  terkonsiliasi ditandai "BELUM SAH").
- Unduhan `GET /admin/invoice/{id}/pdf` dan `GET /admin/pembayaran/kwitansi/{id}/pdf` (staf yang login —
  sama seperti halamannya; kwitansi dibatasi tenant); tiap unduhan tercatat di audit trail (`INVOICE_PDF`,
  `RECEIPT_PDF`); penyusunan gagal → halaman "PDF tak tersedia" + `PDF_GAGAL`, bukan berkas setengah jadi.
  Nama berkas dibuat aman (ASCII, tanpa pemisah jalur). Tombol *Unduh PDF* di halaman faktur, tautan PDF di
  daftar tagihan, tautan *Kwitansi PDF* di daftar pembayaran.
- Teks dari database melewati `pdf_text()`: karakter kendali dibuang (penjaga struktur PDF), UTF-8 dibatasi
  ke CP1252 font inti (aksara non-Latin dibuang), metadata UTF-8. Kompresi aliran dimatikan → hasil
  deterministik dan teks bisa diperiksa langsung. FPDF hilang/gagal → fungsi mengembalikan `null`.
- Email kwitansi kini **dilampirkan PDF kwitansi** (`mail_send()` menerima `attach_data` — lampiran dari
  string, tanpa berkas sementara); bila PDF tak dapat disusun, email tetap terkirim tanpa lampiran.
- **Uji**: `tests/unit/PdfTest.php` (11 uji; suite 74 → 85 uji, 1.856 → 1.988 asersi; 9 mutasi terbunuh);
  `tests/test-pdf-e2e.sh` (41 asersi lokal / 37 di CI: unduhan, header, tepi id/tenant/login, audit,
  lampiran email, tautan panel; bila `qpdf`/`pdftotext` ada: validitas pembaca umum + teks Indonesia tampil).
  Installer menampilkan kebutuhan ekstensi `gd` (kode QR).
### Diperbaiki

- Daftar isi README: tautan bagian Kirim Email & Grafik Dashboard menunjuk slug lama (codename 3.5.0 tak lagi
  memakai "&") — diperbarui.
## [3.5.0] — 2027-01-02 — WAKTU DAN KIRIMAN

Tanggal Hijriah di samping tanggal Masehi, kirim email (PHPMailer), dan grafik dashboard (ECharts) —
tiga langkah rencana adopsi open-source (`docs/OPEN-SOURCE-RADAR.md` §9) sekaligus penguatan pembatas
folder web. Dikembangkan di cabang `feat/v3.5.0-hijri-email-grafik` (PR #2); masuk ke `main` setelah
penggabungan. Angka uji terakhir di cabang: unit 67 uji / 1.739 asersi; e2e tema 102, email 61;
matriks 6 batch × 3 tema 906 PASS / 0 FAIL.

### Ditambahkan

- **Tanggal Hijriah di samping tanggal Masehi — tanpa pustaka, tanpa permintaan jaringan.**
  Server hanya menaruh penanda kosong: `hijri_hint()` menghasilkan `<small class="hijri" data-hijri="YYYY-MM-DD">`,
  `tanggal_id_hijri()` menggabungkannya dengan tanggal Masehi dalam satu ekspresi aman-HTML
  (`app/helpers.php`). Teksnya diisi di browser oleh `assets/js/hijri.js` lewat `Intl` bawaan
  (kalender Umm al-Qura, lokal `id-u-ca-islamic-umalqura-nu-latn`). Browser/ICU tanpa kalender Islam
  atau tanggal tak valid → penanda dilepas; tanggal Masehi tetap tampil utuh; tanpa JS: tak ada yang tampil.
  Dipakai di: daftar keberangkatan (baris kedua di tiap sel tanggal — kolom tak melebar di ponsel),
  manifest kloter, kartu keberangkatan halaman paket publik, status portal jamaah, dan boarding pass.
  Contoh: `1 Februari 2027 (24 Syakban 1448 H)`.
- **Uji**: `tests/unit/HijriTest.php` (4 uji; suite 47 → 51 uji, 1.568 → 1.593 asersi); 13 asersi e2e
  server di `tests/test-themes-e2e.sh` (77 → 90: aset, penanda seed, shell 3 tema memuat skrip, situs publik);
  `tests/browser-hijri-check.sh` — pengisian di Chrome sungguhan pada 3 tema terang/gelap + ponsel
  (butuh `agent-browser`; **tidak dijalankan di CI**).
- CSS `small.hijri` di `assets/css/admin-content.css` dan `assets/css/mhutu.css` (ikut warna teks tema).

- **Kirim email — PHPMailer 7.5.3 di-vendor, tanpa Composer** (`app/mail.php`, panduan `docs/EMAIL.md`).
  Fungsi `mail()` bawaan PHP tidak dipakai. **Bawaan mode SPOOL**: pesan MIME utuh hanya ditulis ke
  `data/mail-spool/` — tidak ada email nyata yang terkirim sampai DIREKTUR menyetel SMTP (mode `smtp`,
  atau `off`). Mode `smtp` tanpa host otomatis jatuh ke SPOOL. `mail_send()` tidak pernah melempar
  pengecualian; tiap percobaan tercatat di tabel `mail_log` (migrasi `0008_mail_log`), dan yang **gagal** juga
  masuk audit trail (`MAIL_SEND`, alamat tersamar) — kirim yang berhasil tidak membanjiri audit
  (setiap entri audit per email sukses mendorong kejadian lain keluar dari halaman audit).
- **Pemicu email**: mencatat pembayaran (`/admin/pembayaran/save`) → kwitansi ke email tiap jamaah pada
  booking yang punya email valid (kegagalan email tidak menggagalkan pencatatan); tombol *Kirim Email
  Uji* di `Pengaturan → Email & SMTP` (form terpisah; **hanya DIREKTUR** yang bisa mengubah/menguji;
  FINANCE dll hanya melihat status).
- **Konfigurasi**: setting `mail_mode`, `smtp_host`, `smtp_port`, `smtp_secure`, `smtp_user`, `smtp_pass`,
  `mail_from`, `mail_from_name`; environment `MHUTU_SMTP_HOST/PORT/SECURE/USER/PASS` **menang** atas
  setting, dan boleh ditulis di berkas `env_file` (`config.php`) — untuk hosting yang tak bisa menyetel env.
- **Vendor**: 9 berkas di `app/lib/PHPMailer/` (src, LICENSE LGPL-2.1, composer.json) — tidak diubah;
  setiap berkas dicek terhadap **hash blob Git** tree resmi tag v7.5.3 + SHA-256 (`SHA256SUMS.json`);
  `tests/vendor-check.php` menjalankannya di CI. PHPStan mengecualikan `app/lib` dari analisis
  (simbol tetap dikenal).
- **Uji**: `tests/unit/MailTest.php` (10 uji; suite 51 → 61 uji, 1.593 → 1.681 asersi; 8 dari 9 mutasi
  terbunuh — 1 ekuivalen karena PHPMailer juga menetralkan CR/LF di header); `tests/test-mail-e2e.sh`
  (61 asersi) memakai **SMTP tiruan** `tests/fake-smtp.php` (127.0.0.1:2525, tanpa TLS/auth): spool,
  off, SMTP sungguhan, port tertutup, STARTTLS ditolak, kait kwitansi, peran, CSRF, validasi isian,
  sandi tidak dirender, `env_file`; installer menampilkan kebutuhan ekstensi `ctype`/`filter`/`hash`.

- **Grafik dashboard interaktif — Apache ECharts 6.1.0 di-vendor** (`assets/vendor/echarts/`, Apache-2.0;
  `LICENSE` + `NOTICE` disertakan; tarball npm resmi dicek terhadap `integrity`/`shasum`, SHA-256 tiap berkas
  di `SHA256SUMS.json`, diperiksa CI bersama PHPMailer oleh `tests/vendor-check.php`). **Hanya dimuat di
  halaman Dashboard** (`echarts.min.js` 1,12 MB ≈ 369 KB gzip) bersama `assets/js/charts.js`.
- Dua grafik: **Tren 14 hari** (batang nilai booking + garis pembayaran ter-rekonsiliasi; deret harian kontinu —
  `admin_trend_series()`) dan **Status Booking** (donat — `admin_booking_status_counts()`). Warna diambil dari
  variabel CSS tema (`--ink`, `--gold`, …) dan digambar ulang saat mode terang/gelap berganti — benar di
  tema bawaan, AdminLTE, Gentelella (terang & gelap).
- **Pemuatan bertahap**: tanpa JS/ECharts grafik batang SVG lama + tabel data (`<details>`) tetap tampil;
  kanvas hanya muncul bila berhasil digambar. Atribut milik MHUTU bernama `data-mhutu-chart` — `data-chart`
  dipakai bundel Gentelella untuk auto-init (tabrakan → error konsol; lihat `docs/TEMA.md` §5).
- Uji: `tests/unit/ChartTest.php` (6 uji; suite 61 → 67 uji, 1.681 → 1.739 asersi); 12 asersi e2e di
  `tests/test-themes-e2e.sh` (90 → 102: aset, markup, data, hanya dimuat di dashboard); `tests/browser-charts-check.sh`
  (Chrome: 2/2 kanvas tergambar di 3 tema × terang/gelap + ponsel, konsol bersih, fallback saat ECharts diblokir — bukan CI).

### Keamanan

- **`data/` tidak lagi dilayani lewat web** (Apache: `RewriteRule ^data(/|$) - [F]`; server bawaan:
  `router.php` 404). Sebelumnya `.htaccess` hanya memblokir `*.sqlite*` — `data/logs/*.log`, cadangan,
  dan (di server bawaan) bahkan DB SQLite bisa diambil lewat URL. Unggahan tetap hanya lewat rute
  terautentikasi `/admin/vault/download/{id}`; tidak ada tautan publik yang menunjuk ke `data/`.
- **`app/` dan `tests/` ditolak** di Apache; skrip uji `tests/setup-demo.php` kini memeriksa
  `PHP_SAPI === 'cli'` — tanpa itu, bila repo diterapkan utuh (deploy.sh resmi tidak menyalin `tests/`)
  dan `register_argc_argv` aktif, `/tests/setup-demo.php?--force` bisa menimpa `config.php` dan
  menghapus DB. Berlaku juga untuk `tests/vendor-check.php` dan `tests/fake-smtp.php`.
- Email: CR/LF pada alamat/subjek/nama dilipat satu baris (anti injeksi header `Bcc:`/`Cc:`); sandi
  SMTP tidak pernah dirender dan `mail_status()` tidak mengembalikannya; alamat di audit trail tersamar;
  STARTTLS wajib kecuali `none` (hanya untuk uji lokal); `X-Mailer: MHUTU`.
- Rule `.htaccess` baru perlu **diverifikasi di Apache/cPanel sungguhan** (hanya diuji pada aturan
  penulisan + server bawaan PHP).

### Diketahui

- Email: belum diuji dengan **SMTP penyedia sungguhan, Apache/cPanel, MySQL**; sandi yang disimpan lewat
  formulir tersimpan polos di `settings` (gunakan `MHUTU_SMTP_PASS`/`env_file` di produksi); pesan SPOOL
  tidak otomatis dikirim saat mode berganti (hanya tercatat); belum ada lampiran PDF, opt-out, atau email OTP.
- Hijriah adalah **perkiraan hitungan** (Umm al-Qura). Silang-cek 13 tanggal terhadap perhitungan
  kalender Islam tabel independen: 9 identik, 4 beda +1 hari. Tanggal resmi mengikuti rukyat Kemenag
  dan dapat berbeda sehari — tooltip penanda menyebutnya.
- Nama bulan selalu bahasa Indonesia (elemen ditandai `lang="id"`), termasuk di tampilan bahasa lain.
- Tanggal disimpan tetap Masehi (ISO); Hijriah hanya soal tampilan dan dihitung di perangkat pengguna.
- Grafik: bundel ECharts 1,12 MB (≈369 KB gzip) hanya dimuat di Dashboard; tanpa JavaScript/ECharts hanya
  grafik SVG statis + tabel data yang tampil. Warna grafik mengikuti variabel CSS tema bawaan, AdminLTE,
  dan Gentelella — tema baru wajib menyediakan variabel itu (`--ink`, `--gold`, `--ok`, `--navy-2`, …).

## [3.4.0] — 2027-01-02 — FONDASI TERUJI

Fondasi mutu: **analisis statis PHPStan** dan **uji unit PHPUnit** masuk CI (tanpa Composer),
dan **keluar sesi panel admin** kini hanya lewat POST + token CSRF. Tanpa perubahan skema
database, tanpa dependensi runtime baru.

### Mengapa versi MINOR (3.3.0 → 3.4.0)?

1. **Aditif**: variabel environment `MHUTU_CONFIG_FILE`, tombol keluar di topbar Gentelella,
   job CI `phpstan` dan `unit`, pembuka cache registri tema.
2. **Satu perilaku berubah — demi keamanan**: GET `/admin/logout` tidak lagi mengakhiri sesi
   (harus POST + token). Integrasi lama yang memanggil GET akan mendapat halaman konfirmasi,
   bukan keluar.
3. **Nol dependensi runtime**: PHPStan & PHPUnit hanya alat CI dari PHAR resmi.

### Ditambahkan

- **Analisis statis PHPStan di CI** (`phpstan.neon`, job `phpstan`): PHPStan 2.4.1 dijalankan
  dari PHAR resmi dengan SHA-256 dipatok — tanpa Composer, bukan dependensi runtime. Level 5 pada
  `app`, `admin`, `themes`, `views`, `api`, `lang`, `tests` dan skrip akar dengan target PHP 8.2.
  Temuan warisan lama dibekukan di `phpstan-baseline.neon` (308 temuan); **kode baru harus bersih**.
- Stub analisis `tests/stubs/mhutu-constants.php` — hanya dipindai PHPStan: PHPStan membuang
  `define('MHUTU_ROOT', dirname(__DIR__))` (nilai hasil fungsi), sehingga semua pemakaian
  `MHUTU_ROOT` sempat dilaporkan "not found".

- **Uji unit PHPUnit 11.5.58 di CI** (job `unit`, PHAR resmi SHA-256 dipatok, tanpa Composer):
  46 uji / 1.566 asersi — QR (struktur ISO 18004, pemilihan versi, PNG), rantai audit
  tamper-evident, Theme Manager, penolong umum, cache settings. Berjalan ±0,1 detik.
  Isolasi lewat variabel environment `MHUTU_CONFIG_FILE` (`app/bootstrap.php`): DB SQLite
  sementara di `sys_get_temp_dir()`; `config.php` instalasi & DB sungguhan tak disentuh.
  Stub analisis `tests/stubs/phpunit.php` (PHAR tak bisa dipindai PHPStan).

### Keamanan

- **Keluar sesi hanya lewat POST + token CSRF.** Sebelumnya `/admin/logout` menerima GET tanpa
  CSRF — siapa pun bisa memaksa admin keluar lewat tautan/gambar tersembunyi. GET kini hanya
  menampilkan halaman konfirmasi (`admin/views/logout.php`); sesi tetap hidup. Tombol "Keluar" di
  ketiga tema menjadi form POST + token (tema bawaan tampil identik dengan tautan lama).
- Gentelella: `<meta name="csrf-token">` + alias kolom `_token` di `csrf_check()` — dibaca bundle
  untuk form keluar bawaannya ("Sign out?"). Tanpa JS, tombol keluar di topbar tetap tersedia.
- `auth.php` tema mengambil judul dari pemanggil ("Masuk" / "Keluar"), bukan hard-code.
- Uji: 13 asersi e2e baru (GET tidak mengakhiri sesi, POST tanpa token → 419, POST + token keluar,
  alias `_token`, form keluar di tiap shell) — suite tema 64 → 77 asersi; +1 uji unit.

### Diubah

- `theme_list(bool $fresh = false)` + `theme_registry_reset()`: registri tema bisa dibangun ulang
  (dipakai uji unit & alat diagnostik; permintaan normal tak terpengaruh).
- **CI menguji komit yang memicu** (push / kepala PR) di semua job. Sebelumnya `git clone` tanpa
  cabang selalu mengambil `main`, sehingga centang CI pada pull request menguji `main`, bukan isi PR.

### Diperbaiki

- **`theme_is_personal()` melapor `true` untuk tema pribadi yang sudah tidak ada** — ditemukan
  uji unit: dengan id yang sudah dihapus dari registri, halaman /admin/tema sempat menampilkan
  pemberitahuan "Anda memakai tema pribadi …" padahal tema aktif adalah default.
- Temuan PHPStan yang nyata:
- `api/index.php`: enam `break` tak terjangkau setelah `api_out()` (`never` selalu berhenti).
- Tipe balik `invoice_lines_replace()`, `fee_schedule_save()`, `fx_rate_save()`: tak pernah
  mengembalikan `array` — dihapus dari tipe deklarasi (`string|bool`).
- `bag_set_last_scan_result()`: ekspresi `?? !==` yang bergantung presedensi dibuat eksplisit
  (hasil runtime sama, maksud kini terbaca).
- Seed (`app/schema.php`): perbandingan `commissionMode` int-dengan-string selalu salah —
  **laten**, karena blok komisi seed tak pernah jalan (tidak ada booking-seed lewat agen).
- 3-way match: kondisi mati `$res === true` (`three_way_match()` mengembalikan `array|string`).
- Templat tema: deklarasi `@var $theme_id` untuk variabel yang di- `extract()` `theme_layout()`.

### Diketahui

- Gentelella: saat "Sign out?" dari menu akun bundle, konsol mencatat `InvalidStateError:
  Transition was aborted` (transisi tampilan dibatalkan karena navigasi) — perilaku bundle
  upstream, tanpa efek pada fungsi; navigasi biasa bersih.
- Rantai audit tanpa "jangkar" eksternal tidak mendeteksi pemotongan EKOR (penghapusan event
  terakhir); yang berubah hanya jumlah event. Tercatat sebagai uji yang mendokumentasikan batasan.
- Seed tidak menulis event audit (hanya tindakan nyata) — smoke test CI memverifikasi rantai kosong
  secara vakum; kelengkapan rantai diuji di uji unit.
- Baseline PHPStan memuat 304 "variabel mungkin belum terdefinisi" dari view lama (variabel opsional
  hasil `extract`) dan 4 temuan kecil (dua `use` closure tak terpakai di `app/qrcode.php`, dua
  perbandingan defensif yang selalu salah). Turunkan bertahap dengan `--generate-baseline`.

## [3.3.0] — 2027-01-01 — WAJAH TERPILIH

Panel admin multi-tema: **AdminLTE 4** dan **Gentelella 2026 v4** terpasang sebagai tema
pilihan di samping tema bawaan — dipilih admin, mode gelap menyeluruh, tanpa build,
tanpa CDN, tanpa menyentuh satu pun file view. Rincian: `docs/TEMA.md`.

### Mengapa versi MINOR (3.2.0 → 3.3.0), bukan MAYOR? — tetap bertahap

1. **Aditif dan opsional.** Default sistem tetap MHUTU Klasik; skema database, jurnal,
   komisi, dan semua alur batch 1–6 **tidak berubah** (6 batch uji e2e = 302 asersi lolos
   di ketiga tema).
2. **Nol dependensi PHP runtime.** Yang ikut ke repo hanya aset front-end dist milik
   dua tema (MIT), disalin dari paket npm resmi — bukan pustaka PHP, bukan composer.
3. **Tanpa kewajiban kepatuhan baru.** Perubahan tema tercatat di audit trail yang sudah ada.

### Ditambahkan

- **Theme Manager** (`app/theme.php`): registri tema dari `themes/<id>/manifest.php`,
  prioritas `?theme=` (pratinjau sesi) → pilihan pribadi → default sistem → tema bawaan.
  Tema dengan aset/layout hilang **jatuh ke tema bawaan** — panel tidak pernah blank.
  Jalur pemulihan: `/admin/?theme=mhutu`.
- **Tema AdminLTE 4** (`themes/adminlte/`): AdminLTE 4.10.6 + Bootstrap 5.3.9 (bundle).
  Sidebar treeview + filter menu, toggle sidebar (keadaan tersimpan), layar penuh,
  menu warna terang/gelap/otomatis, menu pengguna, halaman login mandiri.
- **Tema Gentelella 2026 v4** (`themes/gentelella/`): Gentelella 4.2.2 (vanilla JS, tanpa
  Bootstrap/jQuery). Shell dirender di server mengikuti `shell-render.js`; JSON island
  (`gentelella-shell-config`) mengisi tautan dan **palet perintah Ctrl+K dengan 29 modul**.
  Sidebar rail (64px), laci seluler, toggle tema. `theme.js` menetralisir perilaku demo
  template (submit palsu form tanpa `action`, chip interaktif, "Lock screen", service worker).
- **Halaman Tampilan & Tema** (`/admin/tema`): kartu tema + pratinjau warna, pilihan
  *hanya saya* / *semua admin* (DIREKTUR), penjelasan pemulihan.
- **Mode gelap** untuk kedua tema: permukaan Bootstrap/Gentelella dipetakan ke variabel
  konten; kontrol form, chip, tabel, dan cetak ikut.
- **Fungsi bantu**: `settings_reset()` (cache settings per-request kini bisa dikosongkan),
  9 ikon shell baru di `icon_svg()` (menu, layar penuh, matahari/bulan, dll.).
- **Uji**: `tests/test-themes-e2e.sh` (64 asersi), `tests/setup-demo.php` (lingkungan uji
  yang dapat direproduksi — menolak menimpa `config.php` tanpa `--force`), job CI `e2e-tema`.
- **Dokumentasi**: `docs/TEMA.md`, `docs/OPEN-SOURCE-RADAR.md` (rujukan open-source
  dengan metadata terverifikasi), README tema berisi SHA-256 aset.

### Diubah

- `admin_render()` merangkai view lewat `theme_layout()` — satu pintu untuk 55 view.
- Gaya konten dipisah dari shell: **`assets/css/admin-content.css`** (dipakai semua tema,
  + "pelindung" reset global) dan `assets/css/admin.css` kini hanya shell tema bawaan.
  Tampilan tema bawaan identik dengan 3.2.0.
- Menu admin bersumber dari `theme_nav_items()` (satu sumber untuk semua tema); item baru
  **Tampilan & Tema**. Tiga label grup diringkas ("Penjualan", "Pengadaan", "Laporan").
- `.htaccess` root + `themes/.htaccess`: skrip PHP tema/layout ditolak bila diakses langsung.
- Versi: `3.3.0` · codename `WAJAH TERPILIH`.

### Diperbaiki

- **Aset vendor tema kini ikut ke git.** `.gitignore` lama (`vendor/`) diam-diam
  mengabaikan `themes/*/vendor/` — di mesin pengembang tema tampak normal, tetapi clone
  atau CI baru akan kehilangan AdminLTE & Gentelella dan jatuh ke tema bawaan. Ditambah
  pengecualian eksplisit + langkah penjaga di job CI `e2e-tema`.
- **`themes/` ikut ke jalur deploy cPanel tanpa rsync & rollback.** `.cpanel/deploy.sh`
  (salin versi baru + arsip rilis) dan `.cpanel/rollback.sh` menyalin EKSPLISIT per item —
  daftar itu kini memuat `themes`. Jalur rsync tidak terpengaruh (tidak ada exclude `vendor`).
- **Nama & peran admin kini tampil di header tema bawaan** — sebelumnya selalu "Admin":
  `$me` tidak pernah terdefinisi di scope layout.
- **Ikon "Integritas Audit Trail" raksasa** (`ic-mini` tanpa aturan ukuran) di semua tema.
- Fokus keyboard pada tombol kini terlihat (`:focus-visible`).

### Keamanan (ringkas)

- Aset pihak ketiga hanya dari paket npm resmi; lisensi MIT disertakan; tanpa CDN —
  nol request browser ke pihak ketiga. Jejak SHA-256 di `themes/*/README.md`.
- Id tema whitelist ketat (`[a-z0-9_-]` + registri); JSON island di-escape (`JSON_HEX_*`);
  pilihan tema lewat POST + CSRF; audit untuk semua perubahan (termasuk penolakan).
- `tests/setup-demo.php` tidak akan menyentuh instalasi sungguhan.

### Uji

- PHP lint 8.2 bersih (CI). SQLite smoke test CI lolos.
- `test-batch1–6-e2e.sh` × 3 tema sebagai default: **29 · 50 · 38 · 47 · 67 · 71 asersi, 0 gagal**.
- `test-themes-e2e.sh`: 64/64 di ketiga kondisi awal; validasi visual 40+ tangkapan layar
  (terang/gelap/seluler) dan uji interaksi (treeview, filter menu, palet Ctrl+K, laci, rail).

### Diketahui (belum diperbaiki)

- Label bawaan JS Gentelella berbahasa Inggris ("Sign out?", "Profile") — menambal bundle
  upstream sengaja dihindari.
- `/admin/logout` masih menerima GET (warisan). Disarankan POST + CSRF.

## [3.2.0] — 2027-01-01 — JAMAAH TERHUBUNG

Batch 6 selesai penuh: **Portal Jamaah OTP**. Untuk pertama kalinya jamaah melihat
sendiri seluruh status perjalanannya — dokumen, tagihan, itinerary, kamar, bus,
bagasi, hingga QR boarding pass — langsung dari sistem yang sama yang dipakai staf.
Yang jamaah lihat bukan lagi versi cerita, tapi **data yang sama satu sumber kebenaran**.

### Mengapa versi MINOR (3.1.0 → 3.2.0), bukan MAYOR? — tetap bertahap

Disiplin MHUTU: **tidak ada kenaikan versi tanpa alasan tertulis**. Batch 6
menempati versi MINOR (bukan 4.0.0) karena empat penyebab berikut:

1. **Modul aditif, bukan perubahan mesin inti** — mesin keuangan (double-entry,
   rekonsiliasi, komisi) dan mesin operasional (readiness, manifest, QR bagasi)
   **tidak berubah perilaku sama sekali**. Batch 6 hanya *membuka jendela* ke
   data yang sudah dihasilkan modul lama. Bandingkan dengan v3.0.0 yang mengubah
   cara uang diakrual — itu MAYOR; ini jendela, bukan mesin baru.
2. **Kewajiban kepatuhan baru: NOL — malah memperkuat yang sudah ada.** Portal
   menerapkan prinsip hak akses subjek data (UU PDP No. 27/2022 Pasal 11: subjek
   berhak mengakses datanya sendiri) TANPA menambah kewajiban formal baru: tidak
   ada laporan regulator baru, tidak ada perubahan struktur pajak, tidak ada
   perubahan pola jurnal. Data yang tampil di portal hanya milik jamaah yang
   berhasil memverifikasi OTP — *sharing kecil, kontrol besar*.
3. **Skema bertambah 3 kolom, bukan 3 tabel** — `portal_otps` (sudah ada sejak
   baseline) diperluas `bookingCode`, `channel`, `requestIp` via migrasi 0007
   dengan ALTER terjaga (idempoten, tidak merusak instalasi lama). Tidak ada
   tabel baru, tidak ada perubahan tabel lama yang memecah kompatibilitas.
4. **Tetap bertahap** — `v3.0.0` ekosistem agen → `v3.1.0` pengadaan & gudang →
   **`v3.2.0` portal jamaah**. Satu batch = satu rilis = satu penyebab. Kenaikan
   MAYOR berikutnya tetap disiapkan untuk batch yang mengubah cara sistem
   menghasilkan uang atau memenuhi hukum (kandidat: Batch 9 SaaS multi-tenant).

### Ditambahkan

- **Login OTP 6 digit** (`/portal` → `/portal/verify`):
  - Jamaah memasukkan **kode booking + nomor telepon**; telepon dicocokkan
    **PENUH** (bukan 4 digit terakhir seperti portal lama) dengan salah satu
    jamaah di booking — upgrade keamanan signifikan.
  - OTP disimpan sebagai **hash SHA-256 + pepper** (`otp_pepper` di config) —
    kode polos tidak pernah ada di database; sekali pakai; kedaluwarsa 10 menit.
  - **Terkunci setelah 5 kali salah** (attempts tercatat per baris) + **batas
    laju 5 permintaan per nomor per jam**; OTP lama otomatis mati saat kode baru
    diminta untuk kombinasi sama.
  - Dua kanal kirim: **mode demo** (kode tampil sekali di halaman verifikasi —
    untuk uji/demo tanpa gateway) dan **WhatsApp gateway** (POST JSON ke URL
    gateway yang diatur di Pengaturan admin). Kanal + IP peminta tercatat.
  - **Nomor telepon tidak pernah lewat URL** — konteks OTP disimpan di sesi;
    sesi portal sepenuhnya terpisah dari sesi admin; `session_regenerate_id`
    saat masuk dan keluar; seluruh form ber-CSRF.
- **Halaman status lengkap jamaah** (`/portal/status`) — semua data dari tabel
  sistem yang sama (bukan snapshot statis):
  - **Rencana perjalanan**: paket, kloter, tanggal berangkat/pulang, hotel
    Makkah/Madinah, maskapai.
  - **Jamaah & dokumen**: kartu per jamaah dengan chip status 6 dokumen
    (paspor, visa, foto, KTP, vaksin, manasik) + jumlah dokumen ber-hash di vault.
  - **Tagihan & pembayaran**: invoice + bukti bayar + progress bar terbayar
    (dihitung dari `receipts` terekonsiliasi) + sisa tagihan.
  - **Rooming**: nomor kamar, tipe (Single/Double/Triple/Quad), hotel — per jamaah.
  - **Bus & kursi**: nomor bus, kursi, plat — per jamaah.
  - **Bagasi**: kode tag bagasi + status (dibuat/dimuad/dikeluarkan).
  - Interaksi jamaah **hanya baca** — tidak ada tombol yang bisa mengubah data
    operasional/keuangan (prinsip: jamaah melihat, staf memutuskan).
- **QR boarding pass jamaah** (`/portal/boarding`): satu boarding pass per
  jamaah, siap cetak (CSS `@media print`, satu kartu tidak terpotong halaman),
  berisi QR payload `mhutu-board-v1|booking|kloter|bpId|nama|checksum8` —
  checksum SHA-256 8 hex dengan pepper yang sama sehingga QR tangan-tangan
  tempelan tidak valid. Berfungsi untuk check-in bandara, hotel, dan bus kloter.
- **Monitor admin** (`/admin/portal-log`, sidebar baru "Portal Jamaah"):
  statistik 24 jam (permintaan, masuk sukses, gagal/terkunci, OTP aktif),
  tabel 50 OTP terakhir (telepon tersamar, status chip), dan 15 jejak audit
  portal terbaru — semuanya mengalir ke rantai hash tamper-evident yang sama.
- **Panel dashboard "Portal Jamaah Terhubung"** (Batch 6) dengan 4 KPI.
- **Pengaturan admin baru**: kanal OTP (`demo`/`wa`) + URL gateway WhatsApp —
  tersimpan lewat halaman Pengaturan yang sudah ada (audit `SETTINGS_SAVE`).
- **Migrasi 0007** — sinkron kolom `portal_otps` + data demo rooming/bus/bagasi
  untuk booking pertama (idempoten; instalasi berisi tidak disentuh).
- **i18n penuh 3 bahasa** (ID/EN/AR) untuk seluruh halaman portal baru,
  termasuk dukungan RTL untuk teks Arab.
- **Uji end-to-end** `tests/test-batch6-e2e.sh` — 60 asersi: alur OTP lengkap
  (salah 5× → terkunci, batas 5/jam, sekali pakai), sesi portal terproteksi,
  status lengkap 7 seksi, boarding pass QR, monitor admin, dan jejak audit.

### Dihapus

- Pemeriksaan cepat lama "kode booking + 4 digit terakhir telepon" di `/portal`
  (tanpa OTP) — digantikan alur OTP yang jauh lebih kuat. Fungsi `portal_check()`
  lengkap dengan panggilan SQL-nya dibuang dari codebase (tidak ada pemanggil).

### Keamanan (ringkas)

| Mekanisme | Nilai |
|---|---|
| Penyimpanan OTP | hash SHA-256 + pepper (`otp_pepper` config) |
| Umur OTP | 10 menit, sekali pakai, mati saat ganti baru |
| Batas percobaan | 5 salah → kode terkunci (audit `PORTAL_OTP_LOCKED`) |
| Batas laju | 5 permintaan/nomor/jam (audit `PORTAL_OTP_LIMIT`) |
| Pencocokan telepon | penuh + normalisasi 62→0, bukan 4 digit |
| Sesi | terpisah dari admin, regenerate saat masuk/keluar |
| CSRF | wajib di semua POST portal |
| QR boarding | checksum 8 hex ber-pepper — anti tempelan palsu |

## [3.1.0] — 2027-01-01 — AMANAH BERBUKTI

Batch 5 selesai penuh: **Vault Dokumen + Supplier 3-Way Match + Gudang**.
Setiap rupiah yang keluar ke supplier kini berdiri di atas **tiga bukti yang
harus cocok** — PO bergaris → barang diterima (GR) → faktur supplier — dan
setiap dokumen jamaah tersimpan dengan identitas hash SHA-256 yang diverifikasi
ulang setiap kali diunduh. *Amanah berbukti* = kejujuran yang tidak perlu
diklaim, karena tinggal dibuka dan ditunjuk.

### Mengapa versi MINOR (3.0.0 → 3.1.0), bukan MAYOR? — tetap bertahap

Disiplin MHUTU: **tidak ada kenaikan versi tanpa alasan tertulis**. Batch 5
menempati versi MINOR (bukan 4.0.0) karena empat penyebab berikut:

1. **Modul aditif, bukan perubahan mesin inti** — cara pendapatan dihasilkan
   dan dibagi (mesin komisi tiered + downline v3.0.0, rekonsiliasi pembayaran
   v1.2.0) **tidak berubah sama sekali**. Batch 5 menambah domain baru
   (pengadaan, gudang, arsip dokumen) *di samping* domain yang sudah ada.
   Bandingkan dengan v3.0.0 yang mengubah perilaku bisnis inti (komisi diakrual
   otomatis saat rekonsiliasi) — itu MAYOR; ini pelengkap.
2. **Tidak ada kewajiban kepatuhan baru** — v3.0.0 menyentuh kewajiban pajak
   (SPT Masa PPh 23) sehingga menyiratkan tanggung jawab legal baru. Batch 5
   memperkuat kepatuhan yang sudah ada (audit trail, double-entry) tanpa
   menambah kewajiban formal kepada regulator.
3. **Skema tidak bertambah** — seluruh 13 tabel Batch 5 (vault_files,
   supplier_order_lines, goods_receipts(+lines), supplier_invoices(+lines),
   supplier_payments, warehouses, inventory_items, stock_movements,
   stock_opnames(+lines)) **sudah ada sejak baseline 85 tabel**. Migrasi 0006
   hanya menyinkronkan schema + menebalkan data demo — tidak ada perubahan
   struktur yang merusak instalasi lama.
4. **Tetap bertahap** — `v1.0.0` fondasi → `v1.1.0` operasional harian →
   `v1.2.0` keuangan menyeluruh → `v2.0.0` logistik perjalanan → `v3.0.0`
   ekosistem agen → **`v3.1.0` pengadaan & gudang**. Satu batch = satu rilis =
   satu penyebab. Kenaikan ke MAYOR berikutnya disiapkan untuk batch yang
   memang mengubah cara sistem menghasilkan uang atau memenuhi hukum
   (kandidat: Batch 9 SaaS multi-tenant penuh).

### Ditambahkan

- **Vault dokumen jamaah** (`vault_files`) — halaman admin `/admin/vault`:
  - Upload dokumen (paspor, visa, foto, vaksin, KTP, KK, buku nikah, surat
    sehat, tiket, kontrak) → **hash SHA-256 dihitung dari isi berkas** dan
    disimpan sebagai identitas dokumen, terikat ke jamaah (opsional).
  - **Blokir tipe berbahaya sebelum menyentuh disk**: 38 ekstensi dilarang
    keras (php, phtml, phar, exe, bat, sh, js, html, svg, htaccess, dll.) +
    daftar putih 18 ekstensi dokumen/gambar; MIME diperiksa via `finfo`;
    ukuran dibatasi 1 B – 10 MB.
  - **Verifikasi integritas saat diunduh**: `hash_file()` dibandingkan dengan
    hash tercatat — berkas yang diubah diam-diam di penyimpanan → unduhan
    diblokir + audit `VAULT_HASH_MISMATCH`. Unduhan mode attachment +
    `X-Content-Type-Options: nosniff`.
  - Alur verifikasi staf: menunggu_verifikasi → terverifikasi / ditolak;
    hapus dokumen hanya menghapus berkas fisik bila hash tak dipakai baris
    lain (dupe file tidak menggandakan penyimpanan); **jejak audit tidak
    pernah ikut terhapus**.
- **Pembelian 3-way match** — halaman `/admin/pembelian`:
  - **PO bergaris** (`supplier_order_lines`): nilai PO = Σ(qty × harga satuan)
    — dihitung sistem, tidak bisa diketik manual; garis dapat terikat item
    inventori; garis kosong diabaikan; validasi qty & harga > 0.
  - **Goods Receipt** (`goods_receipts`, `goods_receipt_lines`): terima
    parsial atau penuh per garis; **guard over-receipt** (kumulatif GR >
    qty PO → ditolak dengan sisa yang dijelaskan); barang diterima yang
    terikat item otomatis menjadi mutasi stok MASUK; PO penuh → status
    `fulfilled` otomatis.
  - **Faktur supplier bergaris** (`supplier_invoices`, `supplier_invoice_lines`):
    nomor faktur duplikat ditolak; setiap penyimpanan faktur langsung
    mengeksekusi 3-way match.
  - **Mesin 3-way match explainable** (`three_way_match`): cocokkan tiap
    garis faktur → garis PO (uraian dinormalisasi) → total barang diterima.
    Verdict per garis: `cocok` / `parsial` (barang diterima belum penuh) /
    `selisih` (uraian tak ada di PO, qty lebih, **harga satuan lebih**,
    atau faktur tanpa garis). Verdict akhir = yang terburuk. Semua alasan
    ditulis di `matchDetail` (JSON) dan ditampilkan sebagai papan penjelasan
    per garis di halaman PO — auditor membaca alasan, bukan menebak angka.
  - **Pembayaran supplier** (`supplier_payments`) dengan jurnal otomatis
    `AUTO_SUPPLIER_PAY`: utang supplier (2-2100) debit, bank (1-1200) atau
    kas (1-1100) credit — seimbang dijamin `journal_post`; **faktur
    berstatus SELISIH diblokir dari pembayaran**; nominal melebihi sisa
    tagihan ditolak; status faktur: tercatat → dibayar_sebagian → dibayar.
- **Gudang & inventori** — halaman `/admin/gudang`:
  - Master item (`inventory_items`) dengan stok rendah (≤ titik pesan)
    ditandai merah.
  - **Satu pintu mutasi** (`stock_move`): MASUK, KELUAR, **MUTASI antar
    gudang** (satu tombol → dua jejak berpasangan `MUTASI_KELUAR` +
    `MUTASI_MASUK` dengan satu nomor referensi TRANSFER), PENYESUAIAN.
    Stok tidak pernah minus — keluar melebihi saldo ditolak dengan sisa
    yang disebut; setiap mutasi menyimpan `balanceAfter`.
  - Gudang baru dapat ditambahkan (kode unik, aktif/nonaktif).
- **Stock opname** — halaman `/admin/gudang/opname`:
  - Hitung fisik per gudang (`stock_opnames`, `stock_opname_lines`) →
    selisih sistem-vs-fisik otomatis menjadi mutasi **PENYESUAIAN** dengan
    saldo akhir eksplisit (`stock_move_set`) — bukan edit diam-diam.
  - Detail opname menampilkan tiga angka jujur berdampingan: sistem, fisik,
    selisih (+/−).
- **Panel dashboard Batch 5** — "Pengadaan & Amanah Berbukti": PO terbuka,
  faktur cocok/selisih, dokumen vault, stok rendah.
- **Migrasi 0006** — sinkron schema + seed demo lengkap idempoten: Gudang
  Jeddah + PO-2026-0003 bergaris (kit 50 × 150rb, koper 10 × 650rb) +
  GR-2026-0001 penuh + faktur SINV-2026-0001 berstatus **cocok** + mutasi
  stok MASUK (kit 250→300, koper 80→90).
- **Menu admin baru**: Vault Dokumen, Pembelian & Supplier, Gudang &
  Inventori, Stock Opname.

### Uji (tests/test-batch5-e2e.sh — 55 asersi)

- Vault: unggah PNG sah → hash tercatat & berkas fisik ada; unggah `*.php`
  → DITOLAK (tipe berbahaya); unggah `*.exe` → DITOLAK; unduh → konten
  identik hash; sahkan/ditolak/hapus tercatat di audit.
- 3-way match: PO baru bergaris → GR parsial → faktur parsial (verdict +
  alasan per garis); GR penuh → faktur harga satuan lebih tinggi → SELISIH;
  bayar faktur SELISIH → diblokir; bayar faktur parsial → jurnal
  AUTO_SUPPLIER_PAY seimbang tercatat.
- Gudang: gudang baru; KELUAR melebihi stok ditolak; KELUAR/MASUK
  `balanceAfter` benar; MUTASI dua jejak satu referensi; opname selisih
  −15 → PENYESUAIAN + saldo sistem ikut benar.
- Audit: PO_CREATE, GR_CREATE, SINVOICE_CREATE, MATCH_RUN,
  SUPPLIER_PAYMENT_CREATE, VAULT_UPLOAD, VAULT_BLOCKED, VAULT_VERIFY,
  VAULT_DELETE, WAREHOUSE_CREATE, STOCK_MOVE, STOCK_TRANSFER, OPNAME_CREATE
  — rantai hash tetap UTUH.

## [3.0.0] — 2026-12-30 — AMANAH EMAS

Batch 4 selesai penuh: **Agen Power Up — mesin komisi ekosistem muhdin.id**.
*Amanah* (أمانة) = amanah — setiap rupiah komisi jaringan kini dihitung dari
aturan yang bisa dibaca, disetujui lewat tata kelola 2 level, dan dilaporkan
ke pajak dengan satu klik.

### Mengapa naik ke versi MAYOR (2.0.0 → 3.0.0)? — tetap bertahap

Alasan (penyebab) v3.0.0, tidak ada versi tanpa alasan:

1. **Mesin pendapatan berubah** — komisi kini diakrual **otomatis saat pembayaran
   direkonsiliasi** (`commission_accrue_receipt`): mode tiered kumulatif tahun
   berjalan, rate_bps, fixed, **plus distribusi jaringan downline 3 level**.
   Cara PT MHUTU GLOBAL SISTEM dan mitranya (arofahajj.com, jaringan MOU
   muhdin.id) menghasilkan dan membagi pendapatan berubah secara permanen —
   ini perubahan perilaku bisnis inti, bukan fitur tambahan.
2. **Tata kelola baru: approval 2 level** — perubahan bps/level struktur
   komisi wajib lewat usulan tertulis → approval level 1 → approval level 2 →
   diterapkan otomatis. Ketika aturan pembagian uang berubah, sistem kini
   menuntut jejak keputusan dua pihak (mou/tata kelola MOU muhdin.id).
3. **Kewajiban kepatuhan baru** — rekap **SPT Masa PPh 23** per agen (potongan
   taxBps) + ekspor CSV siap proses DJP: sistem kini menyentuh domain
   kewajiban perpajakan — tanggung jawab baru yang menyiratkan versi mayor.
4. **Skema bertambah** — kolom approval L1/L2 di `commission_change_requests`
   (migrasi formal 0005) dan semantik baru tabel `commission_tiers`/
   `commission_structures` yang untuk pertama kalinya dipakai end-to-end.
5. **Tetap bertahap** — `v1.0.0` fondasi → `v1.1.0` operasional harian →
   `v1.2.0` keuangan menyeluruh → `v2.0.0` logistik perjalanan → **`v3.0.0`
   ekosistem agen & muhdin.id**. Satu batch = satu rilis = satu penyebab.

### Ditambahkan
- **Komisi tiered kumulatif tahun berjalan** (`commission_tiers`):
  - Tier dihitung dari **basis kumulatif pembayaran terakrual tahun ini**
    (bukan per transaksi) — Silver/Gold/Platinum seeded, tier khusus agen
    menang atas tier global, editor tier di admin (nama, min basis, bps).
  - Akrual otomatis: setiap pembayaran yang direkonsiliasi langsung
    menghasilkan komisi sesuai tier yang dicapai (contoh: bayar 1: basis 0 →
    Silver 2%; bayar 2: basis 1,2 M → Gold 2,5%) — idempoten per receipt.
- **Distribusi jaringan downline 3 level** (`commission_structures`):
  - Semantik jelas: setiap baris struktur (downline, upline, level 1–3, bps)
    memberi share `bps × basis` ke upline dari setiap penjualan downline;
    share berlabel `Downline L1/L2/L3` di daftar komisi.
  - Pohon jaringan visual 3 level per agen + halaman struktur.
- **Approval 2 level untuk perubahan struktur komisi**
  (`commission_change_requests`):
  - Usulan bps/level dengan **alasan wajib** → status `menunggu_l1` →
    `menunggu_l2` → `disetujui` (diterapkan otomatis) atau `ditolak`;
    jejak nama & waktu per level (`approvedByL1/approvedAtL1`) + kolom L2.
  - Guard validasi: bps 0–2000, level 1–3, alasan minimal 8 karakter.
- **Portal agen: target vs realisasi tahunan** — KPI target/realisasi YTD/
  komisi terakrual/tier saat ini + progress bar di daftar agen & halaman
  downline (`agent_dashboard_data`).
- **Rekap SPT Masa PPh 23** — per agen: bruto, tarif (taxBps), potongan,
  netto + baris TOTAL; **ekspor CSV UTF-8 BOM + titik-koma** siap proses DJP.
- **Menu admin baru**: Komisi Tier, Permintaan Komisi, SPT PPh 23.
- **Migrasi formal `0005_batch4_agen`**: kolom approval L1 (ALTER dual-driver
  MySQL/SQLite) + struktur downline demo level 2.
- **8 aksi audit baru**: COMMISSION_ACCRUE, TIER_CREATE, TIER_UPDATE,
  STRUCTURE_PROPOSE, STRUCTURE_APPROVE_1, STRUCTURE_APPROVE_2,
  STRUCTURE_REJECT, SPT_EXPORT — rantai hash tetap utuh.

### Diubah
- **Panel admin kini 28 halaman** (3 modul Batch 4 + halaman downline) dan
  sidebar 23 menu.
- Pembayaran yang direkonsiliasi kini otomatis mengakrual komisi (audit
  RECEIPT_CREATE mencantumkan status "(komisi diakrual)" / "(tanpa komisi)").
- README: 28 modul fitur, roadmap Batch 4 DONE, tabel panel admin, ringkasan
  EN/AR diperbarui.
- Codename rilis: MUSAFIR TERATUR → **AMANAH EMAS**.

### Diperbaiki
- Kolom `tenantId` pada filter daftar permintaan perubahan kini selalu
  kualifikasi alias tabel (menghindari ambiguous column pada JOIN).
- Regresi: filter anomali terinjeksi alias `cr.` pada pembaruan sebelumnya —
  dikembalikan & dilindungi oleh uji B2 (50 asersi) yang kembali hijau.

### Catatan uji
- Uji end-to-end lokal (SQLite + PHP 8.2): **Batch 4: 47 PASS / 0 FAIL**
  (database baru); regresi satu sesi berurutan Batch 1 = 29 PASS, Batch 2 =
  50 PASS, Batch 3 = 38 PASS — total **164 asersi** lulus; asersi SPT dibuat
  tahan urutan antar-batch (rekap per agen mengikuti data nyata).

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
