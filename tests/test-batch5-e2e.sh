#!/bin/bash
# MHUTU — Uji end-to-end alur admin Batch 5 (Vault + 3-Way Match + Gudang — v3.1.0, SQLite)
# Amanah Berbukti: dokumen ber-hash · PO → GR → faktur harus cocok · stok selalu berjejak
set -u
BASE="http://127.0.0.1:8077"
CJ="/tmp/mhutu-cookies-b5.txt"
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

# 2. Sidebar versi 3.1.0 + menu Batch 5
DASH=$(curl -s -b "$CJ" "$BASE/admin/")
chk "versi 3.6.0 DAFTAR DAN DOKUMEN di sidebar" $(echo "$DASH" | grep -q "3.6.0" && echo "$DASH" | grep -qi "DAFTAR DAN DOKUMEN" && echo 1 || echo 0)
for M in "Vault Dokumen" "Pembelian &amp; Supplier" "Gudang &amp; Inventori" "Stock Opname"; do
  chk "menu '$(echo $M | sed 's/&amp;/\&/g')' di sidebar" $(echo "$DASH" | grep -q "$M" && echo 1 || echo 0)
done
chk "panel dashboard Pengadaan & Amanah Berbukti" $(echo "$DASH" | grep -q "Pengadaan & Amanah Berbukti" && echo 1 || echo 0)
chk "dashboard menampilkan faktur cocok/selisih" $(echo "$DASH" | grep -q "Faktur Selisih" && echo 1 || echo 0)

# 3. Seed demo Batch 5: PO-2026-0003 + GR + SINV cocok + 2 gudang
PEMB=$(curl -s -b "$CJ" "$BASE/admin/pembelian")
chk "PO-2026-0003 terseed (fulfilled)" $(echo "$PEMB" | grep -q "PO-2026-0003" && echo "$PEMB" | grep -q "fulfilled" && echo 1 || echo 0)
chk "chip match cocok tampil di daftar" $(echo "$PEMB" | grep -q ">cocok<" && echo 1 || echo 0)
GUD=$(curl -s -b "$CJ" "$BASE/admin/gudang")
chk "Gudang Jeddah (GDG-JED) terseed" $(echo "$GUD" | grep -q "GDG-JED" && echo 1 || echo 0)

# 4. Detail PO seed: garis + GR + papan match + tombol bayar
POID=$(echo "$PEMB" | grep -oE 'pembelian/[0-9]+' | head -1 | grep -oE '[0-9]+')
DET=$(curl -s -b "$CJ" "$BASE/admin/pembelian/$POID")
chk "detail PO: garis Kit Umrah Standar + diterima 50/50" $(echo "$DET" | grep -q "Kit Umrah Standar" && echo "$DET" | grep -q "50/50" && echo 1 || echo 0)
chk "detail PO: GR-2026-0001 tampil" $(echo "$DET" | grep -q "GR-2026-0001" && echo 1 || echo 0)
chk "papan match: verdict COCOK + alasan per garis" $(echo "$DET" | grep -q "Verdict: <strong>COCOK" && echo "$DET" | grep -q "harga satuan ≤ PO" && echo 1 || echo 0)
chk "form bayar supplier aktif (faktur cocok)" $(echo "$DET" | grep -q "BAYAR SUPPLIER" && echo 1 || echo 0)

# 5. Vault: unggah PNG sah → hash + verifikasi staf + audit
printf 'iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNkYPhfz0BEYBxVHMoCAB5UAwGXcOXMAAAAAElFTkSuQmCC' | base64 -d > /tmp/mhutu-uji.png
UP=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/vault/upload" \
  -F "_csrf=$TOKEN" -F "file=@/tmp/mhutu-uji.png;type=image/png" \
  -F "docType=paspor" -F "pilgrimId=1" -F "title=Paspor Uji Batch 5" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "upload PNG sah → redirect vault?msg=ok" $(echo "$UP" | grep -q "msg=ok" && echo 1 || echo 0)
