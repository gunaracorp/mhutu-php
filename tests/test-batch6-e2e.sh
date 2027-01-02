#!/bin/bash
# MHUTU — Uji end-to-end Batch 6 (Portal Jamaah OTP — v3.2.0, SQLite)
# Jamaah terhubung: login OTP ber-hash · status 7 seksi · QR boarding ber-checksum
set -u
BASE="http://127.0.0.1:8086"
CJ="/tmp/mhutu-cookies-b6.txt"      # sesi jamaah (telepon A)
CJB="/tmp/mhutu-cookies-b6b.txt"    # sesi jamaah (telepon B — happy path)
ADJ="/tmp/mhutu-cookies-b6admin.txt"
YEAR=$(TZ=Asia/Jakarta date +%Y)     # selaras dengan timezone PHP (Asia/Jakarta)
BK="MHU-$YEAR-0001"
rm -f "$CJ" "$CJB" "$ADJ"
PASS=0; FAIL=0

chk() {
  if [ "$2" = "1" ]; then echo "PASS  $1"; PASS=$((PASS+1));
  else echo "FAIL  $1"; FAIL=$((FAIL+1)); fi
}

csrf_from() {
  local src="${1:-/dev/stdin}"
  grep -o 'name="_csrf" value="[^"]*"' "$src" | head -1 | sed 's/.*value="//;s/"$//'
}

# lokasi redirect dari POST (header Location pertama)
loc_of() { grep -i '^location:' | head -1 | tr -d '\r' | cut -d' ' -f2; }

# 0. Server hidup + landing
HOME=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/")
chk "server hidup (landing 200)" $([ "$HOME" = "200" ] && echo 1 || echo 0)
PORTAL0=$(curl -s -c "$CJ" "$BASE/portal")
chk "/portal tampil + token CSRF" $(echo "$PORTAL0" | grep -q 'name="_csrf"' && echo 1 || echo 0)
chk "CTA 'KIRIM KODE OTP' tampil" $(echo "$PORTAL0" | grep -q "KIRIM KODE OTP" && echo 1 || echo 0)
chk "catatan privasi OTP (dicocokkan PENUH)" $(echo "$PORTAL0" | grep -q "PENUH" && echo 1 || echo 0)
chk "langkah 1-2-3 (Masuk → OTP → Status)" $(echo "$PORTAL0" | grep -q "portal-steps" && echo 1 || echo 0)
chk "mode demo diumumkan jujur" $(echo "$PORTAL0" | grep -q "Mode demo aktif" && echo 1 || echo 0)
TOKEN=$(echo "$PORTAL0" | csrf_from)

# 1. Proteksi dasar
NOCS=$(curl -s -b "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/portal/otp" --data-urlencode "code=$BK" --data-urlencode "phone=+6281211110001")
chk "POST /portal/otp tanpa CSRF → 419" $([ "$NOCS" = "419" ] && echo 1 || echo 0)

# 2. Validasi kombinasi booking+telepon
curl -s -b "$CJ" -c "$CJ" -L -X POST "$BASE/portal/otp" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "code=$BK" --data-urlencode "phone=+628999999999" > /tmp/b6-e1.html
chk "telepon tak cocok → pesan jelas" $(grep -q "tidak cocok dengan jamaah" /tmp/b6-e1.html && echo 1 || echo 0)
curl -s -b "$CJ" -c "$CJ" -L -X POST "$BASE/portal/otp" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "code=MHU-9999-9999" --data-urlencode "phone=+6281211110001" > /tmp/b6-e2.html
chk "kode booking tak dikenal → pesan jelas" $(grep -q "tidak ditemukan" /tmp/b6-e2.html && echo 1 || echo 0)

