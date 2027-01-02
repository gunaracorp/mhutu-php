# RADAR OPEN SOURCE — MHUTU

> **Pinjaman yang terpilih, bukan yang paling ramai.**
> 57 repositori GitHub ditilik satu per satu — bintang, lisensi, tanggal commit terakhir,
> versi terbit terbaru — pada 1 Januari 2027: mana yang sudah dipakai MHUTU, mana yang layak
> diambil berikutnya, dan mana yang **tidak boleh disentuh karena lisensinya**.

| Sudah selesai (ada di repo, teruji) | Baru direncanakan (belum dipasang) | Perlu diverifikasi |
|---|---|---|
| AdminLTE 4.10.6 dan Gentelella 4.2.2 (+ Bootstrap 5.3.9) terpasang sebagai **tema panel admin** v3.3.0: MIT, berkas dist di-vendor tanpa CDN, SHA-256 tercatat, diuji e2e pada 3 tema (lihat `docs/TEMA.md`) | **Selesai di 3.4.0:** langkah 1–2 (PHPStan & PHPUnit di CI) dan 8 (keluar sesi POST + CSRF). **3.5.0** (PR #2): langkah 6 (tanggal Hijriah), 3 (kirim email — PHPMailer di-vendor) dan 4 (grafik dashboard — ECharts di-vendor). **3.6.0** (PR #3): langkah 5 (tabel daftar & kotak pilih — DataTables + Tom Select di-vendor) dan 7 (PDF resmi — FPDF di-vendor). **Langkah 1–8 seluruhnya dikerjakan** (1, 2, 8 → 3.4.0; 3, 4, 6 → 3.5.0; 5, 7 → 3.6.0); langkah 9 opsional belum | Lisensi yang tak terdeteksi GitHub (§2), ekstensi PHP di hosting sungguhan (`php -m`), dan seluruh angka di dokumen ini — semuanya berubah seiring waktu |

Dokumen terkait: [`docs/TEMA.md`](TEMA.md) (sistem tema), `CHANGELOG.md` 3.3.0, `docs/ROADMAP-14-BATCH.md`.

## 1. Cara membaca

| Kolom | Arti |
|---|---|
| ★ | Bintang halaman repo. Ukuran popularitas — **bukan** mutu. |
| Lisensi | Yang terdeteksi GitHub pada halaman repo. Bila GitHub menampilkan "NOASSERTION" (tak dapat mengenali berkas lisensinya), lisensi dibaca langsung dari berkasnya — lihat catatan kaki. |
| Commit terakhir | Tanggal commit terbaru pada **cabang default** (feed Atom publik). Bukan `pushed_at`, yang ikut menghitung cabang lain. |
| Versi terbit terbaru | Tag `latest` di registri npm, atau versi stabil tertinggi di Packagist (pustaka PHP dan perkakas). |

| Simbol | Arti |
|---|---|
| ✅ Terpasang | Sudah ada di repo MHUTU dan diuji. |
| 🟢 Disarankan | Ada kebutuhan nyata di MHUTU, lisensinya longgar. |
| 🟡 Bila perlu | Berguna, tetapi belum mendesak — atau PHP/browser sudah punya jalan bawaan. |
| 🔴 Belajar saja | **Jangan salin kode**: lisensinya copyleft atau bersyarat. Boleh membaca konsepnya. |
| ⚪ Belum ditelaah | Baru metadata yang dikumpulkan; mutu dan keamanannya belum dinilai. |

## 2. Mitos yang terkoreksi saat menilik

Setiap baris di bawah adalah anggapan yang terbukti salah oleh berkas lisensi atau metadata paket —
bukan oleh ingatan. Inilah alasan radar ini memeriksa sumbernya satu per satu.

| Anggapan umum | Hasil verifikasi (1 Januari 2027) | Akibatnya |
|---|---|---|
| "ApexCharts itu MIT" | `LICENSE.md`: lisensi ganda. "Community" hanya untuk organisasi **di bawah USD 1 juta** (ambang per 1 Feb 2027) dan melarang penyertaan dalam produk yang didistribesikan ke pelanggan | Tidak di-vendor. Grafik: ECharts (Apache-2.0) atau Chart.js (MIT) |
| "Kimai, Snipe-IT, Firefly III itu MIT" | Ketiganya **AGPL-3.0** (Crater dan BigCapital juga) | Rujukan konsep saja |
| "Akaunting dan Invoice Ninja itu open source" | **Business Source License** dan **Elastic License 2.0** — source-available, bukan open source | Bukan sumber kode |
| "Day.js bisa untuk tanggal Hijriah" | Paket 1.11.23 tidak memuat plugin Hijriah (hanya `calendar` dan `timezone`) | Hijriah: `Intl` bawaan browser, tanpa pustaka (§9) |
| "Pakai saja PHPUnit/Pest versi terbaru" | PHPUnit 13.5.7 menuntut PHP ≥ 8.4.1 dan 12.5.52 ≥ 8.3; Pest 5.5.0 menuntut ^8.4 | PHP 8.2 → PHPUnit **11.5.58**, Pest **3.8.7** |
| "Intervention/image terbaru" | 4.4.4 menuntut ^8.3 | PHP 8.2 → **3.11.10** (^8.1) |
| "DataTables sudah mati" | Repo GitHub-nya "legacy repo" (2022), tetapi dist-nya terbit lewat npm: 3.1.8 (10 Des 2026) | Tetap layak |
| "grocy = PHP tanpa framework" | Kernelnya Slim + lessql + Blade, dan `composer.json` master kini menuntut PHP 8.5 | Hanya pelajaran kemasan rilis |
| "Ada sistem Haji/Umrah open source besar yang bisa dipinjam" | 12 hasil pencarian: 2–13 bintang, **semuanya tanpa lisensi** | Tidak ada; andalkan alat kelas dunia lintas domain |
| "QR butuh pustaka" | MHUTU sudah punya generator QR ISO/IEC 18004 murni-PHP di `app/qrcode.php` | Tidak perlu |
| "Ekstensi `intl` dan `sodium` pasti aktif di PHP" | Build PHP 8.2 yang dipakai untuk menulis dokumen ini **tidak memuat keduanya** | Cek `php -m` di hosting sebelum mengandalkan ekstensi apa pun |

## 3. Aturan lisensi sebelum meminjam kode

| Kelompok | Contoh di radar | Boleh | Catatan |
|---|---|---|---|
| MIT · BSD-3-Clause · Apache-2.0 | AdminLTE, Gentelella, Bootstrap, ECharts, Chart.js, DataTables, Tom Select, PHPStan, FPDF | Disalin, di-vendor, dimodifikasi | Sertakan pemberitahuan hak cipta dan lisensi (Apache: pertahankan NOTICE bila ada, tandai berkas yang diubah) |
| OFL-1.1 | fontsource (Inter) | Font self-host | Nama asli font tak boleh dipakai untuk font yang sudah diubah |
| LGPL-2.1 | PHPMailer | Dipakai dan didistribusikan sebagai pustaka | Modifikasi atas pustakanya sendiri wajib dibuka dengan LGPL → panggil dari luar, jangan ubah berkasnya |
| GPL-3.0 · AGPL-3.0 | openSID; Firefly III, Kimai, Snipe-IT, Crater, BigCapital | **Hanya belajar** | Menyalin kode berarti MHUTU ikut wajib dibuka (AGPL: termasuk bagi pengguna lewat jaringan) |
| Source-available (BSL, Elastic 2.0) | Akaunting, Invoice Ninja | **Hanya belajar** | Bukan open source; ada batas pakai |
| Lisensi bersyarat | ApexCharts ("Community") | Hanya bila memenuhi syaratnya | MHUTU didistribesikan publik → tidak memenuhi |
| Tanpa lisensi | 12 repositori domain (§8b) | **Tidak boleh** | Hak cipta penuh; perlu izin tertulis dari penulis |

> Ringkasan praktis, **bukan nasihat hukum**. Untuk keputusan yang berisiko, konfirmasikan ke penasihat hukum.

## 4. Tier A — Shell / template admin (dist siap pakai)

Yang menentukan tampilan panel admin. Dua tema wajib — **AdminLTE** dan **Gentelella** — sudah terpasang
sebagai pilihan di v3.3.0; default sistem tetap MHUTU Klasik sampai DIREKTUR mengubahnya.

| Repositori | ★ | Lisensi | Commit terakhir | Versi terbit terbaru | Status & pemanfaatan di MHUTU |
|---|---:|---|---|---|---|
| [twbs/bootstrap](https://github.com/twbs/bootstrap) | 175.702 | MIT | 2026-12-24 | 5.3.9 (2026-11-11) | ✅ Terpasang — Dependensi AdminLTE. 5.3.9 sudah di-vendor; hanya dimuat saat tema AdminLTE aktif. |
| [ColorlibHQ/AdminLTE](https://github.com/ColorlibHQ/AdminLTE) | 45.723 | MIT | 2026-12-29 | 4.10.6 (2026-12-29) | ✅ Terpasang — Tema `adminlte` — terpasang di `themes/adminlte/` (lihat `docs/TEMA.md`). |
| [tabler/tabler](https://github.com/tabler/tabler) | 42.354 | MIT | 2026-12-31 | 1.8.8 (2026-12-30) | 🟡 Bila perlu — Kandidat tema ke-4 (MIT, di atas Bootstrap 5). Belum dipasang; cara pasang sama dengan AdminLTE + `bridge.css`. |
| [tabler/tabler-icons](https://github.com/tabler/tabler-icons) | 23.186 | MIT | 2026-12-30 | 3.65.0 (2026-12-30) | 🟡 Bila perlu — Ikon SVG MIT. MHUTU memakai SVG inline sendiri lewat `icon_svg()` — perlukan bila ikon bawaan kurang. |
| [ColorlibHQ/gentelella](https://github.com/ColorlibHQ/gentelella) | 21.613 | MIT | 2026-11-16 | 4.2.2 (2026-11-17) | ✅ Terpasang — Tema `gentelella` — terpasang di `themes/gentelella/` (lihat `docs/TEMA.md`). |
| [twbs/icons](https://github.com/twbs/icons) | 8.209 | MIT | 2026-12-07 | 1.13.2 (2026-10-08) | 🟡 Bila perlu — Ikon resmi Bootstrap. Shell AdminLTE memakai kelas `bi`; MHUTU menggantinya dengan SVG sendiri. |

Tabler realistis menjadi tema ke-4 bila staf memintanya. Beban terbesarnya di `bridge.css`
(netralisasi tabrakan kelas) — cara yang sama dengan yang dipakai dua tema yang sudah ada (`docs/TEMA.md`).

## 5. Tier B — Komponen front-end mandiri (tanpa build)

Satu berkas dist, dimuat hanya di halaman yang memerlukannya.

| Repositori | ★ | Lisensi | Commit terakhir | Versi terbit terbaru | Status & pemanfaatan di MHUTU |
|---|---:|---|---|---|---|
| [apache/echarts](https://github.com/apache/echarts) | 68.183 | Apache-2.0 | 2026-12-31 | 6.1.0 (2026-05-19) | ✅ Terpasang (3.5.0) — dist resmi 6.1.0 di `assets/vendor/echarts` (hash tercatat, LICENSE + NOTICE disertakan); `assets/js/charts.js`; hanya dimuat di dashboard; warna ikut variabel CSS tema; SVG lama tetap sebagai fallback tanpa JS. |
| [chartjs/Chart.js](https://github.com/chartjs/Chart.js) | 67.934 | MIT | 2026-12-31 | 4.6.4 (2026-12-24) | 🟡 Bila perlu — Alternatif grafik ringan (`<canvas>`, ±200 KB). MHUTU memilih ECharts (3.5.0); Chart.js dicadangkan bila ukuran bundle ECharts jadi masalah. |
| [iamkun/dayjs](https://github.com/iamkun/dayjs) | 48.609 | MIT | 2026-12-30 | 1.11.23 (2026-08-17) | 🟡 Bila perlu — Util tanggal JS 2 kB. MHUTU memformat tanggal di server (`tanggal_id()`). **Bukan** untuk Hijriah — paketnya tidak punya plugin Hijriah (§2, §9). |
| [nolimits4web/swiper](https://github.com/nolimits4web/swiper) | 41.955 | MIT | 2026-12-30 | 14.6.0 (2026-12-30) | 🟡 Bila perlu — Karusel untuk storefront publik (paket unggulan). Tema storefront belum ada — simpan untuk nanti. |
| [floating-ui/floating-ui](https://github.com/floating-ui/floating-ui) | 33.187 | MIT | 2026-12-31 | 1.8.1 (2026-12-18) | 🟡 Bila perlu — Posisi tooltip/popover. MHUTU memakai `title` bawaan browser — sudah cukup. |
| [SortableJS/Sortable](https://github.com/SortableJS/Sortable) | 31.206 | MIT | 2026-03-24 | 1.15.7 (2026-02-11) | 🟡 Bila perlu — Urutan seret-jatuh (itinerary hari, urutan item) — tanpa jQuery. |
| [highlightjs/highlight.js](https://github.com/highlightjs/highlight.js) | 25.042 | BSD-3-Clause | 2026-12-31 | 11.13.0 (2026-12-15) | 🟡 Bila perlu — Pewarna sintaks untuk viewer log (`/admin/logs`) dan respons JSON API. |
| [sweetalert2/sweetalert2](https://github.com/sweetalert2/sweetalert2) | 18.107 | MIT | 2026-12-31 | 11.27.2 (2026-12-31) | 🟡 Bila perlu — Pengganti 4 pemakaian `confirm()` bawaan browser (konfirmasi hapus/batal); aksesibel (WAI-ARIA). |
| [flatpickr/flatpickr](https://github.com/flatpickr/flatpickr) | 16.429 | MIT | 2022-09-27 | 4.6.13 (2022-04-14) | 🟡 Bila perlu — Pemilih tanggal (rentang laporan, batas tanggal). ⚠ Stabil tetapi **nonaktif** — rilis npm terakhir 2022. Pertimbangkan `<input type="date">` bawaan lebih dulu. |
| [apexcharts/apexcharts.js](https://github.com/apexcharts/apexcharts.js) | 15.216 | Community / Komersial³ | 2026-12-31 | 8.11.0 (2026-12-31) | 🔴 Belajar saja — Bukan MIT. Lisensi "Community" hanya untuk organisasi di bawah USD 1 juta (ambang 1 Feb 2027) dan melarang penyertaan dalam produk yang didistribesikan → tidak untuk di-vendor ke repo MIT publik. |
| [DataTables/DataTables](https://github.com/DataTables/DataTables) | 7.382 | MIT | 2022-01-25 | 3.1.8 (2026-12-10) | ✅ Terpasang di `assets/vendor/datatables` (3.1.8, MIT): 26 tabel daftar bisa diurutkan/dicari; tanpa JS tetap HTML. ⚠ Repo GitHub = "legacy repo" (2022); dist resmi diambil dari npm `datatables.net` + `datatables.net-dt`. |
| [fontsource/fontsource](https://github.com/fontsource/fontsource) | 6.390 | MIT | 2026-12-31 | 6.0.2 (2026-12-30) | 🟡 Bila perlu — Font self-host — `@fontsource-variable/inter` (OFL-1.1) bila tak ingin font sistem (lihat TEMA.md). |
| [apvarun/toastify-js](https://github.com/apvarun/toastify-js) | 2.543 | MIT | 2024-08-19 | 1.12.0 (2022-07-21) | 🟡 Bila perlu — Notifikasi kecil. MHUTU sudah memakai pesan flash inline → tidak perlu. Nonaktif sejak 2022. |
| [orchidjs/tom-select](https://github.com/orchidjs/tom-select) | 2.251 | Apache-2.0 | 2026-12-25 | 2.7.0 (2026-11-07) | ✅ Terpasang di `assets/vendor/tom-select` (2.7.0): kotak pilih dapat dicari untuk daftar panjang; select asli tetap ada. Pilihan 3–5 opsi tetap `<select>` asli. |

Prinsipnya *progressive enhancement*: tabel dan formulir harus tetap berfungsi tanpa JS, dan CSS tema
eksternal wajib diuji tabrakan kelas sebelum masuk (metode dan daftar tabrakannya di `docs/TEMA.md`).

## 6. Tier C — Pustaka PHP (di-vendor tanpa Composer)

Prinsip MHUTU: tanpa Composer; pustaka runtime hanya lewat proses vendor (rilis resmi + hash tercatat + lisensi dibaca ulang). Ada **lima** pustaka/aset di-vendor: PHPMailer 7.5.3 (LGPL-2.1) dan FPDF 1.9.0 (izin bebas ala MIT) di `app/lib/`, lalu di `assets/vendor/`: Apache ECharts 6.1.0 (Apache-2.0), DataTables 3.1.8 (MIT), Tom Select 2.7.0 (Apache-2.0) — setiap aset hanya dimuat di halaman yang memakainya. Kolom versi menampilkan batasan "utk PHP 8.2"
bila versi terbaru menolak PHP 8.2.

| Repositori | ★ | Lisensi | Commit terakhir | Versi terbit terbaru | Status & pemanfaatan di MHUTU |
|---|---:|---|---|---|---|
| [PHPMailer/PHPMailer](https://github.com/PHPMailer/PHPMailer) | 22.360 | LGPL-2.1-only | 2026-12-31 | v7.5.3 (2026-12-29) | ✅ Terpasang (3.5.0) — di-vendor di `app/lib/PHPMailer/` (berkas tak diubah, hash blob Git + SHA-256 tercatat, diperiksa CI); `app/mail.php`, mode SPOOL bawaan. Lampiran: PDF kwitansi dilampirkan otomatis sejak 3.6.0 (`app/pdf.php`); lampiran lain dan email OTP belum. LGPL-2.1: dipakai sebagai pustaka terpisah tanpa mengubah berkasnya. |
| [erusev/parsedown](https://github.com/erusev/parsedown) | 15.047 | MIT | 2026-02-18 | 1.8.0 (2026-02-16) | 🟡 Bila perlu — Markdown → HTML. Belum ada konten Markdown di MHUTU; bila dipakai, keluaran wajib disanitasi. |
| [intervention/image](https://github.com/intervention/image) | 14.389 | MIT | 2026-12-29 | 4.4.4 (2026-12-19) · utk PHP 8.2: 3.11.10 | 🟡 Bila perlu — Resize/foto jamaah & paspor. MHUTU kini hanya memindahkan berkas unggahan. ⚠ Versi terbaru butuh PHP 8.3 → untuk PHP 8.2 pakai 3.11.10; butuh GD atau Imagick. |
| [defuse/php-encryption](https://github.com/defuse/php-encryption) | 3.874 | MIT | 2023-06-19 | v2.4.0 (2023-06-19) | 🟡 Bila perlu — Enkripsi kolom sensitif (mis. paspor; kini hanya disimpan `passportMasked`). Stabil, commit terakhir Jun 2023. Alternatif tanpa pustaka: ekstensi Sodium bawaan PHP (cek `php -m`). |
| [chillerlan/php-qrcode](https://github.com/chillerlan/php-qrcode) | 2.397 | MIT / Apache-2.0 | 2026-11-23 | 6.0.1 (2026-03-18) | 🟡 Bila perlu — Tidak perlu untuk **membuat** QR — MHUTU sudah punya generator murni-PHP (`app/qrcode.php`). Hanya bila perlu **membaca** QR. |
| [brick/money](https://github.com/brick/money) | 1.947 | MIT | 2026-10-06 | 0.15.2 (2026-09-29) | 🟡 Bila perlu — Aritmetika uang multi-mata-uang (pesanan pemasok memakai `currency` + `rateToIdr`). MHUTU menyimpan uang sebagai bilangan bulat → opsional. |
| [maennchen/ZipStream-PHP](https://github.com/maennchen/ZipStream-PHP) | 1.914 | MIT | 2026-12-30 | 3.2.2 (2026-04-11) | 🟡 Bila perlu — Streaming ZIP: unduh banyak dokumen jamaah sekaligus tanpa memboroskan memori. Butuh ekstensi `zlib` + `mbstring`. |
| [commerceguys/addressing](https://github.com/commerceguys/addressing) | 973 | MIT | 2026-12-28 | v2.4.0 (2026-12-13) | 🟡 Bila perlu — Validasi & format alamat internasional (data CLDR). Skema MHUTU belum punya data wilayah. |
| [setasign/FPDF](https://github.com/setasign/FPDF) | 786 | MIT¹ | 2026-05-31 | 1.9.0 (2026-05-31) | ✅ Terpasang (3.6.0) — di `app/lib/fpdf` (1.9.0, 18 berkas, hash blob Git tag 1.9.0); `app/pdf.php`: faktur & kwitansi PDF ber-QR + lampiran email. GD dipakai (PNG QR); zlib tidak — kompresi aliran dimatikan. MIT menurut `composer.json`¹. |

Ekstensi yang disyaratkan (`ctype`, `filter`, `hash`, `mbstring`, `zlib`, `openssl`, `gd`) lazim tersedia
di hosting, tetapi **tidak dijamin** — periksa dengan `php -m` di hosting sungguhan, jangan berasumsi.

## 7. Tier D — Perkakas kualitas (hanya di CI, tidak pernah di runtime)

Alat berformat PHAR resmi bisa diunduh langsung tanpa Composer, sehingga prinsip nol dependensi
runtime tetap utuh. Gunanya murni di CI.

| Repositori | ★ | Lisensi | Commit terakhir | Versi terbit terbaru | Status & pemanfaatan di MHUTU |
|---|---:|---|---|---|---|
| [sebastianbergmann/phpunit](https://github.com/sebastianbergmann/phpunit) | 20.075 | BSD-3-Clause | 2026-12-31 | 13.5.7 (2026-12-29) · utk PHP 8.2: 11.5.58 | 🟢 Disarankan — Unit test fungsi murni `app/*.php` (rantai audit, QR, registri tema). ⚠ PHPUnit 13 & 12 menuntut PHP ≥ 8.4.1 / ≥ 8.3 → untuk PHP 8.2 pakai 11.5.58. |
| [phpstan/phpstan](https://github.com/phpstan/phpstan) | 14.189 | MIT | 2026-12-30 | 2.4.1 (2026-12-21) | 🟢 Disarankan — Analisis statis — menemukan bug tanpa menjalankan kode. Jalankan sebagai `.phar` (tanpa Composer), mulai dari level rendah + baseline. |
| [PHP-CS-Fixer/PHP-CS-Fixer](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer) | 13.587 | MIT | 2026-12-31 | v3.95.33 (2026-12-03) | 🟡 Bila perlu — Perapian gaya kode otomatis (strict_types, dsb.). |
| [pestphp/pest](https://github.com/pestphp/pest) | 11.820 | MIT | 2026-12-30 | v5.5.0 (2026-12-21) · utk PHP 8.2: v3.8.7 | 🟡 Bila perlu — Alternatif PHPUnit yang lebih ringkas. ⚠ v5 menuntut PHP 8.4 → untuk PHP 8.2 pakai 3.8.7. |
| [rectorphp/rector](https://github.com/rectorphp/rector) | 10.537 | MIT | 2026-12-31 | 2.9.8 (2026-12-28) | 🟡 Bila perlu — Refactoring otomatis & aturan upgrade (berguna saat naik ke PHP 8.3+). |
| [vimeo/psalm](https://github.com/vimeo/psalm) | 5.959 | MIT | 2026-12-31 | 7.61.0 (2026-12-31) | 🟡 Bila perlu — Analisis statis + deteksi taint keamanan. Pilih **satu** analisis statis agar CI sederhana; periksa syarat PHP tiap versi (6.24.0 menuntut ~8.2.27). |

Saran urutannya: mulai dari **PHPStan** (satu alat analisis statis) dan **PHPUnit 11**; tambah alat
lain hanya bila ada alasan yang jelas.

## 8. Tier E — Aplikasi rujukan (belajar arsitektur, bukan sumber kode)

Aplikasi utuh untuk dipelajari alur dan rancangan datanya. Kolom lisensi sangat menentukan apa
yang boleh dilakukan dengan kodenya.

| Repositori | ★ | Lisensi | Commit terakhir | Versi terbit terbaru | Status & pemanfaatan di MHUTU |
|---|---:|---|---|---|---|
| [firefly-iii/firefly-iii](https://github.com/firefly-iii/firefly-iii) | 25.627 | AGPL-3.0 | 2026-12-29 | — | 🔴 Belajar saja — Buku besar double-entry, mesin aturan, impor — rancangan paling relevan dengan keuangan MHUTU. AGPL: baca, jangan salin. |
| [grokability/snipe-it](https://github.com/grokability/snipe-it) | 15.444 | AGPL-3.0 | 2026-12-31 | — | 🔴 Belajar saja — Pola check-in/check-out aset + riwayat lengkap per barang — konsep yang cocok untuk penitipan paspor/dokumen jamaah. |
| [invoiceninja/invoiceninja](https://github.com/invoiceninja/invoiceninja) | 10.837 | Elastic License 2.0 (source-available) | 2026-12-29 | — | 🔴 Belajar saja — Alur penawaran → invoice → pembayaran, portal klien, invoice berulang. **Bukan open source** (Elastic License 2.0). |
| [akaunting/akaunting](https://github.com/akaunting/akaunting) | 10.421 | Business Source License (source-available) | 2026-12-31 | — | 🔴 Belajar saja — UX jurnal akuntansi double-entry. **Bukan open source** (Business Source License). |
| [grocy/grocy](https://github.com/grocy/grocy) | 9.840 | MIT | 2026-12-27 | — | 🟡 Bila perlu — Berlisensi MIT, boleh dipinjam dengan pemberitahuan. Pelajaran: rilis self-host yang siap pakai (vendor + SQLite bawaan, mode data demo). ⚠ Kernelnya Slim/lessql/Blade dan kini menuntut PHP 8.5. |
| [crater-invoice-inc/crater](https://github.com/crater-invoice-inc/crater) | 8.366 | AGPL-3.0 | 2023-02-19 | — | 🔴 Belajar saja — Penomoran invoice, credit note, rekening koran pelanggan. ⚠ Nonaktif (commit terakhir Feb 2023). |
| [kimai/kimai](https://github.com/kimai/kimai) | 5.242 | AGPL-3.0 | 2026-12-31 | — | 🔴 Belajar saja — Pencatatan waktu & tarif, ekspor PDF/CSV — konsep untuk pembiayaan per jamaah/kloter. |
| [opensourcepos/opensourcepos](https://github.com/opensourcepos/opensourcepos) | 4.581 | MIT² | 2026-12-31 | — | 🟡 Bila perlu — POS (CodeIgniter): buka/tutup shift kasir, struk. Rujukan untuk kas kecil & setoran. MIT menurut `LICENSE.txt`² — praktisnya hanya rujukan (stack berbeda). |
| [bigcapitalhq/bigcapital](https://github.com/bigcapitalhq/bigcapital) | 4.362 | AGPL-3.0 | 2026-12-31 | — | 🔴 Belajar saja — Akuntansi + pelaporan berdimensi banyak. |
| [openSID/openSID](https://github.com/openSID/openSID) | 1.243 | GPL-3.0 | 2026-11-18 | — | 🔴 Belajar saja — Aplikasi Indonesia (Sistem Informasi Desa): data penduduk & pelayanan, pola i18n Indonesia. **GPL-3.0 — jangan salin kode.** |

## 8b. Tier F — Repositori domain Haji/Umrah

Hasil pencarian GitHub `umrah` dan `hajj management` (halaman pertama, urut bintang): 12
repositori. Hanya metadata yang dikumpulkan — **satu pun belum dibaca kodenya**.

| Repositori | ★ | Lisensi | Commit terakhir | Catatan |
|---|---:|---|---|---|
| [rafiudd/hajiku-api](https://github.com/rafiudd/hajiku-api) | 13 | Tidak ada | 2020-03-07 | ⚪ Belum ditelaah — Hajiku is e-book apps and quiz about haji and umrah |
| [achraf-mehloul/el-riyad-travel](https://github.com/achraf-mehloul/el-riyad-travel) | 9 | Tidak ada | 2026-03-16 | ⚪ Belum ditelaah — It is a special website for Hajj and Umrah agencies, which is dedicated to displaying all their trips and all… |
| [achraf-mehloul/UmrahAgency](https://github.com/achraf-mehloul/UmrahAgency) | 8 | Tidak ada | 2025-08-18 | ⚪ Belum ditelaah |
| [RaselEmran/Hajj-Travel-Management-laravel](https://github.com/RaselEmran/Hajj-Travel-Management-laravel) | 6 | Tidak ada | 2019-10-12 | ⚪ Belum ditelaah — Complete Hajj Travel System |
| [arifai27/sahaba](https://github.com/arifai27/sahaba) | 5 | Tidak ada | 2026-01-11 | ⚪ Belum ditelaah — Hajj and Umrah services web app with transport, food, guidance, prayer, and laundry features. |
| [JSOS-SA/jedco-smart-ops](https://github.com/JSOS-SA/jedco-smart-ops) | 5 | Tidak ada | 2026-08-22 | ⚪ Belum ditelaah — نظام JEDCO الذكي لإدارة عمليات الساحات الخارجية والمواصلات - Smart Operations System for Hajj & Umrah… |
| [Nabil-Aditya/KBIHU-AL-ANSHOR](https://github.com/Nabil-Aditya/KBIHU-AL-ANSHOR) | 5 | Tidak ada | 2026-02-03 | ⚪ Belum ditelaah — Website Portofolio Kelompok Bimbingan Ibadah Haji & Umrah (KBIHU) Al Anshor Batam |
| [walidsa3d/hajj-travel-agency](https://github.com/walidsa3d/hajj-travel-agency) | 4 | Tidak ada | 2014-12-28 | ⚪ Belum ditelaah — Travel Agency Management Software |
| [Zimquadery/Hajji-Helper](https://github.com/Zimquadery/Hajji-Helper) | 4 | Tidak ada | 2026-05-18 | ⚪ Belum ditelaah — Communication helper app for hajj-umrah pilgrims. |
| [jivimuz/Haji-Umrah-Management-System](https://github.com/jivimuz/Haji-Umrah-Management-System) | 3 | Tidak ada | 2024-12-22 | ⚪ Belum ditelaah — Umrah And Hajj Management system using laravel |
| [khiati-walid/hajj-application](https://github.com/khiati-walid/hajj-application) | 3 | Tidak ada | 2020-11-12 | ⚪ Belum ditelaah — Management of Hajj application by micro-services architecture using Spring-bot in server side and… |
| [progHYA/Rasad](https://github.com/progHYA/Rasad) | 2 | Tidak ada | 2024-02-16 | ⚪ Belum ditelaah — . This project aims a groundbreaking crowd management solution specifically designed for the Hajj and Umrah… |

Kesimpulan yang jujur: tidak ada proyek domain yang cukup besar dan berlisensi layak untuk "mempercepat"
MHUTU. Daya ungkit nyata ada pada alat kelas dunia lintas domain (tier A–D). Bila tampilan atau alur
salah satunya menarik, mintalah izin penulis lebih dulu.

## 9. Celah nyata di MHUTU dan rencana adopsi

**Fakta dari repo, ditilik 1 Januari 2027** — dasar dari setiap prioritas di bawah:

| Temuan | Bukti |
|---|---|
| Pengiriman email — sebelumnya tak ada | Sebelum 3.5.0: tidak ada `mail()`, SMTP, atau pustaka email di `app/` dan `admin/`. Kini: `app/mail.php` + PHPMailer 7.5.3 di `app/lib/` (mode SPOOL bawaan — tanpa pengiriman nyata; 3.5.0) |
| Pembuat PDF — sebelumnya tak ada | Sebelum 3.6.0: belum ada pustaka PDF — invoice dicetak lewat `admin/views/invoice-print.php` + CSS. Kini (3.6.0): FPDF 1.9.0 di `app/lib/fpdf` + `app/pdf.php` (faktur & kwitansi ber-QR, dilampirkan ke email kwitansi); cetak CSS tetap ada |
| Grafik — dulu digambar manual | Sebelum 3.5.0: satu grafik batang SVG di `admin/views/dashboard.php` (14 hari, warna tetap, tanpa sumbu/legenda). Kini (3.5.0): ECharts untuk tren + donat status, SVG tetap sebagai fallback tanpa JS |
| Tanggal Hijriah — sebelumnya tak ada | Sebelum 3.5.0: `tanggal_id()` hanya Masehi; "hijri"/"islamic" tidak muncul di repo. Kini: `hijri_hint()` + `assets/js/hijri.js` (3.5.0) |
| Banyak tabel & pilihan | 63 `<table class="tbl…">`, 53 `<select>`, 13 input `type="date"`, 4 `confirm()` di `admin/views` |
| Uang disimpan sebagai bilangan bulat | skema: kolom `amount` bertipe `I` |
| QR, rantai audit, sistem tema sudah ada sendiri | `app/qrcode.php`, `audit()`, `app/theme.php` |
| Tanpa Composer, PHPUnit, analisis statis | CI punya 3 job: lint PHP 8.2, e2e tema & 6 batch, validitas dokumen |
| Keluar sesi: dulu lewat GET | Sebelum 3.4.0 `/admin/logout` menerima GET tanpa CSRF — kini hanya POST + token; GET menampilkan konfirmasi |

**Rencana adopsi** — langkah 1, 2, dan 8 **selesai di 3.4.0**; langkah 3, 4, dan 6 **dikerjakan di 3.5.0** (PR #2), langkah 5 dan 7 **dikerjakan di 3.6.0** (PR #3) — langkah 1–8 seluruhnya dikerjakan; langkah 9 opsional belum; urutan = nilai tertinggi dulu:

| # | Langkah | Sumber | Mengapa | Beban* | Dinyatakan selesai bila |
|---|---|---|---|---|---|
| 1 ✅ 3.4.0 | Analisis statis di CI | PHPStan 2.4.1 | ±7.800 baris inti (`app/*.php` + `admin/index.php`) kini hanya diuji sintaks dan e2e | S | job CI hijau; kode baru bersih, warisan lama di-baseline |
| 2 ✅ 3.4.0 | Unit test fungsi murni | PHPUnit 11.5.58 | rantai audit, `qr_matrix()`, registri tema layak diuji cepat tanpa server | S | uji unit ikut berjalan di CI |
| 3 🔧 3.5.0 | Kirim email | PHPMailer 7.5.3 | kwitansi via email ke jamaah (email OTP belum — alur OTP mengenali jamaah lewat telepon) | M | ✓ e2e memakai SMTP tiruan (61 asersi), tak ada pengiriman nyata di uji; SMTP penyedia sungguhan & cPanel belum diuji |
| 4 🔧 3.5.0 | Grafik dashboard | ECharts 6.1.0 (dipilih; Chart.js dicadangkan bila ukuran jadi masalah) | grafik manual terbatas dan warnanya tak mengikuti mode gelap | M | ✓ 2/2 kanvas tergambar di 3 tema × terang/gelap + ponsel, konsol bersih (`tests/browser-charts-check.sh`); e2e tema 102 asersi hijau |
| 5 🔧 3.6.0 | Tabel daftar & kotak pilih | DataTables 3.1.8 + Tom Select 2.7.0 (di-vendor; hanya dimuat di halaman yang memakainya) | 26 tabel daftar dan 13 select daftar panjang kini bisa diurutkan/dicari; paginasi tetap milik server | M | ✓ tabel tetap HTML biasa tanpa JS (18 asersi e2e; tema 120 hijau), tanpa tabrakan CSS di 3 tema terang/gelap (`tests/browser-ui-check.sh`) |
| 6 🔧 3.5.0 | Tanggal Hijriah | `Intl` bawaan — tanpa pustaka | sistem Haji/Umrah tanpa satu pun tanggal Hijriah | S | penanda terisi di Chrome pada 3 tema terang/gelap + ponsel (`tests/browser-hijri-check.sh` ✓); **masih perlu** diperiksa di browser yang dipakai staf |
| 7 🔧 3.6.0 | PDF resmi | FPDF 1.9.0 (di-vendor, hash blob Git tag) | unduhan PDF untuk arsip dan lampiran email (langkah 3) | M | ✓ `qpdf --check` bersih & teks Indonesia tampil benar di `pdftotext` (e2e PDF 41 asersi, 37 di CI); faktur + kwitansi ber-QR, lampiran email kwitansi |
| 8 ✅ 3.4.0 | Perbaiki keluar sesi | tanpa pustaka | GET tanpa CSRF → staf bisa dipaksa keluar lewat tautan | S | hanya POST + token CSRF; uji e2e diperbarui |
| 9 | Opsional, bila kebutuhan muncul | SweetAlert2, flatpickr, SortableJS, ZipStream, Intervention/image 3.11.10, commerceguys/addressing, Tabler | lihat status 🟡 pada tabel | — | — |

\* Beban S/M/L = perkiraan kasar (S: ±1 hari, M: beberapa hari, L: berminggu-minggu). Perkiraan, bukan janji.

### Tanggal Hijriah tanpa pustaka (teruji → diterapkan di 3.5.0)

Hasil identik di Node 24 dan HeadlessChrome 159 (ICU penuh): `2026-05-27` → **"10 Zulhijah 1447 H"**.

Penerapannya: server menaruh penanda kosong `<small data-hijri="YYYY-MM-DD">` (`hijri_hint()`),
`assets/js/hijri.js` mengisinya di browser (cuplikan di bawah = intinya). Bukti: 8/8 penanda terisi di
daftar keberangkatan pada 3 tema × terang/gelap + ponsel; **silang-cek** 13 tanggal terhadap
perhitungan kalender Islam tabel independen (algoritma Kuwaiti yang ditulis ulang untuk uji ini)
→ 9 identik, 4 beda +1 hari, tidak ada yang beda bulan/tahun. Contoh: `2027-02-01` → 24 Syakban 1448 H
(tabel: 23 Syakban). ICU mengeja bulan "Syakban" (tanpa tanda), tabel "Sya'ban".

```js
/** Tanggal Hijriah (Umm al-Qura, hitungan tabel) — null bila ICU browser tak mendukung. */
function hijriId(isoDate) {
    const d = new Date(isoDate + 'T00:00:00Z');
    try {
        const f = new Intl.DateTimeFormat('id-u-ca-islamic-umalqura-nu-latn', {
            day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC',
        });
        if (f.resolvedOptions().calendar !== 'islamic-umalqura') { return null; }
        return f.format(d);
    } catch (e) { return null; }
}
```

Simpan tanggal Masehi (ISO) sebagai satu-satunya sumber kebenaran; Hijriah dihitung saat ditampilkan.
**Catatan domain**: Umm al-Qura adalah kalender hitungan — tanggal resmi Kemenag (rukyat) dapat
berbeda sehari. Beri label "perkiraan" untuk tanggal yang bersifat resmi.

## 10. Keamanan dan pemeliharaan pihak ketiga

1. **Vendor, bukan CDN.** Tidak ada permintaan ke pihak ketiga saat halaman dimuat, tetap jalan
   saat offline, dan yang dimuat persis yang diaudit.
2. **Catat asal setiap berkas**: versi upstream, lisensi, SHA-256 — pola `themes/*/README.md`.
3. **Prosedur naik versi**: `npm pack <paket>@<versi>` → ganti berkas dist → hitung ulang SHA-256 →
   jalankan `tests/test-themes-e2e.sh` dan 6 batch → **baca ulang LICENSE** (lisensi bisa berubah,
   ApexCharts adalah contohnya).
4. **Jangan ubah berkas vendor** — supaya mudah ditelusuri dan lisensi LGPL terjaga.
5. **Jangan jalankan apa pun dari dalam direktori paket pihak ketiga.**
6. PHP di `themes/` dilindungi (guard `function_exists` + `themes/.htaccess`) — uji ulang `.htaccess`
   di Apache sungguhan (cPanel), bukan hanya di server bawaan PHP.

## 11. Metode dan keterbatasan

- **Sumber angka**: halaman publik GitHub (bintang, lisensi terdeteksi), feed
  `commits/<cabang-default>.atom` (tanggal), registri npm dan Packagist (versi), berkas LICENSE mentah
  untuk "NOASSERTION". Kuota API GitHub tidak dipakai. Repo yang berpindah nama/organisasi diikuti
  redirect-nya; yang ditampilkan adalah nama final.
- **Yang tidak dilakukan**: membaca atau menilai mutu kode kandidat (kecuali dua tema yang terpasang),
  audit keamanan kandidat, uji kecocokan nyata, dan penilaian hukum.
- **Pencarian domain** baru dua kueri, halaman pertama — bukan survei lengkap.
- Semua angka adalah potongan tanggal 1 Januari 2027. Bintang bukan mutu; "commit terakhir" hanya
  cabang default (paket `datatables.net` dan flatpickr menunjukkan bedanya dengan npm-nya).
- Tidak ada afiliasi dengan proyek mana pun. Repo publik — tidak ada token GitHub yang dipakai.

---

¹ MIT menurut `composer.json` paket (Packagist). Repo tidak berisi berkas LICENSE standar, sehingga
GitHub menampilkan "NOASSERTION".
² MIT menurut `LICENSE.txt` di repo; GitHub gagal mengenali karena beberapa baris hak cipta.
³ `LICENSE.md` di cabang utama ApexCharts: "Community License" (gratis, bersyarat) dan lisensi
komersial berbayar.
