# PANDUAN LENGKAP — MHUTU di cPanel dengan Git Auto-Deploy

> Ditulis khusus untuk pemilik non-teknis. Ikuti urut — setiap langkah ada
> tombolnya di mana. Total waktu ~30 menit sekali saja. Setelah itu,
> **update aplikasi = 1 klik**.

---

## Bagian 1 — Menyiapkan Database (5 menit)

1. Login cPanel `https://mhutu.web.id/cpanel` (atau cPanel hosting Anda).
2. Cari menu **MySQL Databases**.
3. Isi *Create New Database*:
   - Nama: `mhutu` → cPanel otomatis menambah prefix, contoh hasil: `cpaneluser_mhutu`
   - Klik **Create Database** — CATAT nama lengkapnya.
4. Scroll ke *MySQL Users → Add New User*:
   - Username: `mhutuapp` → hasil: `cpaneluser_mhutuapp`
   - Password: buat password kuat (pakai Password Generator bawaan) — CATAT.
   - Klik **Create User**.
5. Di *Add User To Database*: pilih user `cpaneluser_mhutuapp` + database `cpaneluser_mhutu` → **Add** → centang **ALL PRIVILEGES** → **Make Changes**.

Selesai. Anda kini punya: nama DB, user DB, password DB.

---

## Bagian 2 — Menghubungkan Repository GitHub ke cPanel (5 menit)

1. Di cPanel cari menu **Git Version Control**.
2. Klik **Create** (atau *Add Repository*):
   - **Clone URL**: `https://github.com/gunaracorp/mhutu-php.git`
   - **Repository Path**: biarkan default (mis. `/home/cpaneluser/repositories/mhutu-php`)
   - Repository name: `mhutu-php`
   - Klik **Create**.
3. Jika repo privat, cPanel akan minta token: buat token di GitHub
   (*Settings → Developer settings → Personal access tokens*) dan tempel saat diminta.

---

## Bagian 3 — Instalasi Pertama (10 menit)

1. Di daftar repository cPanel, klik **Manage** pada `mhutu-php`.
2. Klik **Pull or Deploy** (tab atas).
3. Klik **Update from Git** (menarik kode terbaru) → lalu klik **Deploy HEAD Commit**.
   - Deploy menjalankan `.cpanel/deploy.sh`: kode tersalin aman ke `public_html`,
     tanpa menyentuh config & data nanti.
4. Buka browser: `https://mhutu.web.id/install.php`
   - Langkah 1: pastikan semua prasyarat OK (PHP 8.2 di MultiPHP Manager bila belum).
   - Langkah 2: masukkan **nama DB, user DB, password DB** dari Bagian 1,
     lalu buat **email + password admin** (minimal 10 karakter).
     Klik *PASANG MHUTU SEKARANG* — sistem membuat 85 tabel + data awal.
   - Langkah 3: **wajib** — hapus / ganti nama `install.php` lewat *File Manager*
     (klik kanan file → Rename → `install.php.done`) agar tidak bisa diakses orang lain.
5. Buka `https://mhutu.web.id/admin` → login → Anda sudah jalan!

---

## Bagian 4 — Update Aplikasi (1 klik, selamanya)

Setiap kali versi baru di-push ke GitHub (oleh Anda atau developer Anda):

1. cPanel → **Git Version Control** → `mhutu-php` → **Manage** → **Pull or Deploy**.
2. Klik **Update from Git** → lalu **Deploy HEAD Commit**.
3. Selesai. deploy.sh otomatis:
   - Mengarsipkan versi lama ke `~/mhutu-releases/<tanggal-jam>` (retensi 5 rilis),
   - Menyalin versi baru ke `public_html`,
   - **TIDAK menyentuh** `config.php`, database, `data/uploads/`, `data/logs/`.

### Rollback bila ada masalah (1 perintah)
cPanel → **Terminal**, lalu:
```bash
/bin/bash .cpanel/rollback.sh          # lihat daftar arsip + pilih
/bin/bash .cpanel/rollback.sh --ya    # langsung kembali ke versi sebelumnya
```

### Opsional: deploy otomatis tanpa klik
cPanel → **CRON Jobs** → tambah tiap 15 menit:
```bash
/bin/bash /home/cpaneluser/repositories/mhutu-php/.cpanel/autopull.sh
```

---

## Bagian 5 — Pengaturan Penting Pasca-Instal

| Hal | Di mana | Catatan |
|---|---|---|
| PHP 8.2 | cPanel → MultiPHP Manager | Pilih 8.2 untuk domain |
| SSL (HTTPS) | cPanel → SSL/TLS Status | Run AutoSSL — wajib sebelum hilangkan komentar `RewriteCond HTTPS` di .htaccess |
| Identitas situs | Admin → Pengaturan | Nama travel, WA, email, statistik |
| Force HTTPS | File Manager → .htaccess | Lepas `#` pada 2 baris RewriteCond/RewriteRule di bagian atas |
| Cek kesehatan | `https://mhutu.web.id/cek-mhutu.php` | Semua harus OK |

---

## Bagian 6 — Ramalan Masalah (FAQ berburu error)

| Gejala | Penyebab | Obat |
|---|---|---|
| 500 saat buka situs | PHP < 8.1 | MultiPHP Manager → 8.2 |
| Link `/paket` 404 | mod_rewrite mati | Admin tidak bisa login → centang *force_no_rewrite* saat install, atau set `'force_no_rewrite' => true` di config.php |
| Gagal koneksi DB saat install | DB belum dibuat / user belum ALL PRIVILEGES | Ulangi Bagian 1 langkah 5 |
| "Installer terkunci" | config.php sudah ada | Normal — hapus/ganti nama install.php |
| Gambar/upload gagal | izin folder | File Manager → data/uploads → Permissions → 755 |
| butuh cek log | File Manager → data/logs/app.log | atau Admin → Log Sistem |
| Git cPanel: `mismatched algorithms: client sha1; server sha256` | Git hosting terlalu lama — repo ini memakai object format SHA-256 GitHub | Cek versi: `git --version` di Terminal cPanel — minimal **2.29** (ideal 2.39+). Bila lebih lama, minta hosting upgrade git, atau unduh ZIP repo → upload manual (Jalur B) |

---

## Bagian 7 — Ceklis Keamanan Produksi

- [ ] install.php sudah dihapus/direname
- [ ] SSL aktif + force HTTPS di .htaccess
- [ ] debug = false di config.php (default installer)
- [ ] Password admin ≥ 10 karakter unik
- [ ] Kunci API diisi di Pengaturan bila API publik dipakai pihak luar
- [ ] AutoSSL berjalan; `cek-mhutu.php` semua OK
- [ ] Backup: cPanel → JetBackup/Backup → database + folder data/uploads mingguan