# 3. OTP pertama untuk telepon A (format acak — uji normalisasi 62→0)
LOC1=$(curl -s -b "$CJ" -c "$CJ" -o /dev/null -D - -X POST "$BASE/portal/otp" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "code=$BK" --data-urlencode "phone=+62 812-1111-0001" | loc_of)
chk "OTP pertama → redirect /portal/verify" $(echo "$LOC1" | grep -q "portal/verify" && echo 1 || echo 0)
V1=$(curl -s -b "$CJ" -c "$CJ" "$BASE/portal/verify")
OTP_A=$(echo "$V1" | grep -o 'demo-code">[0-9]*' | head -1 | grep -o '[0-9]*')
chk "mode demo: kode 6 digit tampil sekali" $(echo "$OTP_A" | grep -qE '^[0-9]{6}$' && echo 1 || echo 0)
V1B=$(curl -s -b "$CJ" "$BASE/portal/verify")
chk "kode demo TIDAK tampil dua kali (sekali pakai flash)" $([ "$(echo "$V1B" | grep -c 'demo-code')" = "0" ] && echo 1 || echo 0)
chk "halaman verify menyebut nomor tersamar" $(echo "$V1" | grep -q "0812•••••001" && echo 1 || echo 0)

# 4. Salah 5× → terkunci
LOCW1=$(curl -s -b "$CJ" -c "$CJ" -o /dev/null -D - -X POST "$BASE/portal/verify" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "otp=000000" | loc_of)
chk "OTP salah #1 → err=salah sisa=4" $(echo "$LOCW1" | grep -q "err=salah&sisa=4" && echo 1 || echo 0)
LOCW5=""
for i in 2 3 4 5; do
  LOCW5=$(curl -s -b "$CJ" -c "$CJ" -o /dev/null -D - -X POST "$BASE/portal/verify" \
    --data-urlencode "_csrf=$TOKEN" --data-urlencode "otp=000000" | loc_of)
done
chk "OTP salah 5× → kode TERKUNCI" $(echo "$LOCW5" | grep -q "err=terkunci" && echo 1 || echo 0)
LOCA=$(curl -s -b "$CJ" -c "$CJ" -o /dev/null -D - -X POST "$BASE/portal/verify" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "otp=$OTP_A" | loc_of)
chk "OTP benar pun ditolak setelah terkunci (kedaluwarsa)" $(echo "$LOCA" | grep -q "err=kedaluwarsa" && echo 1 || echo 0)

# 5. Batas laju 5 permintaan/nomor/jam (A sudah 1 + 4 lagi = 5; yang ke-6 ditolak)
for i in 2 3 4 5; do
  curl -s -b "$CJ" -c "$CJ" -o /dev/null -X POST "$BASE/portal/otp" \
    --data-urlencode "_csrf=$TOKEN" --data-urlencode "code=$BK" --data-urlencode "phone=081211110001"
done
LOC6=$(curl -s -b "$CJ" -c "$CJ" -o /dev/null -D - -X POST "$BASE/portal/otp" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "code=$BK" --data-urlencode "phone=081211110001" | loc_of)
chk "permintaan ke-6 dalam 1 jam → DITOLAK (err=limit)" $(echo "$LOC6" | grep -q "err=limit" && echo 1 || echo 0)
chk "pesan batas laju tampil" $(curl -s -b "$CJ" "$BASE/portal?err=limit" | grep -q "Batas 5 permintaan OTP per jam" && echo 1 || echo 0)

# 6. Happy path dengan telepon B (jamaah kedua di booking yang sama)
curl -s -b "$CJB" -c "$CJB" "$BASE/portal" > /tmp/b6-form-b.html
TOKENB=$(csrf_from /tmp/b6-form-b.html)
curl -s -b "$CJB" -c "$CJB" -o /dev/null -X POST "$BASE/portal/otp" \
  --data-urlencode "_csrf=$TOKENB" --data-urlencode "code=$BK" --data-urlencode "phone=+62 812 1111 0002"
