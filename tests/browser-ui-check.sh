#!/usr/bin/env bash
# browser-ui-check.sh — verifikasi di BROWSER: tabel daftar (DataTables) bisa diurutkan & dicari,
# kotak pilih (Tom Select) bisa dicari dan tetap menulis nilai terpilih ke <select> asli; per tema
# terang/gelap. BUTUH agent-browser (Chrome) — tidak dijalankan di CI; uji server-side ada di
# tests/test-themes-e2e.sh (bagian "Tabel & kotak pilih").
# Pakai: bash tests/browser-ui-check.sh <outdir> [base]
# Prasyarat: server uji hidup (php -S 127.0.0.1:8077), DB demo (php tests/setup-demo.php --force).
set -u
OUT="${1:-/tmp/render}"; BASE="${2:-http://127.0.0.1:8077}"; S="ui-check"
mkdir -p "$OUT"
ab() { agent-browser --session "$S" "$@"; }
# potongan JS disimpan dalam variabel (heredoc tanpa interpolasi) supaya tak ada masalah penyingkat shell
TBL=$(cat <<'JS'
(function(){
  var t=document.querySelector('table[data-mhutu-table]'); if(!t) return 'tabel: tak ada';
  var c=t.closest('.dt-container'); var info=c?c.querySelector('.dt-info'):null;
  var rows=[...t.querySelectorAll('tbody tr')];
  var kosong=rows.length===1 && /DataTables_empty|dt-empty/.test(rows[0].className+rows[0].firstElementChild.className);
  return 'dt='+(c?1:0)+' kepala='+t.querySelectorAll('thead th').length+' baris='+(kosong?0:rows.length)
    +' cari='+(c&&c.querySelector('.dt-search input')?1:0)+' info="'+(info?info.textContent.trim():'')+'"'
    +' kolom1='+(t.querySelector('thead th')||{className:''}).className;
})()
JS
)
# urutkan kolom "#" (nomor urut — selalu berbeda per baris). DataTables 3 menggambar ulang baris secara
# TERTUNDA setelah klik (bukan sinkron) → tiap langkah dibaca terpisah setelah jeda.
SORT0=$(cat <<'JS'
(function(){
  var t=document.querySelector('table[data-mhutu-table]'); window.__uiApi=DataTable(t); window.__uiTh=t.querySelector('thead th');
  window.__uiF=function(){return (t.querySelector('tbody tr td')||{textContent:''}).textContent.trim();};
  if(window.__uiTh.textContent.trim()!=='#') return 'kolom # tak ada';
  window.__uiAwal=window.__uiF(); window.__uiTh.click();
  return 'awal="'+window.__uiAwal+'" klik1='+JSON.stringify(window.__uiApi.order());
})()
JS
)
SORT1=$(cat <<'JS'
(function(){ var f=window.__uiF(); window.__uiAsc=f; var kelas=window.__uiTh.querySelector('.dt-column-order').className; window.__uiTh.click(); return 'asc="'+f+'" (tanda '+kelas+') klik2='+JSON.stringify(window.__uiApi.order()); })()
JS
)
SORT2=$(cat <<'JS'
(function(){ var f=window.__uiF(); window.__uiTh.click(); return 'desc="'+f+'" beda='+(f!==window.__uiAsc?'ya':'TIDAK')+' klik3='+JSON.stringify(window.__uiApi.order())+' (hapus urutan)'; })()
JS
)
SORT3=$(cat <<'JS'
(function(){ var f=window.__uiF(); return 'kembali="'+f+'" sama-dengan-awal='+(f===window.__uiAwal?'ya':'TIDAK')+' label-aria="'+window.__uiTh.querySelector('.dt-column-order').getAttribute('aria-label')+'"'; })()
JS
)
CARI=$(cat <<'JS'
(function(){
  var t=document.querySelector('table[data-mhutu-table]'); var c=t.closest('.dt-container');
  var inp=c.querySelector('.dt-search input'); var info=c.querySelector('.dt-info');
  window.__uiN0=t.querySelectorAll('tbody tr').length;
  inp.value='zzzz-tak-ada'; inp.dispatchEvent(new Event('input',{bubbles:true}));
  return 'mulai dari '+window.__uiN0+' baris';
})()
JS
)
CARI_BACA=$(cat <<'JS'
(function(){
  var t=document.querySelector('table[data-mhutu-table]'); var c=t.closest('.dt-container');
  var inp=c.querySelector('.dt-search input');
  var rows=[...t.querySelectorAll('tbody tr')]; var teks=rows.map(function(r){return r.textContent.trim();}).join(' | ');
  var hasil='cari "zzzz": '+rows.length+' baris, info="'+c.querySelector('.dt-info').textContent.trim()+'", pesan-kosong='+(/Tidak ada baris yang cocok/.test(teks)?'ya':'tidak');
  inp.value=''; inp.dispatchEvent(new Event('input',{bubbles:true}));
  return hasil;
})()
JS
)
CARI_KEMBALI=$(cat <<'JS'
(function(){
  var t=document.querySelector('table[data-mhutu-table]');
  return 'kembali='+t.querySelectorAll('tbody tr').length+' (awal '+window.__uiN0+')';
})()
JS
)
SEL_BUKA=$(cat <<'JS'
(function(){
  var s=document.querySelectorAll('select[data-mhutu-select]'); var w=document.querySelectorAll('.ts-wrapper');
  if(!s.length) return 'select: tak ada';
  var sel=s[0], wr=w[0]; var inp=wr.querySelector('.ts-control input');
  var opt=[...sel.options].find(function(o){return o.value;});
  window.__uiOpt=opt; window.__uiVal0=sel.value;
  inp.focus();
  var ketik=opt.textContent.trim().slice(0,5); inp.value=ketik;
  inp.dispatchEvent(new Event('input',{bubbles:true})); inp.dispatchEvent(new Event('keyup',{bubbles:true}));
  return 'select='+s.length+' terpasang='+w.length+' ketik="'+ketik+'" nilai-awal='+JSON.stringify(sel.value);
})()
JS
)
SEL_PILIH=$(cat <<'JS'
(function(){
  var opt=window.__uiOpt; var wr=document.querySelector('.ts-wrapper'); var sel=document.querySelector('select[data-mhutu-select]');
  var opsi=[...wr.querySelectorAll('.ts-dropdown .option')].filter(function(x){return x.style.display!=='none';});
  var target=opsi.find(function(x){return x.textContent.trim()===opt.textContent.trim();})||opsi[0];
  target.dispatchEvent(new MouseEvent('click',{bubbles:true}));
  return 'opsi-tampil='+opsi.length+' pilih="'+target.textContent.trim().slice(0,30)+'" → select.value='+JSON.stringify(sel.value)
    +' cocok='+(sel.value===opt.value?'ya':'TIDAK')+' (awal '+JSON.stringify(window.__uiVal0)+')';
})()
JS
)

