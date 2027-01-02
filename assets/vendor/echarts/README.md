# Apache ECharts 6.1.0 — di-vendor untuk MHUTU (tanpa build)

Grafik dashboard (panel admin). Hanya dimuat di halaman **Dashboard** — bukan di halaman lain.
Dipakai lewat `assets/js/charts.js`; **tanpa ECharts (JS mati / berkas gagal) dashboard tetap
menampilkan grafik batang SVG buatan sendiri** — ECharts adalah penyempurnaan bertahap, bukan syarat.

| | |
|---|---|
| Paket | `echarts` — https://github.com/apache/echarts (npm: https://www.npmjs.com/package/echarts) |
| Versi | **6.1.0** (`echarts.version` di dalam bundle; terbit di npm) |
| Lisensi | **Apache-2.0** — `LICENSE` + `NOTICE` salinan utuh dari paket |
| Berkas | `echarts.min.js` (dist resmi, **tidak diubah**), `LICENSE`, `NOTICE`, `package.json` |
| Ukuran | 1.121.883 byte (≈ 369 KB gzip — `.htaccess` sudah mengaktifkan mod_deflate untuk JS) |

## Verifikasi asal

Tarball resmi registri npm: `https://registry.npmjs.org/echarts/-/echarts-6.1.0.tgz`, dicek terhadap
`dist.integrity` (SHA-512) **dan** `dist.shasum` (SHA-1) dari metadata `https://registry.npmjs.org/echarts/6.1.0`
— keduanya cocok (lihat `_meta` di `SHA256SUMS.json`). SHA-256 tiap berkas terpasang tercatat di berkas yang sama.

Ulangi sendiri (dijalankan juga di CI):

```bash
php tests/vendor-check.php      # → memeriksa PHPMailer dan ECharts
```

## Syarat lisensi (Apache-2.0) yang dijalankan MHUTU

1. Berkas dist **tidak dimodifikasi** — dipakai apa adanya; konfigurasi grafik ada di `assets/js/charts.js` (kode MHUTU).
2. `LICENSE` dan `NOTICE` disertakan utuh (Apache: NOTICE wajib dipertahankan bila ada).
3. Tidak ada permintaan ke pihak ketiga saat halaman dimuat (vendor, bukan CDN).

## Naik versi

1. Ambil metadata `https://registry.npmjs.org/echarts/<versi>` → unduh tarball → cocokkan `integrity`/`shasum`
   → ekstrak hanya `package/dist/echarts.min.js`, `LICENSE`, `NOTICE`, `package.json`.
2. Perbarui `SHA256SUMS.json`, tabel di atas, versi di `admin/views/dashboard.php` (`?v=`), dan radar.
3. **Baca ulang `LICENSE`/`NOTICE`** — lisensi bisa berubah.
4. Jalankan `php tests/vendor-check.php` dan `bash tests/browser-charts-check.sh` (Chrome; 3 tema terang/gelap).

Mengapa bukan build ringan (tree-shaking)? Butuh rantai npm di mesin penerbit; MHUTU tetap pada dist
resmi utuh supaya asal-usulnya bisa diperiksa byte-per-byte. Bila ukuran jadi masalah: muat halaman
dashboard secara tertunda saja, atau pertimbangkan Chart.js (4.6.x, MIT, ~200 KB) sebagai pengganti.
