# DataTables 3.1.8 — di-vendor untuk MHUTU (tanpa build)

Urutkan & cari **tabel daftar** panel admin (langkah 5 rencana `docs/OPEN-SOURCE-RADAR.md` §9).
Dipakai lewat `assets/js/tables.js`; **hanya dimuat di halaman yang tabelnya ditandai
`data-mhutu-table`** (`admin_extra_assets()` di `app/helpers.php`) — bukan di halaman lain.
**Tanpa JavaScript / tanpa aset ini tabel HTML asli tetap utuh dan terbaca** — DataTables adalah
penyempurnaan bertahap, bukan syarat. Paginasi daftar tetap milik server.

| | |
|---|---|
| Paket | `datatables.net` (mesin) + `datatables.net-dt` (gaya bawaan) — https://datatables.net · https://github.com/DataTables/DataTables |
| Versi | **3.1.8** (`DataTable.version` di dalam bundle) |
| Lisensi | **MIT** — `License.txt` salinan utuh dari paket (SpryMedia Limited dan kontributor) |
| Berkas | `dataTables.min.js` (mesin, 124 KB), `dataTables.dataTables.min.js` (integrasi gaya), `dataTables.dataTables.min.css` (gaya bawaan, 30 KB), `package.datatables.net.json`, `package.datatables.net-dt.json` (metadata paket upstream) |
| Catatan | Penamaan `.min` = "tidak diubah dari rilis resmi" |

## Verifikasi asal

Tarball resmi registri npm — `https://registry.npmjs.org/datatables.net/-/datatables.net-3.1.8.tgz` dan
`https://registry.npmjs.org/datatables.net-dt/-/datatables.net-dt-3.1.8.tgz` — masing-masing dicek terhadap
`dist.integrity` (SHA-512) **dan** `dist.shasum` (SHA-1) dari metadata registri; keduanya cocok.
SHA-256 tiap berkas terpasang tercatat di `SHA256SUMS.json`. Ulangi sendiri (dijalankan juga di CI):

```bash
php tests/vendor-check.php      # → memeriksa semua vendor (PHPMailer, ECharts, DataTables, Tom Select)
```

## Penyetelan oleh MHUTU (bukan modifikasi berkas dist)

Warna, batas, dan jarak sel diatur lewat token CSS DataTables (`--dt-*`) di `assets/css/admin-content.css`
— mengikuti variabel tema (`--ink`, `--line`, `--gold`, `--panel`), sehingga benar di tema bawaan, AdminLTE,
dan Gentelella (terang & gelap). Teks antarmuka berbahasa Indonesia di `assets/js/tables.js`.

## Syarat lisensi (MIT) yang dijalankan MHUTU

1. Berkas dist **tidak dimodifikasi** — dipakai apa adanya; penyetelan hanya lewat token CSS dan opsi inisialisasi.
2. Pemberitahuan hak cipta dan izin disertakan (`License.txt`); README proyek mencantumkan pustaka dan lisensinya.
