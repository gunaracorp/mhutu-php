# Tom Select 2.7.0 — di-vendor untuk MHUTU (tanpa build)

**Kotak pilih yang bisa dicari** untuk daftar panjang di formulir admin (jamaah, booking, akun, item,
supplier, paket — lihat langkah 5 `docs/OPEN-SOURCE-RADAR.md` §9). Dipakai lewat `assets/js/selects.js`;
**hanya dimuat di halaman yang select-nya ditandai `data-mhutu-select`** (`admin_extra_assets()` di
`app/helpers.php`). **Tanpa JavaScript / tanpa aset ini `<select>` asli tetap berfungsi normal** — nilai
terkirim formulir sama saja. Pilihan 3–5 opsi tidak dipasangi (select asli lebih ringkas).

| | |
|---|---|
| Paket | `tom-select` — https://github.com/orchidjs/tom-select (npm: https://www.npmjs.com/package/tom-select) |
| Versi | **2.7.0** (tercantum di `package.json` dan di dalam bundle; Tom Select = fork selectize.js yang terawat) |
| Lisensi | **Apache-2.0** — `LICENSE` salinan utuh dari paket |
| Berkas | `tom-select.base.min.js` (mesin tanpa plugin, 42 KB), `tom-select.default.min.css` (gaya dasar + tanda panah, 10 KB), `package.json` (metadata upstream) |
| Catatan | Build `base` dipilih: plugin `remove_button`/`drag_drop`/`checkbox_options` tidak dipakai MHUTU |

## Verifikasi asal

Tarball resmi registri npm `https://registry.npmjs.org/tom-select/-/tom-select-2.7.0.tgz`, dicek terhadap
`dist.integrity` (SHA-512) **dan** `dist.shasum` (SHA-1) dari metadata `https://registry.npmjs.org/tom-select/2.7.0`
— keduanya cocok. SHA-256 tiap berkas terpasang tercatat di `SHA256SUMS.json`. Ulangi sendiri:

```bash
php tests/vendor-check.php      # → memeriksa semua vendor
```

## Penyetelan oleh MHUTU (bukan modifikasi berkas dist)

Warna kotak, daftar pilihan, dan penanda terpilih ditimpa di `assets/css/admin-content.css` lewat variabel
tema (`--field-bg`, `--field-line`, `--ink`, `--gold`, `--panel`) — benar di tema bawaan, AdminLTE, Gentelella
(terang & gelap). Teks antarmuka berbahasa Indonesia di `assets/js/selects.js`; urutan opsi tetap dari server.

## Syarat lisensi (Apache-2.0) yang dijalankan MHUTU

1. Berkas dist **tidak dimodifikasi** — dipakai apa adanya; penyetelan hanya lewat CSS di berkas lain dan opsi inisialisasi.
2. `LICENSE` disertakan utuh; README proyek mencantumkan pustaka dan lisensinya.
