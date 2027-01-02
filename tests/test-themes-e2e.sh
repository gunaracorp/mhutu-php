#!/bin/bash
# MHUTU — Uji end-to-end SISTEM TEMA (sistem tema) (v3.3.0): tema bawaan, AdminLTE 4, Gentelella
# Prasyarat (lihat tests/README.md): SQLite demo + akun uji
#   admin@mhutu.test / SandiUji-2026!  (role DIREKTUR)
#   staf@mhutu.test  / SandiUji-2026!  (role FINANCE)
# dan server hidup:  php -S 127.0.0.1:8077 router.php
set -u
BASE="http://127.0.0.1:8077"
CJ="/tmp/mhutu-cookies-tema.txt"; CJ2="/tmp/mhutu-cookies-tema-staf.txt"
rm -f "$CJ" "$CJ2"
PASS=0; FAIL=0
chk() { if [ "$2" = "1" ]; then echo "PASS  $1"; PASS=$((PASS+1)); else echo "FAIL  $1"; FAIL=$((FAIL+1)); fi; }
login() { # login <jar> <email>  → cetak kode HTTP
  local jar="$1" email="$2" tok code
  rm -f "$jar"
  tok=$(curl -s -c "$jar" "$BASE/admin/login" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
  code=$(curl -s -b "$jar" -c "$jar" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/login" \
    --data-urlencode "_csrf=$tok" --data-urlencode "email=$email" --data-urlencode "pass=SandiUji-2026!")
  echo "$code"
}
tokof() { curl -s -b "$CJ" -c "$CJ" "$BASE/admin/tema" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }
pilih() { # pilih <tema> <scope> → kode HTTP
  local t; t=$(tokof)
  curl -s -b "$CJ" -c "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/tema/pilih" \
    --data-urlencode "_csrf=$t" --data-urlencode "theme=$1" --data-urlencode "scope=$2"
}
# urutan <a> sebelum <b> di HTML
before() { local html="$1" a="$2" b="$3"; grep -bo "$a" <<<"$html" | head -1 | cut -d: -f1 | grep -qv '^$' && \
  [ "$(grep -bo "$a" <<<"$html" | head -1 | cut -d: -f1)" -lt "$(grep -bo "$b" <<<"$html" | head -1 | cut -d: -f1)" ]; }

# ── Aset statis & perlindungan file PHP ───────────────────────────────────
for f in themes/adminlte/vendor/bootstrap/bootstrap.min.css themes/adminlte/vendor/bootstrap/bootstrap.bundle.min.js \
         themes/adminlte/vendor/adminlte/adminlte.min.css themes/adminlte/vendor/adminlte/adminlte.min.js themes/adminlte/bridge.css \
         themes/gentelella/vendor/gentelella/gentelella.css themes/gentelella/vendor/gentelella/js/main-v4-Db97wKXf.js \
         themes/gentelella/vendor/gentelella/js/toast-Ci0YlSib.js themes/gentelella/bridge.css themes/gentelella/theme.js assets/css/admin-content.css; do
  chk "aset 200: $f" "$([ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/$f")" = "200" ] && echo 1 || echo 0)"
done
for f in themes/adminlte/layout.php themes/adminlte/head.php themes/adminlte/auth.php themes/adminlte/manifest.php \
         themes/gentelella/layout.php themes/gentelella/manifest.php admin/layout.php; do
  chk "PHP tema tolak eksekusi langsung (404): $f" "$([ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/$f")" = "404" ] && echo 1 || echo 0)"
done

# ── Belum login: /admin/tema diarahkan ke login ────────────────────────────
chk "/admin/tema tanpa login → 302 ke login" "$([ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/admin/tema")" = "302" ] && echo 1 || echo 0)"