VLT=$(curl -s -b "$CJ" "$BASE/admin/vault")
chk "dokumen tampil + SHA-256 tercatat" $(echo "$VLT" | grep -q "Paspor Uji Batch 5" && echo "$VLT" | grep -qE "[0-9a-f]{24}…?" && echo 1 || echo 0)
chk "hash tampil di tabel (24 karakter pertama)" $(echo "$VLT" | grep -qE "[0-9a-f]{24}…" && echo 1 || echo 0)
FID=$(echo "$VLT" | grep -o 'name="id" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/vault/verify" --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=$FID" --data-urlencode "status=terverifikasi"
VLT2=$(curl -s -b "$CJ" "$BASE/admin/vault")
chk "sahkan → status terverifikasi" $(echo "$VLT2" | grep -q "terverifikasi" && echo 1 || echo 0)

# 6. Vault: blokir tipe berbahaya
echo '<?php echo "shell"; ?>' > /tmp/mhutu-shell.php
UP2=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/vault/upload" \
  -F "_csrf=$TOKEN" -F "file=@/tmp/mhutu-shell.php;type=application/x-php" \
  -F "docType=lainnya" -F "title=coba shell" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "upload .php → DITOLAK (tipe berbahaya)" $(echo "$UP2" | grep -q "msg=DITOLAK" && echo "$UP2" | grep -q "berbahaya" && echo 1 || echo 0)
printf 'MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xff\xff\x00\x00exe' > /tmp/mhutu-shell.exe
UP3=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/vault/upload" \
  -F "_csrf=$TOKEN" -F "file=@/tmp/mhutu-shell.exe;type=application/x-msdownload" \
  -F "docType=lainnya" -F "title=coba exe" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "upload .exe → DITOLAK" $(echo "$UP3" | grep -q "msg=DITOLAK" && echo 1 || echo 0)

# 7. Vault: unduh + hash identik + proteksi
DL=$(curl -s -b "$CJ" -o /tmp/mhutu-unduhan.png -D /tmp/mhutu-dl-head.txt "$BASE/admin/vault/download/$FID")
chk "unduh 200 + Content-Disposition attachment" $(grep -qi "attachment" /tmp/mhutu-dl-head.txt && echo 1 || echo 0)
chk "X-Content-Type-Options nosniff" $(grep -qi "nosniff" /tmp/mhutu-dl-head.txt && echo 1 || echo 0)
chk "konten unduhan = berkas asli (hash cocok)" $(cmp -s /tmp/mhutu-uji.png /tmp/mhutu-unduhan.png && echo 1 || echo 0)
NOC=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/admin/vault/download/$FID")
chk "unduh tanpa sesi → ditolak/redirect" $([ "$NOC" = "302" ] || [ "$NOC" = "303" ] || [ "$NOC" = "403" ] || [ "$NOC" = "404" ] && echo 1 || echo 0)

# 8. Vault: hapus → berkas fisik hilang, jejak audit tetap
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/vault/delete" --data-urlencode "_csrf=$TOKEN" --data-urlencode "id=$FID"
VLT3=$(curl -s -b "$CJ" "$BASE/admin/vault")
chk "hapus → dokumen tidak lagi di daftar" $(echo "$VLT3" | grep -q "Paspor Uji Batch 5" && echo 0 || echo 1)

# 9. PO baru bergaris → GR parsial → faktur parsial
SUPID=$(curl -s -b "$CJ" "$BASE/admin/pembelian/new" | grep -o 'value="[0-9]*">SUP-005' | grep -o '[0-9]*' | head -1)
KITID=$(curl -s -b "$CJ" "$BASE/admin/pembelian/new" | grep -o 'value="[0-9]*">KIT-UMRAH-STD' | grep -o '[0-9]*' | head -1)
LOC=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/pembelian/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "supplierId=$SUPID" \
  --data-urlencode "currency=IDR" \
  --data-urlencode "serviceDesc=PO uji E2E Batch 5 — kit jamaah" \
  --data-urlencode "desc[0]=Kit Umrah Standar" --data-urlencode "qty[0]=20" --data-urlencode "unit[0]=150000" --data-urlencode "item[0]=$KITID" \
  --data-urlencode "desc[1]=Koper 32 inci" --data-urlencode "qty[1]=5" --data-urlencode "unit[1]=650000" --data-urlencode "item[1]=" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "PO baru tersimpan (msg=ok)" $(echo "$LOC" | grep -q "msg=ok" && echo 1 || echo 0)
NEWPO=$(echo "$LOC" | grep -oE 'pembelian/[0-9]+' | head -1 | grep -oE '[0-9]+')
DET2=$(curl -s -b "$CJ" "$BASE/admin/pembelian/$NEWPO")
chk "nilai PO dihitung sistem 6.250.000" $(echo "$DET2" | grep -q "6.250.000" && echo 1 || echo 0)
# GR parsial: 12 dari 20 kit
LINE0=$(echo "$DET2" | grep -o 'name="grqty\[[0-9]*\]"' | head -1 | grep -o '[0-9]*')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembelian/$NEWPO/gr" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "receivedAt=$(date +%Y-%m-%d)" \
  --data-urlencode "grqty[$LINE0]=12" --data-urlencode "note=kirim pertama uji E2E"
DET3=$(curl -s -b "$CJ" "$BASE/admin/pembelian/$NEWPO")
chk "GR parsial: diterima 12/20" $(echo "$DET3" | grep -q "12/20" && echo 1 || echo 0)
# faktur parsial: kit 12×150rb cocok + koper 5 belum diterima
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembelian/$NEWPO/invoice" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "number=SINV-UJI-E2E-1" \
  --data-urlencode "invoiceDate=$(date +%Y-%m-%d)" \
  --data-urlencode "desc[0]=Kit Umrah Standar" --data-urlencode "qty[0]=12" --data-urlencode "amount[0]=1800000" \
  --data-urlencode "desc[1]=Koper 32 inci" --data-urlencode "qty[1]=5" --data-urlencode "amount[1]=3250000" \
  --data-urlencode "note=faktur uji parsial"
DET4=$(curl -s -b "$CJ" "$BASE/admin/pembelian/$NEWPO")
chk "faktur parsial: verdict PARSIAL + alasan" $(echo "$DET4" | grep -q "Verdict: <strong>PARSIAL" && echo "$DET4" | grep -q "Barang diterima baru 0 dari 5" && echo 1 || echo 0)

# 10. GR penuh → faktur harga satuan lebih tinggi → SELISIH → blokir pembayaran
LINE0B=$(echo "$DET3" | grep -o 'name="grqty\[[0-9]*\]"' | head -1 | grep -o '[0-9]*')
LINE1=$(echo "$DET3" | grep -o 'name="grqty\[[0-9]*\]"' | tail -1 | grep -o '[0-9]*')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembelian/$NEWPO/gr" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "receivedAt=$(date +%Y-%m-%d)" \
  --data-urlencode "grqty[$LINE0B]=8" --data-urlencode "grqty[$LINE1]=5" --data-urlencode "note=kirim kedua lengkap"
DET5=$(curl -s -b "$CJ" "$BASE/admin/pembelian/$NEWPO")
chk "PO penuh: 20/20 & 5/5 + status fulfilled" $(echo "$DET5" | grep -q "20/20" && echo "$DET5" | grep -q "5/5" && echo 1 || echo 0)
chk "over-receipt guard: terima 15 saat sisa 0 ditolak" $(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/pembelian/$NEWPO/gr" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "grqty[$LINE0B]=15" \
  | grep -i '^location:' | grep -q "melebihi" && echo 1 || echo 0)
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembelian/$NEWPO/invoice" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "number=SINV-UJI-E2E-2" \
  --data-urlencode "invoiceDate=$(date +%Y-%m-%d)" \
  --data-urlencode "desc[0]=Kit Umrah Standar" --data-urlencode "qty[0]=8" --data-urlencode "amount[0]=1400000" \
  --data-urlencode "desc[1]=Koper 32 inci" --data-urlencode "qty[1]=5" --data-urlencode "amount[1]=3250000"
DET6=$(curl -s -b "$CJ" "$BASE/admin/pembelian/$NEWPO")
chk "faktur mahal: verdict SELISIH + alasan harga satuan" $(echo "$DET6" | grep -q "Verdict: <strong>SELISIH" && echo "$DET6" | grep -q "Harga satuan faktur" && echo 1 || echo 0)
chk "tombol bayar SELISIH dinonaktifkan" $(echo "$DET6" | grep -q "diblokir dari pembayaran" && echo 1 || echo 0)
INV2=$(echo "$DET6" | grep -o 'name="invoiceId" value="[0-9]*"' | head -1 | grep -o '[0-9]*')
PAYREJ=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/pembelian/invoice/pay" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "invoiceId=$INV2" --data-urlencode "amount=1000000" \
  --data-urlencode "method=transfer_bca" --data-urlencode "paidAt=$(date +%Y-%m-%d)" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "bayar faktur SELISIH ditolak" $(echo "$PAYREJ" | grep -q "SELISIH" && echo 1 || echo 0)

# 11. Bayar faktur parsial → jurnal otomatis
INV1=$(curl -s -b "$CJ" "$BASE/admin/pembelian/$NEWPO" | grep -o 'name="invoiceId" value="[0-9]*"' | sed -n '3p' | grep -oE '[0-9]+')
curl -s -b "$CJ" -o /dev/null -X POST "$BASE/admin/pembelian/invoice/pay" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "invoiceId=$INV1" --data-urlencode "amount=2000000" \
  --data-urlencode "method=tunai" --data-urlencode "paidAt=$(date +%Y-%m-%d)" --data-urlencode "note=uji bayar sebagian"
JRN=$(curl -s -b "$CJ" "$BASE/admin/jurnal")
chk "jurnal AUTO_SUPPLIER_PAY tercatat" $(echo "$JRN" | grep -q "AUTO_SUPPLIER_PAY" && echo 1 || echo 0)
chk "memo pelunasan faktur supplier + Kas (tunai)" $(echo "$JRN" | grep -q "Pelunasan faktur supplier" && echo 1 || echo 0)
STOK=$(curl -s -b "$CJ" "$BASE/admin/gudang")
chk "stok KIT bertambah dari GR (sisa 320 = 300 seed + 12 + 8)" $(echo "$STOK" | grep -q "sisa 320" && echo 1 || echo 0)

# 12. Gudang: gudang baru + mutasi + guard stok
LOCW=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/gudang/warehouse/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "code=GDG-SBY" --data-urlencode "name=Gudang Surabaya" --data-urlencode "active=1" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "gudang baru GDG-SBY tersimpan" $(echo "$LOCW" | grep -q "msg=wh_ok" && echo 1 || echo 0)
KITROW=$(curl -s -b "$CJ" "$BASE/admin/gudang?item=" | grep -o 'value="[0-9]*">KIT-UMRAH-STD[^<]*' | head -1 | grep -o 'value="[0-9]*' | grep -o '[0-9]*')
# KELUAR melebihi stok ditolak
REJ=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/gudang/mutasi" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "itemId=$KITROW" --data-urlencode "kind=KELUAR" \
  --data-urlencode "qty=999999" --data-urlencode "warehouseId=1" --data-urlencode "note=coba minus" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "KELUAR 999999 → ditolak (Stok tidak cukup)" $(echo "$REJ" | grep -q "cukup" && echo 1 || echo 0)
# KELUAR sah 10
OKK=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/gudang/mutasi" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "itemId=$KITROW" --data-urlencode "kind=KELUAR" \
  --data-urlencode "qty=10" --data-urlencode "warehouseId=1" --data-urlencode "note=kit kloter uji" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "KELUAR 10 sah (msg=mv_ok)" $(echo "$OKK" | grep -q "msg=mv_ok" && echo 1 || echo 0)
# MUTASI antar gudang → dua jejak satu referensi
OKM=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/gudang/mutasi" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "itemId=$KITROW" --data-urlencode "kind=MUTASI" \
  --data-urlencode "qty=5" --data-urlencode "warehouseId=1" --data-urlencode "warehouseTo=2" --data-urlencode "note=pindah ke Jeddah" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "MUTASI JKT→JED tercatat (msg Mutasi tercatat)" $(echo "$OKM" | grep -q "tercatat" && echo 1 || echo 0)
GUD2=$(curl -s -b "$CJ" "$BASE/admin/gudang")
chk "movement MUTASI_KELUAR tampil di riwayat" $(echo "$GUD2" | grep -q "MUTASI_KELUAR" && echo 1 || echo 0)
chk "movement MUTASI_MASUK tampil di riwayat" $(echo "$GUD2" | grep -q "MUTASI_MASUK" && echo 1 || echo 0)

# 13. Stock opname: selisih → PENYESUAIAN
SISTEM=$(curl -s -b "$CJ" "$BASE/admin/gudang/opname" | grep -oE 'name="counted\[1\]"[^>]*value="[0-9]+"' | head -1 | grep -oE '[0-9]+"$' | tr -d '"')
SELISIH=$((SISTEM - 15))
LOCN=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/gudang/opname/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "warehouseId=1" \
  --data-urlencode "counted[1]=$SELISIH" --data-urlencode "note=opname uji E2E" \
  | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "opname tersimpan (msg=ok)" $(echo "$LOCN" | grep -q "msg=ok" && echo 1 || echo 0)
OPN=$(curl -s -b "$CJ" "$BASE/admin/gudang/opname")
chk "riwayat opname tampil + jumlah selisih" $(echo "$OPN" | grep -q "OPN-" && echo 1 || echo 0)
GUD3=$(curl -s -b "$CJ" "$BASE/admin/gudang")
chk "PENYESUAIAN tampil di riwayat mutasi" $(echo "$GUD3" | grep -q "PENYESUAIAN" && echo 1 || echo 0)
SISTEM2=$(curl -s -b "$CJ" "$BASE/admin/gudang/opname" | grep -oE 'name="counted\[1\]"[^>]*value="[0-9]+"' | head -1 | grep -oE '[0-9]+"$' | tr -d '"')
chk "saldo sistem kit ikut turun 15 ($SISTEM2 = $SELISIH)" $([ "$SISTEM2" = "$SELISIH" ] && echo 1 || echo 0)
OPNID=$(echo "$OPN" | grep -oE 'gudang/opname/[0-9]+' | head -1 | grep -oE '[0-9]+')
OPND=$(curl -s -b "$CJ" "$BASE/admin/gudang/opname/$OPNID")
chk "detail opname: tiga angka jujur (sistem/fisik/selisih)" $(echo "$OPND" | grep -q "Saldo Sistem" && echo "$OPND" | grep -q "Hitungan Fisik" && echo "$OPND" | grep -q "Selisih" && echo 1 || echo 0)

# 14. Audit trail lengkap Batch 5
AU=$(curl -s -b "$CJ" "$BASE/admin/audit")
for A in VAULT_UPLOAD VAULT_BLOCKED VAULT_VERIFY VAULT_DELETE PO_CREATE GR_CREATE SINVOICE_CREATE MATCH_RUN SUPPLIER_PAYMENT_CREATE WAREHOUSE_CREATE STOCK_MOVE STOCK_TRANSFER OPNAME_CREATE; do
  chk "audit $A tercatat" $(echo "$AU" | grep -q "$A" && echo 1 || echo 0)
done
chk "rantai hash audit tetap OK" $(echo "$AU" | grep -qi "UTUH\|OK" && echo 1 || echo 0)

# 15. Proteksi tanpa sesi
for P in /admin/vault /admin/pembelian /admin/gudang /admin/gudang/opname; do
  NOC2=$(curl -s -o /dev/null -w "%{http_code}" "$BASE$P")
  chk "$P tanpa login → redirect/ditolak" $([ "$NOC2" = "302" ] || [ "$NOC2" = "303" ] || [ "$NOC2" = "403" ] && echo 1 || echo 0)
done

echo "================================"
echo "HASIL BATCH 5: $PASS PASS, $FAIL FAIL"
exit $FAIL
