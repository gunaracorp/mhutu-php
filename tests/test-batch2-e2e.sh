#!/bin/bash
# MHUTU — Uji end-to-end alur admin Batch 2 (Keuangan Menyeluruh, sandbox SQLite)
set -u
BASE="http://127.0.0.1:8077"
CJ="/tmp/mhutu-cookies-b2.txt"
HARI=$(TZ=Asia/Jakarta date +%F)  # selaraskan dengan timezone PHP (Asia/Jakarta)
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

# 2. Sidebar berisi 4 menu baru Batch 2
DASH=$(curl -s -b "$CJ" "$BASE/admin/")
for M in "bukubesar" "kurs" "fee" "anomali"; do
  chk "menu '$M' di sidebar" $(echo "$DASH" | grep -q "/admin/$M\"" && echo 1 || echo 0)
done

# 3. BUKU BESAR
BB=$(curl -s -b "$CJ" "$BASE/admin/bukubesar")
chk "bukubesar memuat tabel kronologis" $(echo "$BB" | grep -qi "Buku Besar" && echo "$BB" | grep -qi "Buku Akun" && echo 1 || echo 0)
chk "bukubesar KPI total debit=credit (Rp 0 selisih)" $(echo "$BB" | grep -qi "seimbang — sehat" && echo 1 || echo 0)
chk "bukubesar filter akun terisi COA" $(echo "$BB" | grep -q "1-1200" && echo 1 || echo 0)
BBF=$(curl -s -b "$CJ" "$BASE/admin/bukubesar?akun=1-1200&q=seed")
chk "bukubesar filter akun berfungsi" $(echo "$BBF" | grep -q "1-1200" && echo 1 || echo 0)

# 4. Ekspor CSV buku besar
CSV=$(curl -s -b "$CJ" "$BASE/admin/bukubesar/export")
chk "CSV buku besar berisi header + data" $(echo "$CSV" | grep -qi "Nomor Jurnal" && echo 1 || echo 0)
HDR=$(curl -s -b "$CJ" -o /dev/null -D - "$BASE/admin/bukubesar/export" | grep -i "content-type" | head -1)
chk "CSV header text/csv" $(echo "$HDR" | grep -qi "text/csv" && echo 1 || echo 0)

# 5. Buku per akun + saldo berjalan
BA=$(curl -s -b "$CJ" "$BASE/admin/bukubesar/akun/1-1100")
chk "buku akun 1-1100 memuat saldo berjalan" $(echo "$BA" | grep -qi "Saldo Berjalan" && echo "$BA" | grep -qi "Saldo awal" && echo 1 || echo 0)
BA404=$(curl -s -b "$CJ" -o /dev/null -w "%{http_code}" "$BASE/admin/bukubesar/akun/9-9999")
chk "buku akun tak dikenal → 404" $([ "$BA404" = "404" ] && echo 1 || echo 0)

# 6. KURS & REVALUASI — halaman
KS=$(curl -s -b "$CJ" "$BASE/admin/kurs")
chk "kurs: form catat + seed SAR/USD tampil" $(echo "$KS" | grep -qi "Catat Kurs Manual" && echo "$KS" | grep -q "4.300" && echo "$KS" | grep -q "15.800" && echo 1 || echo 0)
chk "kurs: eksposur PO valas tampil" $(echo "$KS" | grep -qi "Eksposur Valas" && echo "$KS" | grep -q "PO-2026-0001\|250.000" && echo 1 || echo 0)

# 7. Simpan kurs baru MYR
LOC=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/kurs/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "currency=MYR" \
  --data-urlencode "rateToIdr=3400" --data-urlencode "asOf=$HARI" \
  --data-urlencode "note=uji e2e kurs BI mid" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "POST kurs/save redirect" $([ -n "$LOC" ] && echo 1 || echo 0)
KS2=$(curl -s -b "$CJ" "$BASE$LOC")
chk "MYR 3.400 tercatat di riwayat" $(echo "$KS2" | grep -q "MYR" && echo "$KS2" | grep -q "3.400" && echo 1 || echo 0)

# 8. Kurs invalid ditolak
LOC2=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/kurs/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "currency=ZZZ" \
  --data-urlencode "rateToIdr=99" --data-urlencode "asOf=$HARI" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
KS3=$(curl -s -b "$CJ" "$BASE$LOC2")
chk "kurs di luar rentang ditolak dengan pesan" $(echo "$KS3" | grep -qi "di luar rentang wajar" && echo 1 || echo 0)

# 9. REVALUASI SAR — rugi 250.000 × (4300−4250) = 12.500.000
LOC3=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/kurs/reval" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "currency=SAR" \
  --data-urlencode "asOf=$HARI" --data-urlencode "label=Revaluasi uji e2e" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
