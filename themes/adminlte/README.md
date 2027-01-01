# Tema AdminLTE 4 — jejak asal-usul aset

Bagian dari sistem tema MHUTU (lihat `docs/TEMA.md`). Hanya file dist yang
dibutuhkan shell yang disalin dari **paket npm resmi** — tanpa CDN, tanpa build,
ikut di git (prinsip mhutu: nol langkah build di server).

| Pustaka | Versi | Paket npm | Sumber | Lisensi |
|---|---|---|---|---|
| AdminLTE | 4.10.6 | `admin-lte@4.10.6` (dist-tag `latest`) | https://github.com/ColorlibHQ/AdminLTE | MIT — `vendor/adminlte/LICENSE` |
| Bootstrap (+Popper dalam bundle) | 5.3.9 | `bootstrap@5.3.9` (peer AdminLTE: ^5.3.8) | https://github.com/twbs/bootstrap | MIT — `vendor/bootstrap/LICENSE` |

Yang sengaja **tidak** disertakan: Bootstrap Icons, Source Sans 3 (CDN), OverlayScrollbars,
serta CSS tambahan (select2, colors, docs) — shell mhutu memakai ikon SVG inline
(`icon_svg()` di app/helpers.php) dan font sistem, jadi tidak ada request ke pihak ketiga.

## File & SHA-256

| File | Byte | SHA-256 |
|---|---|---|
| `adminlte/LICENSE` | 1,082 | `9e8b0d4e7ce8c13e67a2373d5094910c263fd95b1e49bdf45dc2a9813be5996b` |
| `adminlte/adminlte.min.css` | 318,267 | `3a9c09b4f0f43e75fcee4c242662621aa0715a98385a2880b5a5131c682cd5d1` |
| `adminlte/adminlte.min.js` | 31,361 | `98169e7af7d78c5918bd37e4037879985d383398cd79ae627cca5082feca18c9` |
| `bootstrap/LICENSE` | 1,093 | `bc0cd18d94c028f1c0b62ec9fdaddcb9921c1e07c29cf52dc7df8cca9daf2488` |
| `bootstrap/bootstrap.bundle.min.js` | 80,669 | `4ad2ad30a7df1fa0a615c4cfeb1aeffbe92019a8dff0262c99464acbd56dca5c` |
| `bootstrap/bootstrap.min.css` | 232,360 | `9caac977a0af0c2229abd397eee3345899c4020da2a1a0b711c1cc543fe3719d` |

## Memutakhirkan
1. `npm pack admin-lte@<versi>` dan `npm pack bootstrap@5.3.x` (atau jalankan
   `scripts/vendor-themes.sh` dari sandbox pengembang).
2. Salin hanya file pada tabel di atas, perbarui `version`/`vendor` di `manifest.php`, versi
   di `layout.php` (teks sidebar/footer) dan tabel SHA di file ini.
3. Cocokkan markup shell dengan `dist/index.html` versi baru (AdminLTE pernah mengubah
   kelas shell antar-rilis v4) lalu jalankan `bash tests/test-themes-e2e.sh`.
