# Uji End-to-End MHUTU

Skrip uji alur admin nyata (HTTP + SQLite) — tanpa framework testing, cukup
`curl` + PHP bawaan. Setiap rilis batch memperpanjang cakupan.

## Menjalankan

```bash
# 1. Siapkan demo database SQLite + seed + 2 akun uji (sekali; --force = ulang dari nol)
php tests/setup-demo.php --force          # admin@mhutu.test (DIREKTUR), staf@mhutu.test (FINANCE)
#    --theme=<id> menjadikan tema itu default panel (untuk menguji batch di tema tersebut)
#    Tanpa --force skrip MENOLAK bila config.php sudah ada (tidak menyentuh instalasi sungguhan)

# 2. Hidupkan server
php -S 127.0.0.1:8077 router.php

# 3. Jalankan uji (dari folder repo)
bash tests/test-batch1-e2e.sh   # Operasional Harian — 29 asersi
bash tests/test-batch2-e2e.sh   # Keuangan Menyeluruh — 50 asersi
bash tests/test-batch3-e2e.sh   # Rooming, Bus & Bagasi — 38 asersi
bash tests/test-batch4-e2e.sh   # Agen Power Up (komisi tiered, downline, SPT PPh 23) — 47 asersi
bash tests/test-batch5-e2e.sh   # Vault + 3-Way Match + Gudang — 67 asersi
bash tests/test-batch6-e2e.sh   # Portal Jamaah OTP (login OTP, status 7 seksi, QR boarding) — 71 asersi (server di port 8086)
bash tests/test-themes-e2e.sh    # SISTEM TEMA (v3.3.0): shell 3 tema, urutan CSS, izin, fallback, JSON island, keluar sesi POST+CSRF — 120 asersi (termasuk grafik dashboard: aset ECharts, markup, batas muatan; tabel & kotak pilih: aset, penanda, batas muatan per halaman)
bash tests/browser-charts-check.sh <dir> [base]  # GRAFIK DASHBOARD di browser (3 tema terang/gelap, ponsel, fallback; butuh agent-browser — TIDAK di CI)
bash tests/test-pdf-e2e.sh        # PDF (v3.6.0): unduhan faktur & kwitansi, tepi id/tenant/login, audit, lampiran email, tautan panel — 41 asersi (37 di CI tanpa qpdf/pdftotext)
bash tests/test-mail-e2e.sh       # EMAIL (v3.5.0): spool/off/SMTP ke tiruan lokal, kait kwitansi, peran, CSRF, pelindung berkas, env_file — 61 asersi (server 8077)
bash tests/browser-hijri-check.sh <dir> [base]  # TANGGAL HIJRIAH di browser sungguhan (3 tema terang/gelap + ponsel; butuh agent-browser/Chrome — TIDAK di CI)
bash tests/browser-ui-check.sh <dir> [base]    # TABEL & KOTAK PILIH (v3.6.0) di browser: urut, cari, pilih → <select> asli ikut, 3 tema terang/gelap (butuh agent-browser — TIDAK di CI)
node tests/js/tables-detectors.js assets/js/tables.js   # pendeteksi jenis data tabel (31 pemeriksaan; Node bawaan runner — ikut CI)
```

## Uji unit — PHPUnit 11 (tanpa Composer)

```bash
# PHAR resmi (PHPUnit 11 = versi terbaru untuk PHP 8.2); versi & hash sama dengan job CI "unit"
curl -fsSL -o /tmp/phpunit.phar https://phar.phpunit.de/phpunit-11.5.58.phar
php /tmp/phpunit.phar                                    # dari akar repo; memakai phpunit.xml.dist
```

Cakupan (tests/unit): QR (struktur ISO 18004, versi, PNG) · rantai audit tamper-evident (ubah,
hapus, baris legacy, mati-lewat-setting) · Theme Manager (registri, prioritas, menu, fallback) ·
penolong umum (escape, uang, tanggal, CSRF, ikon, cache) · cache settings · aset UI per halaman
(`admin_extra_assets`: penanda → aset, semua skrip tunda, berkas ada, penanda view hanya pada <table>/<select> yang tepat) ·
dokumen PDF (`pdf_text`/`pdf_filename`/`pdf_terbilang`/`pdf_label`, faktur & kwitansi sah + QR, lampiran email, butir lampiran cacat dilewati).

