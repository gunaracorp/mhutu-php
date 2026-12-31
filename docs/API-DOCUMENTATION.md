# API DOCUMENTATION — MHUTU REST

Base URL: `https://mhutu.web.id/api`
Format: JSON · Charset UTF-8 · Rate limit **120 request/menit/IP**

## Autentikasi

Secara default API terbuka (rate-limited). Untuk mengunci:

1. Admin → **Pengaturan** → isi **Kunci API**.
2. Kirim pada setiap request:
   ```
   X-Api-Key: <kunci-anda>
   ```
   atau query param `?key=<kunci-anda>`.

Response salah kunci — `401`:
```json
{ "ok": false, "error": "unauthorized", "message": "Kunci API tidak valid. Kirim header X-Api-Key." }
```

Melebihi kuota — `429`:
```json
{ "ok": false, "error": "rate_limited", "message": "Terlalu banyak permintaan. Coba lagi dalam 1 menit." }
```

---

## GET /api

Deskripsi API + daftar endpoint.

## GET /api/health

Status sistem (untuk monitoring uptime eksternal).

```json
{
  "ok": true,
  "version": "1.0.0",
  "codename": "KAABA EMAS",
  "db": "mysql",
  "time": "2026-12-25T09:00:00+07:00"
}
```

## GET /api/packages

Daftar paket terpublikasi.

```json
{
  "ok": true,
  "count": 2,
  "data": [
    {
      "code": "UMR-9D-A",
      "slug": "umroh-9-hari-comfort",
      "type": "umrah",
      "name": "Umrah 9 Hari Comfort",
      "description": "Langsung ke urusan ibadah: hotel 4 bintang…",
      "durationDays": 9,
      "price": { "amount": 28500000, "currency": "IDR", "display": "Rp 28.500.000" },
      "hotelMakkah": "Swiss Al Maqam / setara",
      "hotelMadinah": "Anwar Al Madinah / setara",
      "airline": "Saudia / Garuda"
    }
  ]
}
```

## GET /api/packages/{slug}

Detail satu paket + kloter terbuka (sisa kursi real-time).

## GET /api/departures

Semua kloter terbuka lintas paket.

```json
{
  "ok": true,
  "count": 3,
  "data": [
    { "code": "DEP-UMR9-0301", "departureDate": "2027-01-24 06:00:00",
      "capacity": 45, "reserved": 28, "seatsLeft": 17, "status": "open",
      "packageCode": "UMR-9D-A", "packageName": "Umrah 9 Hari Comfort" }
  ]
}
```

## GET /api/stats

Statistik agregat publik (tanpa data sensitif).

```json
{ "ok": true, "data": { "pilgrims": 6, "confirmedBookings": 3, "openDepartures": 3, "activeAgents": 3 } }
```

---

## Contoh cURL

```bash
curl -H "X-Api-Key: KUNCI" https://mhutu.web.id/api/packages
curl https://mhutu.web.id/api/packages/umroh-9-hari-comfort
curl https://mhutu.web.id/api/health
```

## Hal yang TIDAK diekspos (by design)

- Data pribadi jamaah (paspor, telepon, alamat) — hanya portal jamaah
  dengan login OTP 6 digit di `/portal` (telepon dicocokkan penuh, kode
  ber-hash, terkunci 5× salah, batas 5 permintaan/jam).
- Data keuangan, komisi, audit — khusus panel admin.
