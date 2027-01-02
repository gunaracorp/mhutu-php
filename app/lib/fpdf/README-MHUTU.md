# FPDF 1.9.0 — di-vendor untuk MHUTU (tanpa Composer)

Dokumen **PDF resmi** — faktur (invoice) dan kwitansi pembayaran — dipakai lewat `app/pdf.php`
(langkah 7 rencana `docs/OPEN-SOURCE-RADAR.md` §9). Kwitansi PDF juga dilampirkan ke email kwitansi
(`mail_receipt_send()` di `app/mail.php`). Tanpa FPDF (berkas hilang) panel tetap menampilkan halaman HTML
faktur; unduhan PDF mengembalikan "PDF tak tersedia", email kwitansi tetap terkirim tanpa lampiran.

| | |
|---|---|
| Paket | `setasign/FPDF` — https://github.com/setasign/FPDF (gudang rilis resmi http://www.fpdf.org; di Packagist `setasign/fpdf`) |
| Versi | **1.9.0** (`FPDF::VERSION` = `1.9`; tanggal di kepala berkas 2026-05-31) |
| Tag upstream | `1.9.0` → commit `051b70e4c57dedc88df41b1eff1c62894e5f9ed0` |
| Lisensi | izin bebas tanpa syarat pemberitahuan — `license.txt` (salinan utuh upstream): boleh dipakai, disalin, diubah, didistribusikan, dijual, disublisensikan; **tanpa jaminan** |
| Berkas | `fpdf.php`, `font/*.json` (14 metrik font inti: Helvetica, Times, Courier, Symbol, ZapfDingbats), `license.txt`, `composer.json` — **tidak diubah sama sekali** |
| Syarat | PHP murni; teks badan memakai font inti (CP1252/WinAnsi) → `pdf_text()` membatasi karakter; kode QR (PNG, GD) berasal dari `app/qrcode.php` |
| Catatan | `README.md` adalah README **upstream** dari tree resmi (dipertahankan apa adanya) — tulisan MHUTU ada di berkas ini |

## Verifikasi asal

Setiap berkas diambil lewat GitHub API dari tree resmi tag `1.9.0`
(`GET /repos/setasign/FPDF/git/trees/051b70e4…?recursive=1`, lalu `GET /git/blobs/<sha>`) dan dicek
terhadap **hash blob Git** tree itu — SHA-1 atas `blob <ukuran>\0<isi>`, hitung ulang saat pemasangan dan
dijalankan lagi di CI (`tests/vendor-check.php`, tanpa git): `git hash-object fpdf.php` harus sama dengan
`blob_sha1` di `SHA256SUMS.json`, yang juga mencatat SHA-256 tiap berkas. Berkas asing di folder ini
membuat pemeriksaan gagal.

```bash
php tests/vendor-check.php      # → memeriksa semua vendor (PHPMailer, FPDF, ECharts, DataTables, Tom Select)
```

## Penyesuaian oleh MHUTU (bukan modifikasi berkas dist)

Seluruh logika dokumen (kop, kaki, warna, tabel, terbilang, QR, tanda tangan) ada di `app/pdf.php`
(kelas `MhutuPdf extends FPDF`); font inti dipakai apa adanya; metadata PDF diisi lewat API FPDF
(UTF-8 → UTF-16BE). Teks Indonesia (termasuk "—", "·", "…") berada dalam CP1252 font inti.