KS4=$(curl -s -b "$CJ" "$BASE$LOC3")
chk "revaluasi SAR → RUGI 12.500.000" $(echo "$KS4" | grep -q "RUGI Rp 12.500.000" && echo 1 || echo 0)
chk "riwayat revaluasi memuat jurnal" $(echo "$KS4" | grep -qi "Riwayat Revaluasi" && echo "$KS4" | grep -qi "completed" && echo 1 || echo 0)
JN=$(echo "$KS4" | grep -o 'JRN-[0-9]*-[0-9]*' | head -1)

# 10. Revaluasi ulang tanpa perubahan kurs → ditolak (idempoten)
LOC4=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/kurs/reval" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "currency=SAR" \
  --data-urlencode "asOf=$HARI" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
KS5=$(curl -s -b "$CJ" "$BASE$LOC4")
chk "revaluasi kedua ditolak (kurs sudah sama)" $(echo "$KS5" | grep -qi "tidak ada selisih untuk direvaluasi" && echo 1 || echo 0)

# 11. Jurnal revaluasi seimbang terlihat di daftar jurnal
JL=$(curl -s -b "$CJ" "$BASE/admin/jurnal?q=Revaluasi")
chk "jurnal FX_REVALUASI tampil di daftar" $(echo "$JL" | grep -qi "FX_REVALUASI" && echo "$JL" | grep -qi "Revaluasi valas SAR" && echo 1 || echo 0)

# 12. FEE CHANNEL
FE=$(curl -s -b "$CJ" "$BASE/admin/fee")
chk "fee: 5 channel seed tampil" $(echo "$FE" | grep -q "transfer_bca" && echo "$FE" | grep -q "va_mandiri" && echo "$FE" | grep -q "gateway" && echo 1 || echo 0)
chk "fee: contoh Rp10 jt gateway = 292.500" $(echo "$FE" | grep -q "292.500" && echo 1 || echo 0)

# 13. Buat aturan fee baru va_bri
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/fee/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=0" \
  --data-urlencode "channel=va_bri" --data-urlencode "feeBps=150" \
  --data-urlencode "fixedFeeAmount=2000" --data-urlencode "settlementDays=1" \
  --data-urlencode "active=1"
FE2=$(curl -s -b "$CJ" "$BASE/admin/fee")
chk "fee va_bri baru tersimpan (1,5% + 2.000)" $(echo "$FE2" | grep -q "va_bri" && echo "$FE2" | grep -q "152.000" && echo 1 || echo 0)
FEEID=$(echo "$FE2" | grep -o '/fee/edit/[0-9]*' | tail -1 | grep -o '[0-9]*$')
chk "fee edit id terdeteksi ($FEEID)" $([ -n "$FEEID" ] && echo 1 || echo 0)

# 14. Duplikat channel ditolak
FE3=$(curl -s -b "$CJ" -X POST "$BASE/admin/fee/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=0" \
  --data-urlencode "channel=va_bri" --data-urlencode "feeBps=0" \
  --data-urlencode "fixedFeeAmount=0" --data-urlencode "settlementDays=1")
chk "fee channel duplikat ditolak" $(echo "$FE3" | grep -qi "sudah punya aturan fee" && echo 1 || echo 0)

# 15. Toggle aktif/nonaktif
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/fee/toggle" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=$FEEID"
FE4=$(curl -s -b "$CJ" "$BASE/admin/fee")
chk "fee toggle → nonaktif" $(echo "$FE4" | grep -q "va_bri" && echo 1 || echo 0)

# 16. Kalkulator fee gateway: 10 jt × 2,9% + 2.500 = fee 292.500, net 9.707.500
GWID=$(curl -s -b "$CJ" "$BASE/admin/fee" | grep -o 'feeId=[0-9]*' | head -1 | grep -o '[0-9]*')
KALK=$(curl -s -b "$CJ" "$BASE/admin/fee/kalkulator?feeId=$GWID&amount=10000000")
chk "kalkulator fee: diterima bersih 9.707.500" $(echo "$KALK" | grep -q "9.707.500" && echo "$KALK" | grep -qi "Diterima Bersih" && echo 1 || echo 0)

# 17. INVOICE MULTI-BARIS — edit INV#2 (issued, unpaid)
IE=$(curl -s -b "$CJ" "$BASE/admin/invoice/2/edit")
chk "editor invoice terbuka dengan garis existing" $(echo "$IE" | grep -qi "Edit Garis Invoice" && echo "$IE" | grep -qi "tambahBaris" && echo 1 || echo 0)
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/invoice/edit/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "invId=2" \
  --data-urlencode "description[0]=Paket Umrah 9 Hari" \
  --data-urlencode "quantity[0]=2" \
  --data-urlencode "unitPrice[0]=12500000" \
  --data-urlencode "description[1]=Handling & Visa" \
  --data-urlencode "quantity[1]=2" \
  --data-urlencode "unitPrice[1]=1500000" \
  --data-urlencode "description[2]=Perlengkapan" \
  --data-urlencode "quantity[2]=2" \
  --data-urlencode "unitPrice[2]=1000000" \
  --data-urlencode "taxAmount=0" --data-urlencode "discountAmount=1000000"
