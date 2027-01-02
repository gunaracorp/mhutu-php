# PHPMailer 7.5.3 — di-vendor untuk MHUTU (tanpa Composer)

Pustaka pihak ketiga **satu-satunya** di runtime MHUTU. Dipakai lewat `app/mail.php`
(fungsi `mail_send()`); **fungsi `mail()` bawaan PHP tidak dipakai**.

| | |
|---|---|
| Paket | `phpmailer/phpmailer` — https://github.com/PHPMailer/PHPMailer |
| Versi | **7.5.3** (`PHPMailer::VERSION`), tag `v7.5.3`, terbit 29 Des 2026 |
| Tree tag | `8329e383f55ed60ac0b877fcc8d319ac0c7ceb44` |
| Lisensi | **LGPL-2.1-only** (berkas `LICENSE` di folder ini, salinan utuh dari upstream) |
| Syarat | PHP >= 5.5, ekstensi `ctype`, `filter`, `hash` (semua bawaan PHP 8.2) |
| Berkas | `src/*.php` + `composer.json` + `LICENSE` — **tidak diubah sama sekali** |

## Verifikasi asal

Setiap berkas diunduh dari `raw.githubusercontent.com/PHPMailer/PHPMailer/v7.5.3/<jalur>` dan
dicek terhadap **hash blob Git** dari tree resmi tag tersebut (`GET /repos/PHPMailer/PHPMailer/git/trees/v7.5.3`).
Hash blob Git = SHA-1 atas `blob <ukuran>\0<isi>` — verifikasi ter alamat isi, bukan sekadar checksum:
`git hash-object src/PHPMailer.php` harus sama dengan `blob_sha1` di `SHA256SUMS.json`.
`SHA256SUMS.json` juga mencatat SHA-256 tiap berkas.

Ulangi sendiri (SHA-256 + hash blob Git dihitung ulang tanpa git; dijalankan juga di CI):

```bash
php tests/vendor-check.php      # → "OK: 9 berkas vendor utuh"
```

## Syarat lisensi (LGPL-2.1) yang dijalankan MHUTU

1. Berkas pustaka **tidak dimodifikasi** — dipanggil dari luar (`app/mail.php`), dibungkus fungsi sendiri.
2. `LICENSE` upstream disertakan utuh; pemberitahuan hak cipta di kepala tiap berkas dibiarkan.
3. Distribusi ulang (repo ini MIT) tetap menandai folder ini sebagai LGPL-2.1.

## Naik versi

1. Ambil tree tag baru → unduh berkas → cocokkan hash blob → hitung ulang SHA-256 → perbarui
   `SHA256SUMS.json`, tabel di atas dan `tests/README.md`.
2. **Baca ulang `LICENSE`** — lisensi bisa berubah.
3. Jalankan `tests/test-mail-e2e.sh` (SMTP tiruan + spool) dan uji unit `MailTest`.

Pemeliharaan: `src/` hanya boleh diganti utuh dari rilis resmi — jangan tambah/ubah berkas di dalamnya.
