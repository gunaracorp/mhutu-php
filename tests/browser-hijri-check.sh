#!/usr/bin/env bash
# browser-hijri-check.sh — verifikasi di BROWSER: teks Hijriah terisi di samping tanggal Masehi,
# per tema (terang & gelap) + ponsel. BUTUH agent-browser (Chrome) — tidak dijalankan di CI;
# pemeriksaan server-only ada di tests/test-themes-e2e.sh (bagian "Tanggal Hijriah").
# Pakai: bash tests/browser-hijri-check.sh <outdir> [base]
# Prasyarat: server uji hidup (php -S 127.0.0.1:8077), DB demo (php tests/setup-demo.php --force).
set -u
OUT="${1:-/tmp/render}"; BASE="${2:-http://127.0.0.1:8077}"; S="hijri-check"
mkdir -p "$OUT"
ab() { agent-browser --session "$S" "$@"; }
# ringkas: tema terang/gelap, jumlah penanda, jumlah terisi (harus sama), 2 teks pertama
READ='(function(){var t=document.querySelectorAll("[data-hijri]").length,f=document.querySelectorAll("[data-hijri-done]").length,x=[...document.querySelectorAll(".hijri")].slice(0,2).map(function(n){return n.textContent.replace(/\s+/g," ").trim()}),r=document.documentElement,m=r.getAttribute("data-bs-theme")||r.getAttribute("data-theme")||"terang";return "penanda="+t+" terisi="+f+(t===f?" OK":" BEDA!")+" ["+m+"] "+x.join(" | ")})()'

ab set viewport 1440 900 >/dev/null 2>&1
ab cookies clear >/dev/null 2>&1; ab storage local clear >/dev/null 2>&1
ab open "$BASE/admin/login?theme=mhutu" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 500 >/dev/null 2>&1
ab find label "Email" fill "admin@mhutu.test" >/dev/null 2>&1
ab find label "Kata sandi" fill "SandiUji-2026!" >/dev/null 2>&1
ab find role button click --name "MASUK" >/dev/null 2>&1
ab wait --load networkidle >/dev/null 2>&1; ab wait 600 >/dev/null 2>&1
echo "URL setelah login: $(ab get url 2>/dev/null)"
ab state save "$OUT/hijri-auth.json" >/dev/null 2>&1

for T in mhutu adminlte gentelella; do
  for MODE in terang gelap; do
    [ "$T" = "mhutu" ] && [ "$MODE" = "gelap" ] && continue
    ab storage local clear >/dev/null 2>&1
    if [ "$MODE" = "gelap" ]; then ab storage local set theme dark >/dev/null 2>&1; ab storage local set lte-theme dark >/dev/null 2>&1; fi
    for p in keberangkatan:/admin/keberangkatan manifest:/admin/operasional/manifest/1; do
      n="${p%%:*}"; u="${p#*:}"
      ab open "$BASE$u?theme=$T" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 500 >/dev/null 2>&1
      echo "== $T/$MODE/$n → $(ab get url 2>/dev/null | sed "s#$BASE##")"
      ab eval "$READ" 2>&1 | cut -c1-420
      ab screenshot "$OUT/hijri-$T-$MODE-$n.png" >/dev/null 2>&1
    done
  done
done
echo "== error konsol halaman terakhir"; ab errors 2>&1 | head -5
echo "== ponsel (390px) tema bawaan"
ab storage local clear >/dev/null 2>&1; ab set viewport 390 844 >/dev/null 2>&1
ab open "$BASE/admin/keberangkatan?theme=mhutu" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 500 >/dev/null 2>&1
ab eval "$READ" 2>&1 | cut -c1-420
ab screenshot "$OUT/hijri-mobile.png" >/dev/null 2>&1
ab close >/dev/null 2>&1