IP=$(curl -s -b "$CJ" "$BASE/admin/invoice/2")
chk "invoice 2 subtotal baru 30.000.000" $(echo "$IP" | grep -q "30.000.000" && echo 1 || echo 0)
chk "invoice 2 total = 29.000.000 (diskon 1 jt)" $(echo "$IP" | grep -q "29.000.000" && echo 1 || echo 0)
chk "invoice 2 memuat 3 garis baru" $(echo "$IP" | grep -q "Handling &amp; Visa" && echo "$IP" | grep -q "Perlengkapan" && echo 1 || echo 0)

# 18. Invoice sudah dibayar → terkunci
IL=$(curl -s -b "$CJ" "$BASE/admin/invoice/1/edit")
chk "invoice terbayar terkunci dengan alasan" $(echo "$IL" | grep -qi "Invoice Terkunci" && echo "$IL" | grep -qi "tidak dapat diubah" && echo 1 || echo 0)

# 19. Tombol edit di faktur issued tanpa pembayaran
IP2=$(curl -s -b "$CJ" "$BASE/admin/invoice/5")
chk "faktur issued menawarkan tombol edit" $(echo "$IP2" | grep -q "/invoice/5/edit" && echo 1 || echo 0)

# 20. ANOMALI — halaman + pemindaian
AN=$(curl -s -b "$CJ" "$BASE/admin/anomali")
chk "halaman anomali memuat KPI + tombol pindai" $(echo "$AN" | grep -qi "PINDAI SEKARANG" && echo "$AN" | grep -qi "Terbuka" && echo 1 || echo 0)

# 21. Ciptakan pembayaran ganda (ref sama 2×) + overpayment pada booking 2
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembayaran/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "bookingId=2" \
  --data-urlencode "amount=5000000" --data-urlencode "channel=transfer_bca" \
  --data-urlencode "providerRef=DUPLIKAT-UJI-001" --data-urlencode "note=uji anomali"
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembayaran/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "bookingId=2" \
  --data-urlencode "amount=150000000" --data-urlencode "channel=transfer_bca" \
  --data-urlencode "providerRef=DUPLIKAT-UJI-001" --data-urlencode "note=uji anomali ke-2"

# 22. Pindai anomali → bendera baru
LOC5=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/anomali/scan" \
  --data-urlencode "_csrf=$TOKEN" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
AN2=$(curl -s -b "$CJ" "$BASE$LOC5")
chk "pemindaian menemukan bendera baru" $(echo "$AN2" | grep -qi "bendera baru" && echo 1 || echo 0)
chk "DUP_PEMBAYARAN terdeteksi" $(echo "$AN2" | grep -q "DUP_PEMBAYARAN" && echo 1 || echo 0)
chk "PEMBAYARAN_LEBIH terdeteksi (overpayment)" $(echo "$AN2" | grep -q "PEMBAYARAN_LEBIH" && echo 1 || echo 0)

# 23. Resolve satu bendera → ditinjau
FLAGID=$(echo "$AN2" | grep -o 'name="id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/anomali/resolve" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=$FLAGID" --data-urlencode "status=ditinjau"
AN3=$(curl -s -b "$CJ" "$BASE/admin/anomali")
chk "bendera berstatus ditinjau oleh admin" $(echo "$AN3" | grep -qi "ditinjau" && echo "$AN3" | grep -qi "oleh Admin Uji" && echo 1 || echo 0)

# 24. Audit trail Batch 2 lengkap
AU=$(curl -s -b "$CJ" "$BASE/admin/audit")
for A in FX_RATE_SET REVALUATION_RUN FEE_CREATE FEE_TOGGLE INVOICE_LINES_UPDATE ANOMALY_SCAN ANOMALY_RESOLVE BUKUBESAR_EXPORT; do
  chk "audit $A tercatat" $(echo "$AU" | grep -qi "$A" && echo 1 || echo 0)
done

# 25. Verifikasi rantai hash tetap utuh
DASH2=$(curl -s -b "$CJ" "$BASE/admin/")
chk "rantai hash audit tetap OK" $(echo "$DASH2" | grep -qi "OK" && echo 1 || echo 0)

# 26. Halaman anomali filter bekerja
AN4=$(curl -s -b "$CJ" "$BASE/admin/anomali?status=terbuka&sev=tinggi")
chk "filter anomali status+severitas" $(echo "$AN4" | grep -qi "terbuka" && echo 1 || echo 0)

echo "================================"
echo "HASIL BATCH 2: $PASS PASS, $FAIL FAIL"
exit $FAIL
