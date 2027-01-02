# MHUTU — Kirim Email (v3.5.0)

> Ringkasan: email dikirim lewat **PHPMailer 7.5.3 di-vendor** (`app/lib/PHPMailer/`, LGPL-2.1, tanpa
> Composer, berkasnya tidak diubah). Fungsi bawaan PHP `mail()` **tidak dipakai**. Bawaan sistem
> adalah mode **SPOOL**: pesan hanya ditulis ke berkas — **tidak ada email nyata yang terkirim**
> sampai DIREKTUR menyetel SMTP.

## 1. Tiga mode (`Admin → Pengaturan → Email & SMTP`, hanya DIREKTUR)

| Mode | Yang terjadi | Kapan dipakai |
|---|---|---|
| **SPOOL** (bawaan) | Pesan MIME utuh ditulis ke `data/mail-spool/YYYY-MM-DD/<id>.eml`. Tanpa jaringan. | Demo, staging, lokal; bukti bahwa pesan tersusun benar |
| **SMTP** | Dikirim lewat server SMTP (STARTTLS 587 / SMTPS 465 / tanpa enkripsi). Bila host kosong → otomatis jatuh ke SPOOL — tidak pernah kirim ke "tujuan mana pun" secara diam-diam | Produksi |
| **MATI (off)** | Permintaan kirim hanya tercatat (status `off`) | Saat migrasi/pemeliharaan |

Setiap percobaan — berhasil, masuk antrean, mati, atau gagal — tercatat di tabel **`mail_log`**
(penerima, subjek, mode, status, keterangan galat, id pesan, siapa yang memicu). Yang **gagal** juga masuk
**audit trail** (`MAIL_SEND`, alamat tersamar `ab***@contoh.id`, keterangan `GAGAL`); kirim yang berhasil
**tidak** menulis entri audit — jika tidak, setiap email kwitansi akan mendorong kejadian lain keluar
dari halaman audit. Perubahan dan pelanggaran pengaturan email (`MAIL_SETTINGS_SAVE`, `MAIL_SETTINGS_DENY`) selalu diaudit.

## 2. Mengatur (produksi)

1. **Sandi lebih aman lewat environment** — `MHUTU_SMTP_PASS`. Tiga cara, yang paling andal di hosting
   ditulis dulu: (a) berkas `env_file` di `config.php` (KEY=VALUE di luar webroot — loader membaca
   `MHUTU_SMTP_*` dan menyediakannya lewat `getenv()`), (b) `SetEnv` di `.htaccess` bila hosting mengizinkan,
   (c) environment FPM/CGI. Bila terisi, env **menang** atas nilai di pengaturan.
   Env lain yang juga menang: `MHUTU_SMTP_HOST`, `MHUTU_SMTP_PORT`, `MHUTU_SMTP_SECURE` (`tls|ssl|none`), `MHUTU_SMTP_USER`.
2. Buka `Pengaturan → Email & SMTP`: isi mode **SMTP**, host, port, keamanan, pengguna; **alamat pengirim**
   (`mail_from` — kosong = alamat kontak situs); nama pengirim. Simpan.
3. Klik **Kirim Email Uji** ke alamat milik sendiri → lihat hasil: `sent` = sampai ke server SMTP;
   `failed` + keterangan (mis. `Could not connect to SMTP host`, galat auth) = periksa isian/firewall.
4. Sandi yang disimpan lewat formulir tersimpan **polos** di tabel `settings` — halaman admin tidak
   pernah menampilkannya (kolom selalu kosong; kosong = tidak diubah). Untuk produksi: pakai env (langkah 1).

Banyak server SMTP shared hosting menolak koneksi keluar lewat `fsockopen` atau menuntut autentikasi
dengan kotak surat domain yang sama dengan `mail_from`. Yang belum diuji di sini: **Apache/cPanel,
MySQL, dan SMTP penyedia sungguhan** — uji lewat tombol uji sebelum andalkan.

## 3. Apa yang dikirim

| Pemicu | Penerima | Isi |
|---|---|---|
| Mencatat pembayaran (`/admin/pembayaran/save`) | tiap jamaah pada booking yang punya email valid (unik, satu email per orang) | kwitansi: nomor, jumlah, kode booking, paket, waktu diterima |
| Tombol **Kirim Email Uji** | alamat yang diketik admin | ringkasan mode + versi pustaka |

Semua email memakai satu templat (`mail_template()`): satu kolom, tabel inline, logo teks, teks polos
sebagai alternatif HTML. Isi dari database/nama di-escape (`e()`); judul & alamat dilipat satu baris
(anti injeksi header `Bcc:`/`Cc:`). Kegagalan email **tidak pernah** menggagalkan pencatatan pembayaran.