**Isolasi**: `tests/unit/bootstrap.php` menulis DB SQLite ke `sys_get_temp_dir()` dan
menunjuknya lewat variabel environment `MHUTU_CONFIG_FILE` — `config.php` instalasi dan database
sungguhan **tidak pernah disentuh**. Jangan jalankan dengan `MHUTU_CONFIG_FILE` yang menunjuk
instalasi nyata.

## Analisis statis — PHPStan (hanya alat CI/lokal)

```bash
# PHAR resmi, tanpa Composer; versi & hash sama dengan yang dipakai job CI "phpstan"
curl -fsSL -o /tmp/phpstan.phar https://github.com/phpstan/phpstan/releases/download/2.4.1/phpstan.phar
php -d memory_limit=1G /tmp/phpstan.phar analyse --no-progress          # level 5 + baseline
```

Kebijakan: temuan **warisan lama** dibekukan di `phpstan-baseline.neon` (lihat `phpstan.neon`);
**kode baru harus bersih** — temuan baru (termasuk pesan yang sama yang jumlahnya bertambah di
berkas yang sama) tetap dilaporkan. Memperbaiki temuan lama? Hapus entrinya dari baseline:
```bash
php -d memory_limit=1G /tmp/phpstan.phar analyse --generate-baseline=phpstan-baseline.neon
```
Jangan memakai `bootstrapFiles` (mengeksekusi bootstrap → menyentuh database saat analisis);
`tests/stubs/mhutu-constants.php` ada karena PHPStan membuang `define('MHUTU_ROOT', dirname(__DIR__))`.

## Catatan penting

- `test-batch5-e2e.sh` **mengubah data** (PO baru, GR, faktur, mutasi stok, opname). Untuk hasil konsisten,
  reset database demo sebelum menjalankan: hapus `data/mhutu.sqlite` lalu seed ulang + buat akun admin uji.
- `test-batch2-e2e.sh` **mengubah data** (revaluasi mengunci kurs PO, anomali
  menambah bendera, invoice #2 diubah). Untuk hasil konsisten, reset database
  demo sebelum menjalankan: hapus `data/mhutu.sqlite` lalu seed ulang.
- Kredensial admin uji di skrip: `admin@mhutu.test / SandiUji-2026!` —
  **hanya untuk lingkungan demo lokal**, jangan pernah di produksi.
- Keluaran akhir: `HASIL: N PASS, M FAIL` (exit code = jumlah FAIL).

## Sistem tema (v3.3.0)

`test-themes-e2e.sh` memeriksa tema bawaan, AdminLTE 4, dan Gentelella v4 lewat HTTP:
aset statis terlayani, skrip PHP tema ditolak bila diakses langsung, urutan CSS wajib,
menu bersumber tunggal (29 tautan), item aktif sesuai prefiks terpanjang, halaman login
mandiri, izin (FINANCE tidak boleh mengubah default, DIREKTUR boleh), tema asing ditolak,
dan audit. Uji ini tidak bergantung pada default awal.

Mengulangi keenam batch **dengan tema sebagai default** — DB demo dibuat ulang **sebelum setiap
batch** (beberapa batch mengubah data: rooming, invoice, PO — lihat catatan di atas):

```bash
for T in mhutu adminlte gentelella; do
  for B in 1 2 3 4 5 6; do php tests/setup-demo.php --force --theme=$T; bash tests/test-batch$B-e2e.sh; done
done
```

Yang **tidak** tercakup uji HTTP: interaksi JS (treeview, laci seluler, palet Ctrl+K, toggle
mode gelap) dan tampilan visual. Periksa manual setelah memutakhirkan tema — lihat daftar
cek di `docs/TEMA.md` §4. Pelacak jejak asal-usul aset: `themes/*/README.md`.
