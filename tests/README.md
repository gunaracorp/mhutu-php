# Uji End-to-End MHUTU

Skrip uji alur admin nyata (HTTP + SQLite) — tanpa framework testing, cukup
`curl` + PHP bawaan. Setiap rilis batch memperpanjang cakupan.

## Menjalankan

```bash
# 1. Siapkan demo database SQLite (sekali)
php -r 'require "app/bootstrap.php"; seed_data();'
# buat akun admin uji (atau pakai akun installer Anda — sesuaikan skrip)

# 2. Hidupkan server
php -S 127.0.0.1:8077 router.php

# 3. Jalankan uji (dari folder repo)
bash tests/test-batch1-e2e.sh   # Operasional Harian — 29 asersi
bash tests/test-batch2-e2e.sh   # Keuangan Menyeluruh — 50 asersi
bash tests/test-batch3-e2e.sh   # Rooming, Bus & Bagasi — 38 asersi
bash tests/test-batch4-e2e.sh   # Agen Power Up (komisi tiered, downline, SPT PPh 23) — 47 asersi
bash tests/test-batch5-e2e.sh   # Vault + 3-Way Match + Gudang — 67 asersi
bash tests/test-batch6-e2e.sh   # Portal Jamaah OTP (login OTP, status 7 seksi, QR boarding) — 60 asersi
```

## Catatan penting

- `test-batch5-e2e.sh` **mengubah data** (PO baru, GR, faktur, mutasi stok, opname). Untuk hasil konsisten,
  reset database demo sebelum menjalankan: hapus `data/mhutu.sqlite` lalu seed ulang + buat akun admin uji.
- `test-batch2-e2e.sh` **mengubah data** (revaluasi mengunci kurs PO, anomali
  menambah bendera, invoice #2 diubah). Untuk hasil konsisten, reset database
  demo sebelum menjalankan: hapus `data/mhutu.sqlite` lalu seed ulang.
- Kredensial admin uji di skrip: `admin@mhutu.test / SandiUji-2026!` —
  **hanya untuk lingkungan demo lokal**, jangan pernah di produksi.
- Keluaran akhir: `HASIL: N PASS, M FAIL` (exit code = jumlah FAIL).
