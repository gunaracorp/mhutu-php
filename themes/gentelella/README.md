# Tema Gentelella 2026 v4 — jejak asal-usul aset

Bagian dari sistem tema MHUTU (lihat `docs/TEMA.md`). File diambil dari **paket npm resmi**
`gentelella@4.2.2` (dist yang di-publish, dibangun dengan Vite 8) — mhutu tidak menjalankan
build apa pun.

| Pustaka | Versi | Paket npm | Sumber | Lisensi |
|---|---|---|---|---|
| Gentelella 2026 v4 | 4.2.2 | `gentelella@4.2.2` | https://github.com/ColorlibHQ/gentelella | MIT — `vendor/gentelella/LICENSE.txt` |

Yang disalin: `main-v4` CSS, *entry chunk* JS dan dua modul yang di-impor statis olehnya
(`toast`, `rolldown-runtime`). **Nama file hashed jangan diubah** — spesifikasi import di
dalam bundle merujuk nama persis tersebut. Modul halaman (charts, inbox, calendar, tables,
settings…) tidak ikut: di-load malas hanya bila elemen pemicunya ada di halaman, dan mhutu
tidak memakainya. Dependensi runtime Gentelella (echarts, leaflet, datatables.net) karena itu
tidak perlu disertakan.

Yang sengaja **tidak** disertakan: font Inter (Gentelella memuatnya dari Google Fonts) —
shell memakai font sistem agar tidak ada request ke pihak ketiga; dan `sw.js`
(`<html data-sw="off">`).

## File & SHA-256

| File | Byte | SHA-256 |
|---|---|---|
| `gentelella/LICENSE.txt` | 1,100 | `910fc416c2775afddc9474f600003ecc55cc3f65d4358971195359bb7b54fd8d` |
| `gentelella/gentelella.css` | 156,871 | `cd32f83c3ec498291203fb8ab9138a1b15dd3c3d8ef424b1158120f3e0fafda4` |
| `gentelella/js/main-v4-Db97wKXf.js` | 79,346 | `c3e871ecd71bc9a068cef68a156d2d8d8ef2b0dc77dbea32359dd44709bc9586` |
| `gentelella/js/rolldown-runtime-B9LfUkkB.js` | 724 | `8e47c5a36777ae46a8ed955df4c4f514710336dff5ffd99d52ab7e44f8c9514d` |
| `gentelella/js/toast-Ci0YlSib.js` | 641 | `15fb1a28e15aef7c47d757f349f57d8209247571c903c9d50ca341ac0aebbcfd` |

## Catatan integrasi (lihat `theme.js`)
- Gentelella memalsukan submit form **tanpa `action`** → `theme.js` menandai semua form
  `data-demo-submit="false"` di fase capture.
- Klik `.chip` men-toggle kelas `active` → chip status mhutu dikecualikan.
- Item menu "Lock screen" (mhutu belum punya kunci layar) disingkapkan saat popover muncul.
- Label/menu dari JS tema berbahasa Inggris (mis. "Sign out?") — bawaan upstream.

## Memutakhirkan
1. `npm pack gentelella@<versi>` (atau `scripts/vendor-themes.sh`), salin file pada tabel.
2. Perbarui nama file hashed di `layout.php` bila berubah, `version` di `manifest.php`,
   dan tabel SHA di file ini. Cocokkan markup shell dengan `src/v4/shell-render.js` versi baru.
3. Jalankan `bash tests/test-themes-e2e.sh` dan uji interaksi laci/rail, palet Ctrl+K,
   toggle tema (modul JS yang tidak ter-load membuat shell diam tapi tetap tampil).