ab set viewport 1440 900 >/dev/null 2>&1
ab cookies clear >/dev/null 2>&1; ab storage local clear >/dev/null 2>&1
ab open "$BASE/admin/login?theme=mhutu" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 500 >/dev/null 2>&1
ab find label "Email" fill "admin@mhutu.test" >/dev/null 2>&1
ab find label "Kata sandi" fill "SandiUji-2026!" >/dev/null 2>&1
ab find role button click --name "MASUK" >/dev/null 2>&1
ab wait --load networkidle >/dev/null 2>&1; ab wait 600 >/dev/null 2>&1
# Dua kegagalan login dari sesi lain → 2 baris audit (LOGIN_GAGAL) dengan nomor urut berbeda, supaya daftar
# audit punya ≥3 baris dan pengurutan naik/turun benar-benar teruji (DB demo baru hanya punya 1–2 baris).
for i in 1 2; do
  rm -f /tmp/mhutu-ui-gagal.txt
  t=$(curl -s -c /tmp/mhutu-ui-gagal.txt "$BASE/admin/login" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
  curl -s -b /tmp/mhutu-ui-gagal.txt -o /dev/null -X POST "$BASE/admin/login" --data-urlencode "_csrf=$t" --data-urlencode "email=admin@mhutu.test" --data-urlencode "pass=Salah-Uji-2026!"
done
rm -f /tmp/mhutu-ui-gagal.txt

for T in mhutu adminlte gentelella; do
  for MODE in terang gelap; do
    [ "$T" = "mhutu" ] && [ "$MODE" = "gelap" ] && continue
    ab storage local clear >/dev/null 2>&1
    if [ "$MODE" = "gelap" ]; then ab storage local set theme dark >/dev/null 2>&1; ab storage local set lte-theme dark >/dev/null 2>&1; fi
    ab errors --clear >/dev/null 2>&1
    ab open "$BASE/admin/audit?theme=$T" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 1200 >/dev/null 2>&1
    echo "== $T/$MODE /admin/audit"
    ab eval "$TBL" 2>&1 | cut -c1-240
    ab eval "$SORT0" 2>&1 | cut -c1-160; ab wait 450 >/dev/null 2>&1
    ab eval "$SORT1" 2>&1 | cut -c1-160
    ab eval "$SORT2" 2>&1 | cut -c1-160; ab wait 450 >/dev/null 2>&1
    ab eval "$SORT3" 2>&1 | cut -c1-160
    ab eval "$CARI" >/dev/null 2>&1; ab wait 700 >/dev/null 2>&1; ab eval "$CARI_BACA" 2>&1 | cut -c1-200
    ab wait 700 >/dev/null 2>&1; ab eval "$CARI_KEMBALI" 2>&1 | cut -c1-120
    ERR=$(ab errors 2>&1 | head -3); [ -n "$ERR" ] && echo "   ERROR KONSOL: $ERR" || echo "   konsol: bersih"
    ab screenshot "$OUT/ui-$T-$MODE.png" >/dev/null 2>&1
    # kotak pilih: formulir jurnal (select akun) — buka, ketik sebagian, pilih → select asli ikut berubah
    ab errors --clear >/dev/null 2>&1
    ab open "$BASE/admin/jurnal/new?theme=$T" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 1000 >/dev/null 2>&1
    ab eval "$SEL_BUKA" 2>&1 | cut -c1-200
    ab wait 500 >/dev/null 2>&1; ab eval "$SEL_PILIH" 2>&1 | cut -c1-220
    ERR=$(ab errors 2>&1 | head -3); [ -n "$ERR" ] && echo "   ERROR KONSOL: $ERR" || echo "   konsol: bersih"
    ab eval "document.querySelectorAll('.ts-wrapper')[0]?.scrollIntoView({block:'center'}); 'ok'" >/dev/null 2>&1; ab wait 300 >/dev/null 2>&1
    ab eval "document.querySelectorAll('.ts-control input')[0]?.focus(); 'ok'" >/dev/null 2>&1; ab wait 500 >/dev/null 2>&1
    ab screenshot "$OUT/ui-select-$T-$MODE.png" >/dev/null 2>&1
    ab eval "document.activeElement && document.activeElement.blur(); 'ok'" >/dev/null 2>&1
  done
done
# select multiple (jamaah di booking baru): buka daftar, klik 2 opsi → <select> asli & FormData ikut berubah
ab storage local clear >/dev/null 2>&1
ab open "$BASE/admin/booking/new?theme=mhutu" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 800 >/dev/null 2>&1
MULTI_BUKA=$(cat <<'JS'
(function(){
  var s=[...document.querySelectorAll('select[data-mhutu-select]')].find(function(x){return x.multiple;}); if(!s) return 'select multiple: tak ada';
  var ws=[...document.querySelectorAll('.ts-wrapper')]; window.__uiM=ws[ws.length-1]; window.__uiMs=s;
  var inp=window.__uiM.querySelector('.ts-control input'); inp.focus(); inp.dispatchEvent(new MouseEvent('click',{bubbles:true}));
  return 'daftar dibuka, terpilih awal='+s.selectedOptions.length;
})()
JS
)
MULTI_PILIH=$(cat <<'JS'
(function(){
  var s=window.__uiMs, wr=window.__uiM; var opsi=[...wr.querySelectorAll('.ts-dropdown .option')].filter(function(x){return x.style.display!=='none';});
  opsi.slice(0,2).forEach(function(o){o.dispatchEvent(new MouseEvent('click',{bubbles:true}));});
  return 'opsi='+opsi.length+' klik 2 → terpilih='+s.selectedOptions.length+' FormData='+JSON.stringify(new FormData(s.form).getAll(s.name));
})()
JS
)
echo "== booking baru: select multiple (jamaah)"
ab eval "$MULTI_BUKA" 2>&1 | cut -c1-120; ab wait 400 >/dev/null 2>&1; ab eval "$MULTI_PILIH" 2>&1 | cut -c1-160
ERR=$(ab errors 2>&1 | head -3); [ -n "$ERR" ] && echo "   ERROR KONSOL: $ERR" || echo "   konsol: bersih"
echo "== ponsel (390px) tema bawaan: tabel & select"
ab storage local clear >/dev/null 2>&1; ab set viewport 390 844 >/dev/null 2>&1
ab open "$BASE/admin/audit?theme=mhutu" >/dev/null 2>&1; ab wait --load networkidle >/dev/null 2>&1; ab wait 1000 >/dev/null 2>&1
ab eval "$TBL" 2>&1 | cut -c1-200
ab screenshot "$OUT/ui-mobile.png" >/dev/null 2>&1
ab close >/dev/null 2>&1