# ── Tema bawaan (dipaksa via pratinjau agar uji tidak bergantung default awal) ──
L=$(curl -s "$BASE/admin/login?theme=mhutu")
chk "login: token CSRF" "$([ "$(echo "$L" | grep -c 'name="_csrf"')" -ge 1 ] && echo 1 || echo 0)"
chk "login: admin.css lalu admin-content.css (tema bawaan)" "$(before "$L" 'assets/css/admin.css' 'assets/css/admin-content.css' && echo 1 || echo 0)"
chk "login: tetap dirender tema bawaan (shell)" "$(echo "$L" | grep -q 'class="shell"' && echo 1 || echo 0)"
chk "login DIREKTUR" "$([ "$(login "$CJ" admin@mhutu.test)" = "302" ] && echo 1 || echo 0)"
chk "pastikan baseline: default sistem = tema bawaan" "$([ "$(pilih mhutu all)" = "302" ] && echo 1 || echo 0)"
D=$(curl -s -b "$CJ" "$BASE/admin/")
chk "dashboard bawaan: shell + css konten" "$(echo "$D" | grep -q 'class="shell"' && echo "$D" | grep -q 'assets/css/admin-content.css' && echo 1 || echo 0)"
chk "dashboard bawaan: nama admin tampil di header" "$(echo "$D" | grep -q 'user-name">Admin Uji' && echo 1 || echo 0)"
chk "menu baru 'Tampilan & Tema' ada" "$(echo "$D" | grep -q 'href="/admin/tema"' && echo "$D" | grep -q 'Tampilan &amp; Tema' && echo 1 || echo 0)"
chk "rantai audit utuh" "$(echo "$D" | grep -q 'RANTAI HASH UTUH' && echo 1 || echo 0)"

# ── Halaman Tema ──────────────────────────────────────────────────────────
T=$(curl -s -b "$CJ" "$BASE/admin/tema")
for n in "MHUTU Klasik" "AdminLTE 4" "Gentelella" "4.10.6" "4.2.2"; do
  chk "/tema menampilkan: $n" "$(echo "$T" | grep -qF "$n" && echo 1 || echo 0)"
done
chk "/tema: DIREKTUR boleh set default" "$(echo "$T" | grep -q 'value="all"' && echo 1 || echo 0)"

# ── AdminLTE 4 (pilihan pribadi) ──────────────────────────────────────────
chk "pilih adminlte (pribadi) → 302" "$([ "$(pilih adminlte me)" = "302" ] && echo 1 || echo 0)"
A=$(curl -s -b "$CJ" "$BASE/admin/")
chk "AdminLTE: app-wrapper + app-sidebar" "$(echo "$A" | grep -q 'class="app-wrapper"' && echo "$A" | grep -q 'app-sidebar' && echo 1 || echo 0)"
chk "AdminLTE: urutan CSS bootstrap → adminlte → admin-content → bridge" "$(before "$A" 'bootstrap/bootstrap.min.css' 'adminlte/adminlte.min.css' && before "$A" 'adminlte/adminlte.min.css' 'assets/css/admin-content.css' && before "$A" 'assets/css/admin-content.css' 'themes/adminlte/bridge.css' && echo 1 || echo 0)"
chk "AdminLTE: tidak memuat admin.css (shell bawaan)" "$(echo "$A" | grep -qv 'assets/css/admin.css' && echo 1 || echo 0)"
chk "AdminLTE: treeview + filter menu + layar penuh + mode warna" "$(echo "$A" | grep -q 'data-lte-toggle="treeview"' && echo "$A" | grep -q 'data-lte-toggle="sidebar-search"' && echo "$A" | grep -q 'data-lte-toggle="fullscreen"' && echo "$A" | grep -q 'data-bs-theme-value="dark"' && echo 1 || echo 0)"
chk "AdminLTE: 29 link menu + nama admin" "$([ "$(echo "$A" | grep -o 'href="/admin[/a-z0-9_-]*" class="nav-link' | wc -l)" -ge 29 ] && echo "$A" | grep -q 'Admin Uji' && echo 1 || echo 0)"
K=$(curl -s -b "$CJ" "$BASE/admin/komisi/tier")
chk "AdminLTE: /komisi/tier menyalakan item tier (bukan /komisi)" "$(echo "$K" | grep -q 'href="/admin/komisi/tier" class="nav-link active"' && ! echo "$K" | grep -q 'href="/admin/komisi" class="nav-link active"' && echo 1 || echo 0)"
J=$(curl -s -b "$CJ" "$BASE/admin/jamaah/1")
chk "AdminLTE: /jamaah/1 menyalakan menu Jamaah" "$(echo "$J" | grep -q 'href="/admin/jamaah" class="nav-link active"' && echo 1 || echo 0)"
AL=$(curl -s -b "$CJ" "$BASE/admin/login")
chk "AdminLTE: login mandiri (auth) + tanpa shell" "$(echo "$AL" | grep -q 'class="mhutu-auth"' && ! echo "$AL" | grep -q 'class="app-wrapper"' && echo "$AL" | grep -q 'adminlte/adminlte.min.css' && echo 1 || echo 0)"

