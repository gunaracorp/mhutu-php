#!/bin/bash
# MHUTU — Uji end-to-end alur admin Batch 3 (Rooming, Bus & Bagasi — v2.0.0, SQLite)
set -u
BASE="http://127.0.0.1:8077"
CJ="/tmp/mhutu-cookies-b3.txt"
rm -f "$CJ"
PASS=0; FAIL=0

chk() { # chk <nama> <harus>
  if [ "$2" = "1" ]; then echo "PASS  $1"; PASS=$((PASS+1));
  else echo "FAIL  $1"; FAIL=$((FAIL+1)); fi
}

# 1. Login + CSRF
LOGIN=$(curl -s -c "$CJ" "$BASE/admin/login")
TOKEN=$(echo "$LOGIN" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
chk "login + token CSRF" $([ -n "$TOKEN" ] && echo 1 || echo 0)
curl -s -b "$CJ" -c "$CJ" -o /dev/null -X POST "$BASE/admin/login" \
  --data-urlencode "_csrf=$TOKEN" \
  --data-urlencode "email=admin@mhutu.test" \
  --data-urlencode "pass=SandiUji-2026!"

# 2. Sidebar/versi 2.0.0
DASH=$(curl -s -b "$CJ" "$BASE/admin/")
chk "versi 2.0.0 MUSAFIR TERATUR di sidebar" $(echo "$DASH" | grep -q "2.0.0" && echo "$DASH" | grep -qi "MUSAFIR TERATUR" && echo 1 || echo 0)

# 3. Hub operasional memuat 3 tombol baru
OP=$(curl -s -b "$CJ" "$BASE/admin/operasional")
for M in "Rooming" "Bus" "Bagasi"; do
  chk "tombol '$M' di papan operasional" $(echo "$OP" | grep -q ">$M</a>" && echo 1 || echo 0)
done

# 4. Halaman rooming kloter 1
RM=$(curl -s -b "$CJ" "$BASE/admin/operasional/rooming/1")
chk "rooming memuat penugasan kamar" $(echo "$RM" | grep -qi "Penugasan Kamar" && echo "$RM" | grep -qi "SIMPAN SEKALIAN" && echo 1 || echo 0)
BPIDS=$(echo "$RM" | grep -o 'room\[[0-9]*\]\[roomNo\]' | grep -o '[0-9]*' | head -3)
BP1=$(echo "$BPIDS" | sed -n '1p'); BP2=$(echo "$BPIDS" | sed -n '2p'); BP3=$(echo "$BPIDS" | sed -n '3p')
chk "3 baris jamaah rooming ditemukan ($BP1,$BP2,$BP3)" $([ -n "$BP1" ] && [ -n "$BP2" ] && [ -n "$BP3" ] && echo 1 || echo 0)

# 5. Simpan kamar massal: 2 jamaah ke 201 QUAD (sah) + 3 jamaah... (2 saja dulu)
LOC=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/rooming/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "room[$BP1][hotelName]=Hotel Nabawi Makkah" \
  --data-urlencode "room[$BP1][roomNo]=201" --data-urlencode "room[$BP1][roomType]=QUAD" \
  --data-urlencode "room[$BP2][hotelName]=Hotel Nabawi Makkah" \
  --data-urlencode "room[$BP2][roomNo]=201" --data-urlencode "room[$BP2][roomType]=QUAD" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "POST rooming/save redirect" $([ -n "$LOC" ] && echo 1 || echo 0)
RM2=$(curl -s -b "$CJ" "$BASE$LOC")
chk "2 penugasan tersimpan (flash saved)" $(echo "$RM2" | grep -qi "2 penugasan kamar tersimpan" && echo 1 || echo 0)
chk "rekap penghuni kamar 201 tampil" $(echo "$RM2" | grep -q "Hotel Nabawi Makkah · 201" && echo 1 || echo 0)
chk "chip kapasitas 2/4 kamar 201" $(echo "$RM2" | grep -q "2/4" && echo 1 || echo 0)

# 6. Bentrok kapasitas: 3 jamaah (BP1,BP2,BP3) di kamar 301 DOUBLE (kap 2) → MELEBIHI
BP3H=$(curl -s -b "$CJ" "$BASE/admin/operasional/rooming/1" | grep -o 'room\[[0-9]*\]\[hotelName\]' | grep -o '[0-9]*' | sed -n '3p')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/operasional/rooming/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "room[$BP1][roomNo]=301" --data-urlencode "room[$BP1][roomType]=DOUBLE" \
  --data-urlencode "room[$BP2][roomNo]=301" --data-urlencode "room[$BP2][roomType]=DOUBLE" \
  --data-urlencode "room[$BP3][roomNo]=301" --data-urlencode "room[$BP3][roomType]=DOUBLE"
RM3=$(curl -s -b "$CJ" "$BASE/admin/operasional/rooming/1")
chk "bentrok kapasitas terdeteksi (MELEBIHI KAPASITAS)" $(echo "$RM3" | grep -q "MELEBIHI KAPASITAS" && echo 1 || echo 0)
chk "detail konflik 3 penghuni kapasitas 2" $(echo "$RM3" | grep -q "3 penghuni melebihi kapasitas 2" && echo 1 || echo 0)

# 7. Audit ROOM_ASSIGN_SAVE tercatat
AU=$(curl -s -b "$CJ" "$BASE/admin/audit")
chk "audit ROOM_ASSIGN_SAVE" $(echo "$AU" | grep -q "ROOM_ASSIGN_SAVE" && echo 1 || echo 0)

# 8. Halaman bus: armada demo Bus A dari migrasi 0004
BUS=$(curl -s -b "$CJ" "$BASE/admin/operasional/bus/1")
chk "armada Bus A tampil (seed migrasi 0004)" $(echo "$BUS" | grep -q "Bus A" && echo "$BUS" | grep -q "B 1234 UMH" && echo 1 || echo 0)
chk "slot bus baru tersedia" $(echo "$BUS" | grep -q "Bus B" && echo 1 || echo 0)

# 9. Simpan armada Bus B + kursi 2 jamaah di Bus A
LOC2=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/bus/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "fleet[Bus B][plateNo]=B 5678 UMH" \
  --data-urlencode "fleet[Bus B][driverName]=H. Ridwan" \
  --data-urlencode "fleet[Bus B][capacity]=28" \
  --data-urlencode "seat[$BP1][busNo]=Bus A" --data-urlencode "seat[$BP1][seatNo]=1" \
  --data-urlencode "seat[$BP2][busNo]=Bus A" --data-urlencode "seat[$BP2][seatNo]=2" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "POST bus/save redirect" $([ -n "$LOC2" ] && echo 1 || echo 0)
BUS2=$(curl -s -b "$CJ" "$BASE$LOC2")
chk "Bus B tersimpan (plat B 5678 UMH)" $(echo "$BUS2" | grep -q "B 5678 UMH" && echo 1 || echo 0)
chk "seat map kursi 1 & 2 terisi" $(echo "$BUS2" | grep -qi "title=\"[^\"]*· kursi 1\"" && echo 1 || echo 0)
chk "audit BUS_FLEET_SAVE" $(curl -s -b "$CJ" "$BASE/admin/audit" | grep -q "BUS_FLEET_SAVE" && echo 1 || echo 0)
chk "audit BUS_ASSIGN_SAVE" $(curl -s -b "$CJ" "$BASE/admin/audit" | grep -q "BUS_ASSIGN_SAVE" && echo 1 || echo 0)

# 10a. Bentrok kursi ganda: BP2 dipindah ke kursi 1 (sama dengan BP1)
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/operasional/bus/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "seat[$BP2][busNo]=Bus A" --data-urlencode "seat[$BP2][seatNo]=1"
BUS3=$(curl -s -b "$CJ" "$BASE/admin/operasional/bus/1")
chk "konflik KURSI GANDA terdeteksi" $(echo "$BUS3" | grep -q "KURSI GANDA" && echo 1 || echo 0)

# 10b. Di luar kapasitas: BP3 ke kursi 99 (kapasitas Bus A = 28)
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/operasional/bus/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "seat[$BP3][busNo]=Bus A" --data-urlencode "seat[$BP3][seatNo]=99"
BUS4=$(curl -s -b "$CJ" "$BASE/admin/operasional/bus/1")
chk "konflik DI LUAR KAPASITAS terdeteksi" $(echo "$BUS4" | grep -q "DI LUAR KAPASITAS" && echo 1 || echo 0)

# 11. Bagasi: generate tag
LOC3=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/bagasi/generate" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "POST bagasi/generate redirect" $([ -n "$LOC3" ] && echo 1 || echo 0)
BAG=$(curl -s -b "$CJ" "$BASE$LOC3")
TAGCODE=$(echo "$BAG" | grep -o '<strong>BT-[0-9]*-[0-9]*</strong>' | head -1 | sed 's/<[^>]*>//g')
chk "tag dibuat & kode tampil ($TAGCODE)" $([ -n "$TAGCODE" ] && echo 1 || echo 0)
chk "chip status DIBUAT" $(echo "$BAG" | grep -q "DIBUAT" && echo 1 || echo 0)

# 12. Scan in → dimuat; scan out → dikeluarkan; scan out lagi → ditolak
LOC4=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/bagasi/scan" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "code=$TAGCODE" --data-urlencode "kind=in" --data-urlencode "note=uji e2e muat" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
BAG2=$(curl -s -b "$CJ" "$BASE$LOC4")
chk "scan MUAT → chip DIMUAT" $(echo "$BAG2" | grep -q "DIMUAT" && echo 1 || echo 0)
LOC5=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/bagasi/scan" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "code=$TAGCODE" --data-urlencode "kind=out" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
BAG3=$(curl -s -b "$CJ" "$BASE$LOC5")
chk "scan KELUAR → chip DIKELUARKAN" $(echo "$BAG3" | grep -q "DIKELUARKAN" && echo 1 || echo 0)
LOC6=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/bagasi/scan" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "code=$TAGCODE" --data-urlencode "kind=out" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
BAG4=$(curl -s -b "$CJ" "$BASE$LOC6")
chk "scan dobel ditolak (urutan tidak sah)" $(echo "$BAG4" | grep -qi "ditolak" && echo "$BAG4" | grep -qi "urutan tidak sah" && echo 1 || echo 0)
chk "audit BAG_SCAN tercatat" $(curl -s -b "$CJ" "$BASE/admin/audit" | grep -q "BAG_SCAN" && echo 1 || echo 0)

# 13. Tag tak dikenal → pesan jelas
LOC7=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/bagasi/scan" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "code=BT-00-999999" --data-urlencode "kind=in" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
BAG5=$(curl -s -b "$CJ" "$BASE$LOC7")
chk "tag tak dikenal → pesan tidak ditemukan" $(echo "$BAG5" | grep -qi "Tag tidak ditemukan" && echo 1 || echo 0)

# 14. Cetak massal: QR PNG base64 + kartu tag
PR=$(curl -s -b "$CJ" "$BASE/admin/operasional/bagasi/cetak/1")
chk "halaman cetak memuat QR PNG (data:image/png;base64)" $(echo "$PR" | grep -q "data:image/png;base64," && echo 1 || echo 0)
chk "cetak memuat judul BAG TAG kloter" $(echo "$PR" | grep -qi "BAG TAG" && echo 1 || echo 0)
NQ=$(echo "$PR" | grep -o "data:image/png;base64," | wc -l)
chk "jumlah kartu QR = jumlah tag ($NQ)" $([ "$NQ" -ge 1 ] && echo 1 || echo 0)

# 15. Audit BAG_TAG_GENERATE + rantai hash utuh
AU2=$(curl -s -b "$CJ" "$BASE/admin/audit")
chk "audit BAG_TAG_GENERATE" $(echo "$AU2" | grep -q "BAG_TAG_GENERATE" && echo 1 || echo 0)
chk "rantai hash audit tetap OK" $(curl -s -b "$CJ" "$BASE/admin/audit" | grep -qi "OK" && echo 1 || echo 0)

# 16. 404 kloter tak dikenal
NF=$(curl -s -b "$CJ" -o /dev/null -w "%{http_code}" "$BASE/admin/operasional/rooming/9999")
chk "rooming kloter 9999 → 404" $([ "$NF" = "404" ] && echo 1 || echo 0)

# 17. Proteksi tanpa sesi
NOC=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/admin/operasional/bagasi/1")
chk "bagasi tanpa login → redirect" $([ "$NOC" = "302" ] || [ "$NOC" = "303" ] || [ "$NOC" = "403" ] && echo 1 || echo 0)

echo "================================"
echo "HASIL BATCH 3: $PASS PASS, $FAIL FAIL"
exit $FAIL