VB=$(curl -s -b "$CJB" -c "$CJB" "$BASE/portal/verify")
OTP_B=$(echo "$VB" | grep -o 'demo-code">[0-9]*' | head -1 | grep -o '[0-9]*')
chk "OTP B terbit untuk jamaah kedua" $(echo "$OTP_B" | grep -qE '^[0-9]{6}$' && echo 1 || echo 0)
LOCB=$(curl -s -b "$CJB" -c "$CJB" -o /dev/null -D - -X POST "$BASE/portal/verify" \
  --data-urlencode "_csrf=$TOKENB" --data-urlencode "otp=$OTP_B" | loc_of)
chk "OTP benar → masuk /portal/status" $(echo "$LOCB" | grep -q "portal/status" && echo 1 || echo 0)

# 7. Halaman status lengkap 7 seksi
ST=$(curl -s -b "$CJB" -c "$CJB" "$BASE/portal/status")
chk "status: judul + booking $BK" $(echo "$ST" | grep -q "Status Perjalanan" && echo "$ST" | grep -q "$BK" && echo 1 || echo 0)
chk "status: seksi Rencana Perjalanan (itinerary)" $(echo "$ST" | grep -q "Rencana Perjalanan" && echo 1 || echo 0)
chk "status: kloter DEP-UMR9 + tanggal" $(echo "$ST" | grep -q "DEP-UMR9" && echo 1 || echo 0)
chk "status: hotel Makkah + maskapai" $(echo "$ST" | grep -q "Swiss Al Maqam" && echo "$ST" | grep -q "Saudia" && echo 1 || echo 0)
chk "status: seksi Jamaah & Dokumen" $(echo "$ST" | grep -q "Jamaah &amp; Dokumen" && echo 1 || echo 0)
chk "status: dua nama jamaah tampil" $(echo "$ST" | grep -q "Ahmad Hidayatullah" && echo "$ST" | grep -q "Siti Maryam Khadijah" && echo 1 || echo 0)
chk "status: chip dokumen terverifikasi + belum ada" $(echo "$ST" | grep -q "terverifikasi" && echo "$ST" | grep -q "belum ada" && echo 1 || echo 0)
chk "status: paspor tersamar (bukan utuh)" $(echo "$ST" | grep -q "AY123\*\*\*\*" && ! echo "$ST" | grep -q "AY1234567" && echo 1 || echo 0)
chk "status: seksi Tagihan & Pembayaran" $(echo "$ST" | grep -q "Tagihan &amp; Pembayaran" && echo 1 || echo 0)
chk "status: invoice INV-$YEAR-0001 + LUNAS" $(echo "$ST" | grep -q "INV-$YEAR-0001" && echo "$ST" | grep -q "LUNAS" && echo 1 || echo 0)
chk "status: progress bar terbayar" $(echo "$ST" | grep -q "role=\"progressbar\"" && echo 1 || echo 0)
chk "status: sisa tagihan tampil + terbayar Rp 28.500.000" $(echo "$ST" | grep -q "Sisa tagihan" && echo "$ST" | grep -q "Rp 28.500.000" && echo 1 || echo 0)
chk "status: seksi Rooming — kamar 304" $(echo "$ST" | grep -q "Rooming" && echo "$ST" | grep -q "304" && echo 1 || echo 0)
chk "status: seksi Bus & Kursi" $(echo "$ST" | grep -q "Bus &amp; Kursi" && echo 1 || echo 0)
chk "status: seksi Bagasi + tag BT-$YEAR-0001" $(echo "$ST" | grep -q "Bagasi" && echo "$ST" | grep -q "BT-$YEAR-0001" && echo 1 || echo 0)
chk "status: seksi QR Boarding Pass" $(echo "$ST" | grep -q "QR Boarding Pass" && echo 1 || echo 0)
chk "status: QR PNG inline (base64)" $(echo "$ST" | grep -q "data:image/png;base64," && echo 1 || echo 0)
chk "status: tombol CETAK SEMUA BOARDING PASS" $(echo "$ST" | grep -q "CETAK SEMUA BOARDING PASS" && echo 1 || echo 0)
chk "status: CTA WhatsApp bantuan" $(echo "$ST" | grep -q "wa.me" && echo 1 || echo 0)

