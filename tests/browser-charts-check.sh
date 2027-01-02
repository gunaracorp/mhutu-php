#!/usr/bin/env bash
# browser-charts-check.sh — verifikasi di BROWSER grafik dashboard (ECharts di-vendor): kanvas
# tergambar, fallback SVG disembunyikan, mengikuti tema terang/gelap, tanpa error konsol, per tema
# + ponsel. BUTUH agent-browser (Chrome) — tidak dijalankan di CI; uji server-side ada di
# tests/test-themes-e2e.sh (bagian "Grafik dashboard").
# Pakai: bash tests/browser-charts-check.sh <outdir> [base]
# Prasyarat: server uji hidup (php -S 127.0.0.1:8077), DB demo (php tests/setup-demo.php --force).
set -u
OUT="${1:-/tmp/render}"; BASE="${2:-http://127.0.0.1:8077}"; S="charts-check"
mkdir -p "$OUT"
ab() { agent-browser --session "$S" "$@"; }
# ringkas: jumlah kanvas tergambar, fallback tersembunyi, teks warna kanvas vs latar
READ='(function(){var c=document.querySelectorAll(".chart-canvas"),f=document.querySelectorAll(".chart-wrap.is-chart .chart-fallback"),r=document.documentElement,m=r.getAttribute("data-bs-theme")||r.getAttribute("data-theme")||"";var ok=0,cs=getComputedStyle(document.querySelector(".content")||r);for(var i=0;i<c.length;i++){if(!c[i].hidden&&c[i].querySelector("canvas")&&c[i].querySelector("canvas").width>0)ok++}return "kanvas="+ok+"/"+c.length+" fallback-tersembunyi="+f.length+" tema="+(m||"terang")+" teks="+cs.color+" latar="+cs.backgroundColor})()'

ab set viewport 1440 900 >/dev/null 2>&1
ab cookies clear >/dev/null 2>&1; ab storage local clear >/dev/null 2>&1
ab open "$BASE/admin/login?theme=mhutu" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 500 >/dev/null 2>&1
ab find label "Email" fill "admin@mhutu.test" >/dev/null 2>&1
ab find label "Kata sandi" fill "SandiUji-2026!" >/dev/null 2>&1
ab find role button click --name "MASUK" >/dev/null 2>&1
ab wait --load networkidle >/dev/null 2>&1; ab wait 600 >/dev/null 2>&1
echo "URL setelah login: $(ab get url 2>/dev/null)"
ab state save "$OUT/charts-auth.json" >/dev/null 2>&1

for T in mhutu adminlte gentelella; do
  for MODE in terang gelap; do
    [ "$T" = "mhutu" ] && [ "$MODE" = "gelap" ] && continue
    ab storage local clear >/dev/null 2>&1
    if [ "$MODE" = "gelap" ]; then ab storage local set theme dark >/dev/null 2>&1; ab storage local set lte-theme dark >/dev/null 2>&1; fi
    ab errors --clear >/dev/null 2>&1
    ab open "$BASE/admin/?theme=$T" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 1200 >/dev/null 2>&1
    echo "== $T/$MODE → $(ab get url 2>/dev/null | sed "s#$BASE##")"
    ab eval "$READ" 2>&1 | cut -c1-200
    ERR=$(ab errors 2>&1 | head -3); [ -n "$ERR" ] && echo "   ERROR KONSOL: $ERR" || echo "   konsol: bersih"
    ab eval "document.querySelectorAll('.chart-wrap')[0]?.scrollIntoView(); 'ok'" >/dev/null 2>&1; ab wait 400 >/dev/null 2>&1
    ab screenshot "$OUT/charts-$T-$MODE.png" >/dev/null 2>&1
  done
done
echo "== error konsol halaman terakhir"; ab errors 2>&1 | head -5
echo "== ponsel (390px) tema bawaan"
ab storage local clear >/dev/null 2>&1; ab set viewport 390 844 >/dev/null 2>&1
ab open "$BASE/admin/?theme=mhutu" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 1200 >/dev/null 2>&1
ab eval "$READ" 2>&1 | cut -c1-200
ab eval "document.querySelectorAll('.chart-wrap')[0]?.scrollIntoView(); 'ok'" >/dev/null 2>&1; ab wait 400 >/dev/null 2>&1
ab screenshot "$OUT/charts-mobile.png" >/dev/null 2>&1
echo "== tanpa ECharts (skrip vendor diblokir): fallback SVG tetap tampil"
ab set viewport 1440 900 >/dev/null 2>&1
ab network route "**/assets/vendor/echarts/echarts.min.js*" --abort >/dev/null 2>&1
ab open "$BASE/admin/?theme=mhutu" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 800 >/dev/null 2>&1
ab eval "JSON.stringify({kanvasTerlihat:[...document.querySelectorAll('.chart-canvas')].filter(c=>!c.hidden).length, svgFallback:!document.querySelector('.chart-fallback')?.closest('.chart-wrap')?.classList.contains('is-chart'), tabel:[...document.querySelectorAll('details.chart-data')].length})" 2>&1 | cut -c1-200
ab network unroute "**/assets/vendor/echarts/echarts.min.js*" >/dev/null 2>&1
ab close >/dev/null 2>&1