# ── Gentelella ────────────────────────────────────────────────────────────
chk "pilih gentelella (pribadi) → 302" "$([ "$(pilih gentelella me)" = "302" ] && echo 1 || echo 0)"
G=$(curl -s -b "$CJ" "$BASE/admin/")
chk "Gentelella: data-shell + sidebar dirender server" "$(echo "$G" | grep -q 'data-shell="admin"' && echo "$G" | grep -q 'class="sidebar"' && echo "$G" | grep -q 'class="nav-tree' && echo 1 || echo 0)"
chk "Gentelella: service worker mati (data-sw=off)" "$(echo "$G" | grep -q 'data-sw="off"' && echo 1 || echo 0)"
chk "Gentelella: urutan CSS gentelella → admin-content → bridge + JS modul" "$(before "$G" 'gentelella/gentelella.css' 'assets/css/admin-content.css' && before "$G" 'assets/css/admin-content.css' 'themes/gentelella/bridge.css' && echo "$G" | grep -q 'main-v4-Db97wKXf.js' && echo 1 || echo 0)"
chk "Gentelella: JSON island berisi menu mhutu (aman dari </script>)" "$(echo "$G" | grep -q 'id="gentelella-shell-config"' && echo "$G" | grep -q '"href":"/admin/komisi/tier"' && [ "$(grep 'gentelella-shell-config' <<<"$G" | grep -o '</script>' | wc -l)" -eq 1 ] && echo 1 || echo 0)"
chk "Gentelella: toggle tema + palet perintah + perekat" "$(echo "$G" | grep -q 'class="tb-btn theme-toggle"' && echo "$G" | grep -q 'class="search-box"' && echo "$G" | grep -q 'themes/gentelella/theme.js' && echo 1 || echo 0)"
K2=$(curl -s -b "$CJ" "$BASE/admin/komisi/tier")
chk "Gentelella: /komisi/tier nav-sublink aktif & grup terbuka" "$(echo "$K2" | grep -q 'class="nav-sublink active" href="/admin/komisi/tier"' && echo "$K2" | grep -q 'nav-tree open has-active' && echo 1 || echo 0)"
E=$(curl -s -b "$CJ" "$BASE/admin/invoice/2/edit")
chk "Gentelella: tabel line-row tetap baris tabel (aturan netral di bridge)" "$(echo "$E" | grep -q '<tr class="line-row">' && curl -s "$BASE/themes/gentelella/bridge.css" | grep -q 'tr.line-row' && echo 1 || echo 0)"
GL=$(curl -s -b "$CJ" "$BASE/admin/login")
chk "Gentelella: login mandiri (auth) tanpa shell JS" "$(echo "$GL" | grep -q 'class="content"' && ! echo "$GL" | grep -q 'main-v4-Db97wKXf.js' && echo 1 || echo 0)"