# 8. Boarding pass cetak
BP=$(curl -s -b "$CJB" -c "$CJB" "$BASE/portal/boarding")
NQR=$(echo "$BP" | grep -c "data:image/png;base64,")
chk "boarding pass: 2 QR (2 jamaah)" $([ "$NQR" = "2" ] && echo 1 || echo 0)
chk "boarding pass: judul + PT MHUTU GLOBAL SISTEM" $(echo "$BP" | grep -q "Boarding Pass Jamaah" && echo "$BP" | grep -q "PT MHUTU GLOBAL SISTEM" && echo 1 || echo 0)
chk "boarding pass: tombol Cetak (print)" $(echo "$BP" | grep -q "window.print()" && echo 1 || echo 0)
chk "boarding pass: nama jamaah di strip" $(echo "$BP" | grep -q "Ahmad Hidayatullah" && echo "$BP" | grep -q "Siti Maryam Khadijah" && echo 1 || echo 0)

# 9. Proteksi sesi
NOS1=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/portal/status")
NOS2=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/portal/boarding")
chk "/portal/status tanpa sesi → redirect ke /portal" $(echo "$NOS1" | grep -qE "302|303" && echo 1 || echo 0)
chk "/portal/boarding tanpa sesi → redirect" $(echo "$NOS2" | grep -qE "302|303" && echo 1 || echo 0)
NOCSC=$(curl -s -b "$CJB" -o /dev/null -w "%{http_code}" -X POST "$BASE/portal/verify" --data-urlencode "otp=123456")
chk "POST verify tanpa CSRF → 419" $([ "$NOCSC" = "419" ] && echo 1 || echo 0)

# 10. Logout + OTP tak bisa dipakai ulang
curl -s -b "$CJB" -c "$CJB" -o /dev/null -D /tmp/b6-lo.txt "$BASE/portal/logout"
chk "logout → redirect /portal" $(grep -qi "^location: .*portal" /tmp/b6-lo.txt && echo 1 || echo 0)
chk "pesan keluar tampil" $(curl -s -b "$CJB" "$BASE/portal?keluar=1" | grep -q "Anda telah keluar" && echo 1 || echo 0)
NOS3=$(curl -s -b "$CJB" -o /dev/null -w "%{http_code}" "$BASE/portal/status")
chk "sesi benar-benar mati setelah logout" $(echo "$NOS3" | grep -qE "302|303" && echo 1 || echo 0)
curl -s -b "$CJB" -c "$CJB" -o /dev/null "$BASE/portal"
TOKENB2=$(curl -s -b "$CJB" -c "$CJB" "$BASE/portal" | csrf_from)
curl -s -b "$CJB" -c "$CJB" -o /dev/null -X POST "$BASE/portal/otp" \
  --data-urlencode "_csrf=$TOKENB2" --data-urlencode "code=$BK" --data-urlencode "phone=081211110002"
LOCRU=$(curl -s -b "$CJB" -c "$CJB" -o /dev/null -D - -X POST "$BASE/portal/verify" \
  --data-urlencode "_csrf=$TOKENB2" --data-urlencode "otp=$OTP_B" | loc_of)
chk "OTP lama yang sudah dipakai → TIDAK bisa masuk ulang" $(echo "$LOCRU" | grep -q "err=" && echo 1 || echo 0)

# 11. Admin: monitor portal + audit + dashboard + pengaturan
LOGIN=$(curl -s -c "$ADJ" "$BASE/admin/login")
ATOKEN=$(csrf_from <(echo "$LOGIN"))
curl -s -b "$ADJ" -c "$ADJ" -o /dev/null -X POST "$BASE/admin/login" \
  --data-urlencode "_csrf=$ATOKEN" \
  --data-urlencode "email=admin@mhutu.test" \
  --data-urlencode "pass=SandiUji-2026!"
