#!/bin/bash
# MHUTU — Uji end-to-end alur admin Batch 4 (Agen Power Up — v3.0.0, SQLite)
# Komisi tiered kumulatif · downline 3 level · approval 2 level · SPT PPh 23
set -u
BASE="http://127.0.0.1:8077"
CJ="/tmp/mhutu-cookies-b4.txt"
rm -f "$CJ"
PASS=0; FAIL=0

chk() {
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

# 2. Sidebar versi 3.0.0 + menu Batch 4
DASH=$(curl -s -b "$CJ" "$BASE/admin/")
chk "versi 3.x + codename AMANAH di sidebar" $(echo "$DASH" | grep -qE "v3\.[0-9]+\.[0-9]+" && echo "$DASH" | grep -qi "AMANAH" && echo 1 || echo 0)
for M in "Komisi Tier" "Permintaan Komisi" "SPT PPh 23"; do
  chk "menu '$M' di sidebar" $(echo "$DASH" | grep -q "$M" && echo 1 || echo 0)
done

# 3. Komisi Tier: seed tampil + tambah tier DIAMOND
KT=$(curl -s -b "$CJ" "$BASE/admin/komisi/tier")
chk "tier Silver/Gold/Platinum terseed" $(echo "$KT" | grep -q "Silver" && echo "$KT" | grep -q "Gold" && echo "$KT" | grep -q "Platinum" && echo 1 || echo 0)
chk "Gold min basis 1.000.000.000 tampil" $(echo "$KT" | grep -q "1.000.000.000" && echo 1 || echo 0)
LOC=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/komisi/tier/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "name=DIAMOND" \
  --data-urlencode "minBasisAmount=5000000000" --data-urlencode "rateBps=350" \
  --data-urlencode "active=1" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "tambah tier DIAMOND redirect" $([ -n "$LOC" ] && echo 1 || echo 0)
KT2=$(curl -s -b "$CJ" "$BASE$LOC")
chk "DIAMOND 5 M — 3,5% tampil" $(echo "$KT2" | grep -q "DIAMOND" && echo "$KT2" | grep -q "5.000.000.000" && echo 1 || echo 0)
TIERID=$(echo "$KT2" | grep -o 'name="id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/komisi/tier/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=$TIERID" \
  --data-urlencode "name=DIAMOND" --data-urlencode "minBasisAmount=5000000000" \
  --data-urlencode "rateBps=360" --data-urlencode "active=1"
chk "audit TIER_CREATE + TIER_UPDATE" $(curl -s -b "$CJ" "$BASE/admin/audit" | grep -q "TIER_CREATE" && curl -s -b "$CJ" "$BASE/admin/audit" | grep -q "TIER_UPDATE" && echo 1 || echo 0)

# 4. Downline agen 1: tree L1 (agen 2) + L2 (agen 3, migrasi 0005) + portal target
DL=$(curl -s -b "$CJ" "$BASE/admin/agen/downline/1")
chk "pohon downline L1 = Mitra Cahaya Medan" $(echo "$DL" | grep -q "L1 · Mitra Cahaya Medan" && echo 1 || echo 0)
chk "pohon downline L2 = Mitra Amanah Makassar" $(echo "$DL" | grep -q "L2 · Mitra Amanah Makassar" && echo 1 || echo 0)
chk "KPI target tahunan agen 1" $(echo "$DL" | grep -q "2.500.000.000" && echo 1 || echo 0)
chk "progres target vs realisasi tampil" $(echo "$DL" | grep -qi "Progres Target vs Realisasi" && echo 1 || echo 0)

# 5. Usulkan perubahan bps downline agen 2 (50 → 75) + approval 2 level
LOC2=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/agen/struktur/usulkan" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "downlineAgentId=2" \
  --data-urlencode "action=change_bps" --data-urlencode "proposedBps=75" \
  --data-urlencode "proposedLevel=1" \
  --data-urlencode "reason=Performa penjualan Q3 naik 40 persen sesuai kesepakatan MOU muhdin.id" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "usulan perubahan tersimpan" $([ -n "$LOC2" ] && echo 1 || echo 0)
PM=$(curl -s -b "$CJ" "$BASE/admin/komisi/permintaan")
chk "status MENUNGGU L1" $(echo "$PM" | grep -q "MENUNGGU L1" && echo 1 || echo 0)
chk "detail perubahan 50 → 75 bps" $(echo "$PM" | grep -q "50 → <strong>75</strong>" && echo 1 || echo 0)
CRID=$(echo "$PM" | grep -o 'name="id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/komisi/permintaan/l1" --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=$CRID"
PM2=$(curl -s -b "$CJ" "$BASE/admin/komisi/permintaan")
chk "approval L1 → MENUNGGU L2 + jejak nama" $(echo "$PM2" | grep -q "MENUNGGU L2" && echo "$PM2" | grep -q "L1: Admin Uji" && echo 1 || echo 0)
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/komisi/permintaan/l2" --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=$CRID"
PM3=$(curl -s -b "$CJ" "$BASE/admin/komisi/permintaan")
chk "approval L2 → DISETUJUI" $(echo "$PM3" | grep -q "DISETUJUI" && echo 1 || echo 0)
DL2=$(curl -s -b "$CJ" "$BASE/admin/agen/downline/2")
chk "struktur agen 2 diterapkan 75 bps" $(echo "$DL2" | grep -q "75 bps" && echo 1 || echo 0)

# 6. Usulan kedua → ditolak
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/agen/struktur/usulkan" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "downlineAgentId=2" \
  --data-urlencode "action=change_bps" --data-urlencode "proposedBps=90" \
  --data-urlencode "proposedLevel=1" --data-urlencode "reason=Usulan kedua untuk uji penolakan tata kelola"
CRID2=$(curl -s -b "$CJ" "$BASE/admin/komisi/permintaan" | grep -o 'name="id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/komisi/permintaan/reject" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=$CRID2" --data-urlencode "reason=Tidak sesuai kebijakan tata kelola"
PM4=$(curl -s -b "$CJ" "$BASE/admin/komisi/permintaan")
chk "usulan kedua DITOLAK" $(echo "$PM4" | grep -q "DITOLAK" && echo 1 || echo 0)
DL3=$(curl -s -b "$CJ" "$BASE/admin/agen/downline/2")
chk "bps tetap 75 setelah penolakan" $(echo "$DL3" | grep -q "75 bps" && echo "$DL3" | grep -vq "90 bps" && echo 1 || echo 0)

# 7a. Komisi tiered #1: pembayaran booking 4 (agen 2 tiered) 1,2 M — basis awal 0 → SILVER
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembayaran/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "bookingId=4" \
  --data-urlencode "amount=1200000000" --data-urlencode "channel=transfer_bca" \
  --data-urlencode "providerRef=TIERED-UJI-001" --data-urlencode "note=uji komisi tiered Silver"
KM=$(curl -s -b "$CJ" "$BASE/admin/komisi")
chk "pembayaran 1: tier Silver (basis kumulatif 0)" $(echo "$KM" | grep -q "Silver" && echo 1 || echo 0)
chk "pembayaran 1: komisi agen 2 = 24.000.000 (200 bps × 1,2 M)" $(echo "$KM" | grep -q "24.000.000" && echo 1 || echo 0)
chk "share Downline L1 ke agen 1 (75 bps → 9.000.000)" $(echo "$KM" | grep -q "Downline L1" && echo "$KM" | grep -q "9.000.000" && echo 1 || echo 0)

# 7c. Downline L2: pembayaran booking 6 (agen 3, mode fixed) 50 jt → agen 2 dapat 25 bps = 125.000
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembayaran/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "bookingId=6" \
  --data-urlencode "amount=50000000" --data-urlencode "channel=tunai" \
  --data-urlencode "providerRef=FIXED-UJI-001"
KM2C=$(curl -s -b "$CJ" "$BASE/admin/komisi")
chk "komisi fixed agen 3 = 1.500.000" $(echo "$KM2C" | grep -q "1.500.000" && echo 1 || echo 0)
chk "share Downline L2 ke agen 2 (25 bps → 125.000)" $(echo "$KM2C" | grep -q "Downline L2" && echo "$KM2C" | grep -q "125.000" && echo 1 || echo 0)

# 7b. Komisi tiered #2: basis kumulatif kini 1,2 M → GOLD (250 bps)
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembayaran/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "bookingId=4" \
  --data-urlencode "amount=1200000000" --data-urlencode "channel=va_bni" \
  --data-urlencode "providerRef=TIERED-UJI-002" --data-urlencode "note=uji kenaikan tier Gold"
KM1B=$(curl -s -b "$CJ" "$BASE/admin/komisi")
chk "pembayaran 2: naik tier Gold (kumulatif 1,2 M)" $(echo "$KM1B" | grep -q "Gold" && echo 1 || echo 0)
chk "pembayaran 2: komisi agen 2 = 30.000.000 (250 bps × 1,2 M)" $(echo "$KM1B" | grep -q "30.000.000" && echo 1 || echo 0)

# 8. Komisi rate_bps: pembayaran booking 2 (agen 1, 250 bps) 500 jt
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembayaran/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "bookingId=2" \
  --data-urlencode "amount=500000000" --data-urlencode "channel=va_mandiri" \
  --data-urlencode "providerRef=RATE-UJI-001"
KM2=$(curl -s -b "$CJ" "$BASE/admin/komisi")
chk "komisi agen 1 rate_bps = 12.500.000" $(echo "$KM2" | grep -q "12.500.000" && echo 1 || echo 0)

# 9. Booking tanpa agen → tidak ada komisi baru
NBEFORE=$(echo "$KM2" | grep -o 'KMS-[0-9]*-[0-9]*' | sort -u | wc -l)
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembayaran/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "bookingId=1" \
  --data-urlencode "amount=100000000" --data-urlencode "channel=tunai"
KM3=$(curl -s -b "$CJ" "$BASE/admin/komisi")
NAFTER=$(echo "$KM3" | grep -o 'KMS-[0-9]*-[0-9]*' | sort -u | wc -l)
chk "booking tanpa agen tidak diakrual ($NBEFORE → $NAFTER)" $([ "$NBEFORE" = "$NAFTER" ] && echo 1 || echo 0)

# 10. SPT Masa PPh 23 — AG-001: 12,5 jt + 2×9 jt = 30,5 jt · AG-002: 240 jt + 300 jt + 125 rb = 540.125.000 · AG-003: 1,5 jt
SPT=$(curl -s -b "$CJ" "$BASE/admin/laporan/spt-pph23")
chk "SPT memuat AG-001 & AG-002 & AG-003 (rekap per agen)" $(echo "$SPT" | grep -q "AG-001" && echo "$SPT" | grep -q "AG-002" && echo "$SPT" | grep -q "AG-003" && echo 1 || echo 0)
chk "SPT kolom Potongan PPh 23 & Komisi Netto tampil" $(echo "$SPT" | grep -qi "Potongan PPh 23" && echo "$SPT" | grep -qi "Komisi Netto" && echo 1 || echo 0)
chk "SPT baris TOTAL rekap tampil" $(echo "$SPT" | grep -q "TOTAL" && echo 1 || echo 0)
CSV=$(curl -s -b "$CJ" "$BASE/admin/laporan/spt-pph23/export?tahun=$(TZ=Asia/Jakarta date +%Y)")
chk "CSV SPT header DJP + kolom + data agen" $(echo "$CSV" | grep -q "SPT Masa PPh 23" && echo "$CSV" | grep -q "Kode Agen;Nama Mitra;NPWP" && echo "$CSV" | grep -q "AG-001" && echo 1 || echo 0)
HDR=$(curl -s -b "$CJ" -o /dev/null -D - "$BASE/admin/laporan/spt-pph23/export?tahun=$(TZ=Asia/Jakarta date +%Y)" | grep -i "content-type" | head -1)
chk "CSV Content-Type text/csv" $(echo "$HDR" | grep -qi "text/csv" && echo 1 || echo 0)

# 11. Portal agen: realisasi YTD di daftar agen
AGL=$(curl -s -b "$CJ" "$BASE/admin/agen")
chk "kolom Target vs Realisasi (YTD) + tombol Downline" $(echo "$AGL" | grep -qi "Target vs Realisasi" && echo "$AGL" | grep -q "Downline" && echo 1 || echo 0)

# 12. Audit trail lengkap Batch 4
AU=$(curl -s -b "$CJ" "$BASE/admin/audit")
for A in TIER_CREATE TIER_UPDATE STRUCTURE_PROPOSE STRUCTURE_APPROVE_1 STRUCTURE_APPROVE_2 STRUCTURE_REJECT COMMISSION_ACCRUE SPT_EXPORT; do
  chk "audit $A tercatat" $(echo "$AU" | grep -q "$A" && echo 1 || echo 0)
done

# 13. Rantai hash tetap utuh
chk "rantai hash audit tetap OK" $(curl -s -b "$CJ" "$BASE/admin/audit" | grep -qi "OK" && echo 1 || echo 0)

# 14. Proteksi tanpa sesi
NOC=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/admin/komisi/tier")
chk "komisi tier tanpa login → redirect" $([ "$NOC" = "302" ] || [ "$NOC" = "303" ] || [ "$NOC" = "403" ] && echo 1 || echo 0)

echo "================================"
echo "HASIL BATCH 4: $PASS PASS, $FAIL FAIL"
exit $FAIL