# ── Validasi & izin ───────────────────────────────────────────────────────
chk "tema asing ditolak (422)" "$([ "$(pilih tidak-ada me)" = "422" ] && echo 1 || echo 0)"
chk "?theme= jalur asing diabaikan (tetap gentelella)" "$(curl -s -b "$CJ" "$BASE/admin/?theme=..%2Fconfig" | grep -q 'data-shell="admin"' && echo 1 || echo 0)"
chk "?theme=mhutu kembali ke tema bawaan" "$(curl -s -b "$CJ" "$BASE/admin/?theme=mhutu" | grep -q 'class="shell"' && echo 1 || echo 0)"
chk "login FINANCE" "$([ "$(login "$CJ2" staf@mhutu.test)" = "302" ] && echo 1 || echo 0)"
T2=$(curl -s -b "$CJ2" "$BASE/admin/tema")
chk "FINANCE: opsi default disembunyikan" "$( ! echo "$T2" | grep -q 'value="all"' && echo 1 || echo 0)"
CS="$CJ"; CJ="$CJ2"
chk "FINANCE: set default untuk semua ditolak (403)" "$([ "$(pilih adminlte all)" = "403" ] && echo 1 || echo 0)"
CJ="$CS"
chk "default sistem belum berubah (masih tema bawaan)" "$(curl -s -b "$CJ2" "$BASE/admin/" | grep -q 'class="shell"' && echo 1 || echo 0)"
chk "DIREKTUR: set default adminlte → 302" "$([ "$(pilih adminlte all)" = "302" ] && echo 1 || echo 0)"
rm -f "$CJ2"; login "$CJ2" staf@mhutu.test >/dev/null
chk "sesi BARU otomatis memakai default baru (AdminLTE)" "$(curl -s -b "$CJ2" "$BASE/admin/" | grep -q 'class="app-wrapper"' && echo 1 || echo 0)"
chk "reset default ke mhutu → 302" "$([ "$(pilih mhutu all)" = "302" ] && echo 1 || echo 0)"
T3=$(curl -s -b "$CJ" "$BASE/admin/tema")
chk "audit tema tercatat (rantai tetap utuh)" "$(curl -s -b "$CJ" "$BASE/admin/" | grep -q 'RANTAI HASH UTUH' && curl -s -b "$CJ" "$BASE/admin/audit" | grep -q 'THEME_DEFAULT' && echo 1 || echo 0)"

# ── Fallback: tema hilang/rusak tidak pernah membuat panel blank ──────────
D2=$(curl -s -b "$CJ" "$BASE/admin/?theme=gentelella")
chk "pratinjau ?theme=gentelella langsung aktif" "$(echo "$D2" | grep -q 'data-shell="admin"' && echo 1 || echo 0)"

# ── Keluar sesi: membuka tautan (GET) tidak mengakhiri sesi; hanya POST + token CSRF ──
for T in adminlte gentelella; do
  X=$(curl -s -b "$CJ" -c "$CJ" "$BASE/admin/?theme=$T")
  chk "$T: shell memuat form keluar POST + token" "$(echo "$X" | grep "method=\"post\" action=\"/admin/logout\"" | grep -q "name=\"_csrf\"" && echo 1 || echo 0)"
done
chk "Gentelella: meta csrf-token (dibaca bundle → kolom _token)" "$(curl -s -b "$CJ" "$BASE/admin/?theme=gentelella" | grep -q "name=\"csrf-token\" content=\"[0-9a-f]\{64\}\"" && echo 1 || echo 0)"
D0=$(curl -s -b "$CJ" -c "$CJ" "$BASE/admin/?theme=mhutu")
chk "tema bawaan: tombol keluar = form POST + token" "$(echo "$D0" | grep "class=\"side-out-form\"" | grep -q "name=\"_csrf\"" && echo 1 || echo 0)"
TOK=$(echo "$D0" | grep -o "name=\"_csrf\" value=\"[^\"]*\"" | head -1 | sed "s/.*value=\"//;s/\"$//")
G=$(curl -s -b "$CJ" -o /tmp/mhutu-logout.html -w "%{http_code}" "$BASE/admin/logout")
chk "GET /admin/logout → halaman konfirmasi (200)" "$([ "$G" = "200" ] && echo 1 || echo 0)"
chk "konfirmasi keluar: form POST + token CSRF" "$(grep -q "method=\"post\" action=\"/admin/logout\"" /tmp/mhutu-logout.html && grep -q "name=\"_csrf\"" /tmp/mhutu-logout.html && echo 1 || echo 0)"
chk "sesi tetap hidup setelah GET logout" "$([ "$(curl -s -b "$CJ" -o /dev/null -w "%{http_code}" "$BASE/admin/")" = "200" ] && echo 1 || echo 0)"
chk "POST tanpa token → 419" "$([ "$(curl -s -b "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/logout")" = "419" ] && echo 1 || echo 0)"
chk "sesi tetap hidup setelah POST tanpa token" "$([ "$(curl -s -b "$CJ" -o /dev/null -w "%{http_code}" "$BASE/admin/")" = "200" ] && echo 1 || echo 0)"
P1=$(curl -s -b "$CJ" -o /dev/null -w "%{http_code} %{redirect_url}" -X POST --data-urlencode "_csrf=$TOK" "$BASE/admin/logout")
chk "POST + token → 302 ke /admin/login" "$([ "$P1" = "302 $BASE/admin/login" ] && echo 1 || echo 0)"
chk "sesi benar-benar mati setelah keluar" "$([ "$(curl -s -b "$CJ" -o /dev/null -w "%{http_code}" "$BASE/admin/")" = "302" ] && echo 1 || echo 0)"
chk "belum login: GET logout diarahkan ke login (302)" "$([ "$(curl -s -o /dev/null -w "%{http_code}" "$BASE/admin/logout")" = "302" ] && echo 1 || echo 0)"
# alias _token: bundle Gentelella membuat form keluar dari <meta name="csrf-token">
login "$CJ2" admin@mhutu.test >/dev/null
TOK2=$(curl -s -b "$CJ2" -c "$CJ2" "$BASE/admin/?theme=gentelella" | grep -o "name=\"csrf-token\" content=\"[^\"]*\"" | sed "s/.*content=\"//;s/\"$//")
chk "POST + alias _token (Gentelella) → keluar (302)" "$([ "$(curl -s -b "$CJ2" -o /dev/null -w "%{http_code}" -X POST --data-urlencode "_token=$TOK2" "$BASE/admin/logout")" = "302" ] && echo 1 || echo 0)"
rm -f "$CJ2" /tmp/mhutu-logout.html