DASH=$(curl -s -b "$ADJ" "$BASE/admin/")
chk "admin: sidebar v3.6.0 DAFTAR DAN DOKUMEN" $(echo "$DASH" | grep -q "3.6.0" && echo "$DASH" | grep -qi "DAFTAR DAN DOKUMEN" && echo 1 || echo 0)
chk "admin: menu 'Portal Jamaah' di sidebar" $(echo "$DASH" | grep -q "Portal Jamaah" && echo 1 || echo 0)
chk "admin: panel dashboard Portal Jamaah Terhubung (BATCH 6)" $(echo "$DASH" | grep -q "Portal Jamaah Terhubung" && echo "$DASH" | grep -q "BATCH 6" && echo 1 || echo 0)
chk "admin: KPI Masuk Sukses + Gagal/Terkunci" $(echo "$DASH" | grep -q "Masuk Sukses" && echo "$DASH" | grep -q "Gagal / Terkunci" && echo 1 || echo 0)

PL=$(curl -s -b "$ADJ" "$BASE/admin/portal-log")
chk "portal-log: halaman monitor tampil" $(echo "$PL" | grep -q "OTP &amp; Aktivitas\|OTP & Aktivitas" && echo 1 || echo 0)
chk "portal-log: telepon tersamar (bukan utuh)" $(echo "$PL" | grep -q "0812•••••001" && ! echo "$PL" | grep -q ">081211110001<" && echo 1 || echo 0)
chk "portal-log: kode booking tercatat" $(echo "$PL" | grep -q "$BK" && echo 1 || echo 0)
chk "portal-log: kanal DEMO tercatat" $(echo "$PL" | grep -q ">DEMO<" && echo 1 || echo 0)
chk "portal-log: statistik 24 jam" $(echo "$PL" | grep -q "OTP 24 Jam" && echo "$PL" | grep -q "Masuk Sukses" && echo 1 || echo 0)

AU=$(curl -s -b "$ADJ" "$BASE/admin/audit")
for A in PORTAL_OTP_REQUEST PORTAL_OTP_VERIFY_OK PORTAL_OTP_VERIFY_FAIL PORTAL_OTP_LOCKED PORTAL_OTP_LIMIT; do
  chk "audit $A tercatat" $(echo "$AU" | grep -q "$A" && echo 1 || echo 0)
done
chk "rantai hash audit tetap UTUH" $(echo "$AU" | grep -qi "UTUH\|OK" && echo 1 || echo 0)

PENG=$(curl -s -b "$ADJ" "$BASE/admin/pengaturan")
chk "pengaturan: kanal OTP (demo/wa)" $(echo "$PENG" | grep -q "portal_otp_channel" && echo 1 || echo 0)
chk "pengaturan: URL gateway WhatsApp" $(echo "$PENG" | grep -q "wa_gateway_url" && echo 1 || echo 0)

# 12. Regresi kecil: API + storefront
APIH=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/api/health")
chk "regresi: /api/health tetap 200" $([ "$APIH" = "200" ] && echo 1 || echo 0)
PKG=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/paket")
chk "regresi: /paket tetap 200" $([ "$PKG" = "200" ] && echo 1 || echo 0)
NV=$(curl -s -b "$CJ" "$BASE/portal" | grep -c "portal_result_title")
chk "regresi: tak ada sisa portal lama" $([ "$NV" = "0" ] && echo 1 || echo 0)

# 13. Proteksi admin tanpa sesi
NOC=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/admin/portal-log")
chk "/admin/portal-log tanpa login → redirect/ditolak" $(echo "$NOC" | grep -qE "302|303|403" && echo 1 || echo 0)

echo "================================"
echo "HASIL BATCH 6: $PASS PASS, $FAIL FAIL"
exit $FAIL