Belum ada (disediakan nanti bila perlu): lampiran PDF kwitansi (butuh FPDF — lihat radar §9),
opt-out/berhenti berlangganan, antrean kirim ulang (pesan SPOOL tidak otomatis dikirim saat mode
berganti — hanya dicatat), email OTP portal (alur OTP mengenali jamaah lewat telepon, bukan email).

## 4. Untuk pengembang

```php
$tpl = mail_template('Judul', '<p>Isi <strong>aman</strong>.</p>');
$r = mail_send('nama@contoh.id', $tpl['subject'], $tpl['html'], $tpl['text'], ['relatedType' => 'Booking', 'relatedId' => 12]);
// $r = ['ok' => bool, 'status' => 'sent|spooled|off|failed', 'id' => int (mail_log), 'error' => ?string, 'messageId' => ?string, 'spool' => ?string]
```

- `mail_send()` **tidak pernah melempar pengecualian** — selalu periksa `ok`/`status`.
- Alamat tidak valid / berisi CR-LF → `failed` sebelum apa pun dikirim, tetap tercatat.
- Alamat pengirim belum valid → `failed` dengan keterangan.
- Fungsi pendukung: `mail_config()`, `mail_mode()`, `mail_log_recent()`, `mail_status()`, `mail_receipt_send()`,
  `mail_receipt_recipients()`, `mail_mask_email()`, `mail_one_line()`, `mail_text_fallback()` (di `app/mail.php`).

### Uji otomatis

| Uji | Apa yang dibuktikan | Di mana |
|---|---|---|
| `tests/unit/MailTest.php` (10 uji) | kontrak `mail_send()`, injeksi header, spool/off/gagal SMTP, env menang, templat escape, penerima kwitansi | CI job `unit` |
| `tests/test-mail-e2e.sh` (61 asersi) | lewat HTTP: peran DIREKTUR, CSRF, validasi isian, sandi tak dirender, spool, off, **SMTP sungguhan ke `tests/fake-smtp.php`** (tanpa TLS/auth), port tertutup, TLS ditolak, kait kwitansi, pelindung berkas, rahasia dari `env_file` | CI job e2e panel |
| `tests/vendor-check.php` | 9 berkas vendor = SHA-256 + **hash blob Git** dari tree resmi tag v7.5.3 | CI (langkah "Tema utuh…") |

Uji manual lokal: `php -S 127.0.0.1:8077 router.php` + `php tests/setup-demo.php --force` lalu
`bash tests/test-mail-e2e.sh` (skrip menyalakan SMTP tiruan sendiri di 127.0.0.1:2525).

## 5. Keamanan & privasi

- **Berkas `data/` tidak dilayani lewat web** (`.htaccess`: `RewriteRule ^data(/|$) - [F]`; server
  bawaan: router.php 404) — termasuk antrean email; folder antrean juga mendapat `.htaccess` penolak sendiri.
- **`app/` dan `tests/` ditolak** di Apache; skrip uji memeriksa `PHP_SAPI === 'cli'`.
- Alamat disimpan utuh hanya di `mail_log` (kebutuhan operasional); di audit trail alamat **tersamar**.
  Isi email tidak disimpan di DB — hanya di berkas antrean mode SPOOL (berisi data jamaah: jaga izin & retensinya).
- Sandi SMTP tidak dirender; `mail_status()` tidak mengembalikannya.
- PHPMailer: `X-Mailer` diganti `MHUTU`, `Timeout` 10 detik, charset UTF-8, STARTTLS wajib kecuali
  `none` yang hanya untuk uji lokal.

## 6. Lampiran PDF kwitansi (v3.6.0)

`mail_receipt_send()` melampirkan **kwitansi PDF** (`pdf_receipt_bytes()`, FPDF di-vendor) ke tiap email
kwitansi lewat `attach_data` pada `mail_send()` — lampiran dari string (PHPMailer `addStringAttachment`),
tanpa berkas sementara. Bila PDF tak dapat disusun (FPDF hilang, GD tidak ada untuk kode QR), email tetap
terkirim **tanpa** lampiran dan kegagalan tercatat di log aplikasi — bukan di `mail_log` (status email tetap
`spooled`/`sent`). Butir `attach_data` yang cacat dilewati `mail_build()`.

## 7. Asal-usul & lisensi pustaka

`app/lib/PHPMailer/README.md` memuat versi, tag, hash, dan syarat LGPL-2.1 yang dijalankan
(berkas tidak diubah, `LICENSE` disertakan). Naik versi hanya utuh dari rilis resmi, lalu perbarui
`SHA256SUMS.json` dan jalankan `php tests/vendor-check.php` + uji email. Baca ulang `LICENSE` tiap naik versi.