# ── Tanggal Hijriah (v3.5.0): server menaruh tanggal ISO, teks diisi browser (tanpa pustaka) ──
# Pengisian di browser sungguhan diperiksa tests/browser-hijri-check.sh (butuh Chrome; bukan CI).
login "$CJ" admin@mhutu.test >/dev/null
J=$(curl -s -w '\n%{http_code} %{content_type}' "$BASE/assets/js/hijri.js")
chk "aset hijri.js: 200 application/javascript" "$(tail -1 <<<"$J" | grep -q '^200 application/javascript$' && echo 1 || echo 0)"
chk "hijri.js: kalender Umm al-Qura lewat Intl + deteksi dukungan" "$(grep -q "islamic-umalqura-nu-latn" <<<"$J" && grep -q "resolvedOptions().calendar" <<<"$J" && echo 1 || echo 0)"
chk "hijri.js: tanpa jaringan/pustaka eksternal (tak ada fetch/import/URL)" "$(grep -qiE "fetch\(|[^a-z]import |https?://" <<<"$J" && echo 0 || echo 1)"
H=$(curl -s -b "$CJ" "$BASE/admin/keberangkatan")
chk "keberangkatan: penanda berangkat seed DEP-HJK40-0303 (2 Mei 2027)" "$(echo "$H" | grep -q 'data-hijri="2027-05-02"' && echo 1 || echo 0)"
chk "keberangkatan: penanda kembali seed DEP-HJK40-0303 (11 Juni 2027)" "$(echo "$H" | grep -q 'data-hijri="2027-06-11"' && echo 1 || echo 0)"
chk "keberangkatan: 8 penanda (2 × 4 seed) tepat setelah tanggal Masehi di <td class=\"nw\">" "$([ "$(echo "$H" | grep -o 'data-hijri=' | wc -l)" = "8" ] && [ "$(echo "$H" | grep -o '<td class="nw">[^<]*<small class="hijri"' | wc -l)" = "8" ] && echo 1 || echo 0)"
chk "keberangkatan: penanda kosong dari server (teks diisi browser), pemisah kosong di tabel" "$([ "$(echo "$H" | grep -o 'data-prefix=""' | wc -l)" = "8" ] && [ "$(echo "$H" | grep -o 'Kemenag"></small>' | wc -l)" = "8" ] && echo 1 || echo 0)"
M=$(curl -s -b "$CJ" "$BASE/admin/operasional/manifest/1")
chk "manifest kloter: pemisah ' · ' untuk berangkat & kembali (2 penanda)" "$([ "$(echo "$M" | grep -o 'data-prefix=" · "' | wc -l)" = "2" ] && echo 1 || echo 0)"
for t in mhutu adminlte gentelella; do
  chk "shell $t memuat hijri.js (defer)" "$(curl -s -b "$CJ" "$BASE/admin/?theme=$t" | grep -q '<script src="/assets/js/hijri.js?v=[^"]*" defer></script>' && echo 1 || echo 0)"
done
P=$(curl -s "$BASE/paket")
chk "situs publik memuat hijri.js (layout)" "$(echo "$P" | grep -q '<script src="/assets/js/hijri.js?v=[^"]*" defer></script>' && echo 1 || echo 0)"
PD=$(curl -s "$BASE/paket/umroh-9-hari-comfort")
chk "paket-detail: penanda di kartu keberangkatan (1 Feb 2027, pemisah spasi)" "$(echo "$PD" | grep -q 'data-hijri="2027-02-01" data-prefix=" "' && echo 1 || echo 0)"

# ── Grafik dashboard (v3.5.0): Apache ECharts di-vendor, pemuatan bertahap ──────────
# Penggambaran di browser sungguhan (3 tema terang/gelap, ponsel, fallback) diperiksa
# tests/browser-charts-check.sh (Chrome; bukan CI). Di sini: aset, markup, data, batas muatan.
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
chk "aset grafik: echarts.min.js (200, JS)" "$(curl -s -o /dev/null -w '%{http_code} %{content_type}' "$BASE/assets/vendor/echarts/echarts.min.js" | grep -q '^200 application/javascript$' && echo 1 || echo 0)"
chk "aset grafik: charts.js (200, JS)" "$(curl -s -o /dev/null -w '%{http_code} %{content_type}' "$BASE/assets/js/charts.js" | grep -q '^200 application/javascript$' && echo 1 || echo 0)"
chk "vendor ECharts terlacak git + LICENSE + NOTICE ada" "$([ "$(git -C "$ROOT" ls-files --cached --others --exclude-standard -- assets/vendor | wc -l)" -ge 5 ] && [ -f "$ROOT/assets/vendor/echarts/NOTICE" ] && [ -f "$ROOT/assets/vendor/echarts/LICENSE" ] && echo 1 || echo 0)"
D=$(curl -s -b "$CJ" "$BASE/admin/?theme=mhutu")
chk "dashboard: 2 kanvas grafik (data-mhutu-chart) + 2 pulau JSON" "$(echo "$D" | grep -q 'data-mhutu-chart="trend" data-mhutu-chart-src="chart-trend"' && echo "$D" | grep -q 'data-mhutu-chart="donut" data-mhutu-chart-src="chart-status"' && [ "$(echo "$D" | grep -c '<script type="application/json" id="chart-')" = "2" ] && echo 1 || echo 0)"
chk "dashboard: fallback SVG + 2 tabel data tetap ada (tanpa JS tetap terbaca)" "$([ "$(echo "$D" | grep -c 'class="chart-fallback"')" = "2" ] && echo "$D" | grep -q 'class="chart-svg"' && [ "$(echo "$D" | grep -c '<details class="chart-data">')" = "2" ] && echo 1 || echo 0)"
chk "dashboard: ECharts lalu charts.js dimuat (defer, urutan benar)" "$(echo "$D" | grep -q '<script src="/assets/vendor/echarts/echarts.min.js?v=6.1.0" defer></script>' && echo "$D" | grep -q '<script src="/assets/js/charts.js?v=[^"]*" defer></script>' && [ "$(echo "$D" | grep -bo 'assets/vendor/echarts/echarts.min.js' | head -1 | cut -d: -f1)" -lt "$(echo "$D" | grep -bo 'assets/js/charts.js' | head -1 | cut -d: -f1)" ] && echo 1 || echo 0)"
chk "dashboard: data tren (2 deret) + donat status" "$([ "$(echo "$D" | grep -o '"type":"trend"' | wc -l)" = "1" ] && [ "$(echo "$D" | grep -o '"name":"Nilai booking"\|"name":"Pembayaran diterima"' | wc -l)" = "2" ] && echo "$D" | grep -q '"type":"donut"' && echo 1 || echo 0)"
chk "dashboard: atribut [data-chart] (dipakai bundel Gentelella utk auto-init) TIDAK dipakai MHUTU" "$(! echo "$D" | grep -q ' data-chart=' && echo 1 || echo 0)"
chk "ECharts & charts.js hanya dimuat di dashboard" "$(! curl -s -b "$CJ" "$BASE/admin/jamaah?theme=adminlte" | grep -q 'assets/vendor/echarts\|assets/js/charts.js' && echo 1 || echo 0)"
for t in mhutu adminlte gentelella; do
  chk "dashboard $t: kanvas + pulau JSON hadir" "$(curl -s -b "$CJ" "$BASE/admin/?theme=$t" | grep -q 'data-mhutu-chart="trend"' && echo 1 || echo 0)"
done

# ── Tabel & kotak pilih (v3.6.0): DataTables + Tom Select di-vendor, pemuatan bertahap ──────────
# Perilaku di browser (urut, cari, pilih; 3 tema terang/gelap + ponsel) diperiksa
# tests/browser-ui-check.sh (Chrome; bukan CI). Di sini: aset, penanda, batas muatan per halaman,
# dan tabel/select tetap HTML biasa (tanpa JS tetap terbaca/berfungsi).
ctu() { curl -s -o /dev/null -w '%{http_code} %{content_type}' "$BASE$1"; }
chk "aset tabel: dataTables.min.js + integrasi gaya (200, JS)" "$(ctu /assets/vendor/datatables/dataTables.min.js | grep -q '^200 application/javascript$' && ctu /assets/vendor/datatables/dataTables.dataTables.min.js | grep -q '^200 application/javascript$' && echo 1 || echo 0)"
chk "aset tabel: dataTables.dataTables.min.css (200, CSS)" "$(ctu /assets/vendor/datatables/dataTables.dataTables.min.css | grep -q '^200 text/css' && echo 1 || echo 0)"
chk "aset pilih: tom-select.base.min.js (200, JS) + tom-select.default.min.css (200, CSS)" "$(ctu /assets/vendor/tom-select/tom-select.base.min.js | grep -q '^200 application/javascript$' && ctu /assets/vendor/tom-select/tom-select.default.min.css | grep -q '^200 text/css' && echo 1 || echo 0)"
chk "aset tabel/pilih: tables.js + selects.js (200, JS)" "$(ctu /assets/js/tables.js | grep -q '^200 application/javascript$' && ctu /assets/js/selects.js | grep -q '^200 application/javascript$' && echo 1 || echo 0)"
chk "vendor DataTables + Tom Select terlacak git + lisensi (MIT License.txt, Apache-2.0 LICENSE)" "$([ "$(git -C "$ROOT" ls-files --cached --others --exclude-standard -- assets/vendor/datatables assets/vendor/tom-select | wc -l)" -ge 12 ] && [ -f "$ROOT/assets/vendor/datatables/License.txt" ] && [ -f "$ROOT/assets/vendor/tom-select/LICENSE" ] && [ -f "$ROOT/assets/vendor/tom-select/tom-select.default.min.css" ] && echo 1 || echo 0)"
A=$(curl -s -b "$CJ" "$BASE/admin/audit?theme=mhutu")
chk "audit: tabel bertanda data-mhutu-table (urut + cari) pada <table class=\"tbl\">" "$(echo "$A" | grep -q '<table class="tbl" data-mhutu-table>' && echo 1 || echo 0)"
chk "audit: DataTables (CSS, mesin, integrasi) + tables.js dimuat — semua defer, Tom Select TIDAK" "$(echo "$A" | grep -q '<link rel="stylesheet" href="/assets/vendor/datatables/dataTables.dataTables.min.css?v=3.1.8">' && echo "$A" | grep -q '<script src="/assets/vendor/datatables/dataTables.min.js?v=3.1.8" defer></script><script src="/assets/vendor/datatables/dataTables.dataTables.min.js?v=3.1.8" defer></script><script src="/assets/js/tables.js?v=[^"]*" defer></script>' && ! echo "$A" | grep -q 'tom-select\|selects.js' && echo 1 || echo 0)"
off() { echo "$A" | grep -bo "$1" | head -1 | cut -d: -f1; }   # posisi byte (bukan nomor baris: <head> bisa satu baris panjang)
chk "audit: aset pustaka tiba SEBELUM admin-content.css (penyetelan token tema menang)" "$([ "$(off 'dataTables.dataTables.min.css')" -lt "$(off 'assets/css/admin-content.css')" ] && echo 1 || echo 0)"
chk "audit: baris data tetap <td>/<th> HTML biasa di sumber (tanpa JS tetap terbaca)" "$([ "$(echo "$A" | grep -c '<tr><th>#</th>')" = "1" ] && [ "$(echo "$A" | grep -c '<td class="mono">')" -ge 1 ] && echo 1 || echo 0)"
J=$(curl -s -b "$CJ" "$BASE/admin/jamaah?theme=mhutu")
chk "jamaah: mode \"urut\" (pencarian milik server — tak ada kotak cari ganda)" "$(echo "$J" | grep -q '<table class="tbl" data-mhutu-table="urut">' && echo 1 || echo 0)"
chk "jamaah: formulir cari server tetap ada + aset tabel dimuat" "$(echo "$J" | grep -q 'name="q"' && echo "$J" | grep -q 'assets/js/tables.js' && echo 1 || echo 0)"
chk "dashboard (tanpa penanda): tidak memuat DataTables/Tom Select sama sekali" "$(! curl -s -b "$CJ" "$BASE/admin/?theme=mhutu" | grep -q 'assets/vendor/datatables\|assets/vendor/tom-select\|assets/js/tables.js\|assets/js/selects.js' && echo 1 || echo 0)"
for t in adminlte gentelella; do
  chk "shell $t: halaman audit memuat aset tabel di <head> + jurnal baru memuat aset pilih" "$(curl -s -b "$CJ" "$BASE/admin/audit?theme=$t" | grep -q 'assets/vendor/datatables/dataTables.min.js?v=3.1.8" defer' && curl -s -b "$CJ" "$BASE/admin/jurnal/new?theme=$t" | grep -q 'assets/vendor/tom-select/tom-select.base.min.js?v=2.7.0" defer' && echo 1 || echo 0)"
done
F=$(curl -s -b "$CJ" "$BASE/admin/jurnal/new?theme=mhutu")
chk "jurnal baru: 4 select akun bertanda data-mhutu-select; Tom Select + selects.js dimuat (defer)" "$([ "$(echo "$F" | grep -o 'data-mhutu-select>' | wc -l)" = "4" ] && echo "$F" | grep -q '<link rel="stylesheet" href="/assets/vendor/tom-select/tom-select.default.min.css?v=2.7.0"><script src="/assets/vendor/tom-select/tom-select.base.min.js?v=2.7.0" defer></script><script src="/assets/js/selects.js?v=[^"]*" defer></script>' && echo 1 || echo 0)"
chk "jurnal baru: <select name=\"accountCode[]\"> asli tetap ada (tanpa JS tetap berfungsi), DataTables TIDAK dimuat" "$([ "$(echo "$F" | grep -c '<select name="accountCode\[\]" data-mhutu-select>')" = "4" ] && ! echo "$F" | grep -q 'datatables\|tables.js' && echo 1 || echo 0)"
chk "gaya tema: admin-content.css menyetel token DataTables (.dt-container) & menimpa warna Tom Select" "$(grep -q '^\.dt-container {' "$ROOT/assets/css/admin-content.css" && grep -q '^\.ts-control, \.ts-control input, \.ts-dropdown { color: var(--ink)' "$ROOT/assets/css/admin-content.css" && echo 1 || echo 0)"
chk "teks antarmuka bahasa Indonesia (tables.js: cari/info/aria; selects.js: tanpa hasil)" "$(grep -q "Cari di tabel ini" "$ROOT/assets/js/tables.js" && grep -q "aktifkan untuk mengurutkan" "$ROOT/assets/js/tables.js" && grep -q "Tidak ada yang cocok" "$ROOT/assets/js/selects.js" && echo 1 || echo 0)"

echo "================================"
echo "HASIL: $PASS PASS, $FAIL FAIL"
exit $FAIL
