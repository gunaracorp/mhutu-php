#!/bin/bash
# MHUTU — Uji end-to-end DOKUMEN PDF (v3.6.0): unduhan faktur & kwitansi, tepi (tak ada / id jelek /
# tenant lain / tanpa login), catatan audit, lampiran PDF pada email kwitansi, tautan di panel.
# Prasyarat: server uji hidup (php -S 127.0.0.1:8077 router.php), DB demo
#   (php tests/setup-demo.php --force), akun admin@mhutu.test / staf@mhutu.test.
#   Jalankan: bash tests/test-pdf-e2e.sh          (PHP=/jalur/php bila php tidak di PATH)
#   Bila qpdf/pdftotext terpasang (bukan di CI): validitas pembaca umum ikut diperiksa.
set -u
BASE="${BASE:-http://127.0.0.1:8077}"
PHP="${PHP:-php}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
CJ="/tmp/mhutu-cookies-pdf.txt"; CJ2="/tmp/mhutu-cookies-pdf-staf.txt"
D=/tmp/mhutu-pdf-e2e; rm -rf "$D"; mkdir -p "$D"
rm -f "$CJ" "$CJ2"
PASS=0; FAIL=0
chk() { if [ "$2" = "1" ]; then echo "PASS  $1"; PASS=$((PASS+1)); else echo "FAIL  $1"; FAIL=$((FAIL+1)); fi; }
login() { # login <jar> <email> → kode HTTP
  local jar="$1" email="$2" tok code
  rm -f "$jar"
  tok=$(curl -s -c "$jar" "$BASE/admin/login" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
  code=$(curl -s -b "$jar" -c "$jar" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/login" \
    --data-urlencode "_csrf=$tok" --data-urlencode "email=$email" --data-urlencode "pass=SandiUji-2026!")
  echo "$code"
}
# pdfq <SQL> → satu kolom dari DB demo (CLI, dari akar repo)
pdfq() { (cd "$ROOT" && "$PHP" -r 'require "app/bootstrap.php"; echo db()->query($argv[1])->fetchColumn();' "$1" 2>/dev/null); }
# phpq <kode> → jalankan kode PHP di akar repo; kode dikirim base64 supaya tanda kutip aman
phpq() { (cd "$ROOT" && "$PHP" -r 'require "app/bootstrap.php"; eval(base64_decode($argv[1]));' "$(printf '%s' "$1" | base64 | tr -d '\n')" 2>/dev/null); }
spooln() { find "$ROOT/data/mail-spool" -name '*.eml' 2>/dev/null | wc -l; }
# unduh <jar> <url> <nama> → simpan isi + header; cetak "kode"
unduh() { curl -s -b "$1" -D "$D/$3.hdr" -o "$D/$3.pdf" -w '%{http_code}' "$BASE$2"; }
hd() { grep -i "^$1:" "$D/$2.hdr" | tr -d '\r' | sed 's/^[^:]*: //'; }
validasi() { # validitas struktur PDF tanpa pustaka: kepala, ekor, katalog, jumlah halaman = $2
  local f="$D/$1.pdf"
  head -c 8 "$f" | grep -aq '^%PDF-1\.' && tail -c 6 "$f" | grep -aq '%%EOF$' && [ "$(grep -ac '^<</Type /Page$' "$f")" = "$2" ] && grep -aq '^/Count '"$2"'$' "$f" && grep -aq '^startxref$' "$f"
}

echo "═══ A. Keutuhan vendor & pelindung berkas ═══"
chk "vendor utuh (tests/vendor-check.php: 5 vendor termasuk FPDF)" "$("$PHP" "$ROOT/tests/vendor-check.php" >/dev/null 2>&1 && echo 1 || echo 0)"
for u in /app/lib/fpdf/fpdf.php /app/lib/fpdf/font/helvetica.json /app/pdf.php /tests/test-pdf-e2e.sh; do
  chk "tak dilayani lewat web (404): $u" "$([ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE$u")" = "404" ] && echo 1 || echo 0)"
done
chk "FPDF 1.9.0 termuat: kelas FPDF + 14 font inti terdaftar" "$(phpq 'echo (class_exists("FPDF") && FPDF::VERSION === "1.9" && count(glob("app/lib/fpdf/font/*.json")) === 14) ? 1 : 0;' | grep -q 1 && echo 1 || echo 0)"

echo "═══ B. Unduhan faktur ═══"
chk "login DIREKTUR" "$([ "$(login "$CJ" admin@mhutu.test)" = "302" ] && echo 1 || echo 0)"
INV=$(pdfq "SELECT MIN(id) FROM invoices")
NOMINV=$(pdfq "SELECT number FROM invoices WHERE id=$INV")
chk "tanpa login → 302 ke login (bukan PDF)" "$([ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/admin/invoice/$INV/pdf")" = "302" ] && echo 1 || echo 0)"
chk "faktur: 200" "$([ "$(unduh "$CJ" "/admin/invoice/$INV/pdf" faktur)" = "200" ] && echo 1 || echo 0)"
chk "faktur: Content-Type application/pdf" "$([ "$(hd content-type faktur)" = "application/pdf" ] && echo 1 || echo 0)"
chk "faktur: unduhan (attachment) + nama ASCII dari nomor" "$(hd content-disposition faktur | grep -q "^attachment; filename=\"Faktur-[A-Za-z0-9._-]*\.pdf\"$" && echo 1 || echo 0)"
chk "faktur: tanpa cache + nosniff + Content-Length = ukuran berkas" "$(hd cache-control faktur | grep -q 'no-store' && [ "$(hd x-content-type-options faktur)" = "nosniff" ] && [ "$(hd content-length faktur)" = "$(wc -c < "$D/faktur.pdf" | tr -d ' ')" ] && echo 1 || echo 0)"
chk "faktur: struktur PDF sah, 1 halaman" "$(validasi faktur 1 && echo 1 || echo 0)"
chk "faktur: memuat nomor, judul, rupiah" "$(grep -aq "(Faktur $NOMINV)\|FAKTUR \\\\(INVOICE\\\\)" "$D/faktur.pdf" && grep -aq "(Rp [0-9.]*)" "$D/faktur.pdf" && echo "$NOMINV" | grep -qF -f <(grep -ao "(INV-[A-Za-z0-9-]*)" "$D/faktur.pdf" | tr -d '()') && echo 1 || echo 0)"
chk "faktur: metadata (judul, pembuat MHUTU) + kop badan usaha" "$(grep -aq 'Diterbitkan' "$D/faktur.pdf" && grep -aq 'PT MHUTU' "$D/faktur.pdf" && grep -aq '/Creator' "$D/faktur.pdf" && echo 1 || echo 0)"
if command -v qpdf >/dev/null 2>&1; then chk "faktur: qpdf --check bersih (pembaca umum)" "$(qpdf --check "$D/faktur.pdf" 2>&1 | grep -q 'No syntax or stream encoding errors' && echo 1 || echo 0)"; fi
if command -v pdftotext >/dev/null 2>&1; then
  pdftotext -layout "$D/faktur.pdf" "$D/faktur.txt"
  chk "faktur: teks Indonesia tampil (pdftotext: FAKTUR, nomor, — , Subtotal)" "$(grep -q 'FAKTUR (INVOICE)' "$D/faktur.txt" && grep -qF "$NOMINV" "$D/faktur.txt" && grep -q 'Subtotal' "$D/faktur.txt" && grep -q '—' "$D/faktur.txt" && echo 1 || echo 0)"
fi
chk "faktur tercatat di audit (INVOICE_PDF)" "$([ "$(pdfq "SELECT COUNT(*) FROM audit_events WHERE actionCode='INVOICE_PDF'")" = "1" ] && echo 1 || echo 0)"

echo "═══ C. Kwitansi + lampiran email ═══"
M0=$(phpq 'echo setting("mail_mode");'); F0=$(phpq 'echo setting("mail_from");')   # disimpan untuk dipulihkan
phpq 'save_setting("mail_mode","spool"); save_setting("mail_from","kirim@mhutu.test"); settings_reset();' >/dev/null
B1=$(pdfq "SELECT id FROM bookings ORDER BY id LIMIT 1")
T=$(curl -s -b "$CJ" -c "$CJ" "$BASE/admin/pembayaran/new" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
S0=$(spooln)
chk "catat pembayaran (POST ber-CSRF) → 302" "$([ "$(curl -s -b "$CJ" -o /dev/null -w '%{http_code}' -X POST "$BASE/admin/pembayaran/save" --data-urlencode "_csrf=$T" --data-urlencode "bookingId=$B1" --data-urlencode "amount=1000000" --data-urlencode "channel=transfer_bca" --data-urlencode "providerRef=PDF-UJI-1")" = "302" ] && echo 1 || echo 0)"
RCP=$(pdfq "SELECT MAX(id) FROM receipts")
NOMRCP=$(pdfq "SELECT number FROM receipts WHERE id=$RCP")
chk "kwitansi: 200 + Content-Type + nama berkas" "$([ "$(unduh "$CJ" "/admin/pembayaran/kwitansi/$RCP/pdf" kwitansi)" = "200" ] && [ "$(hd content-type kwitansi)" = "application/pdf" ] && hd content-disposition kwitansi | grep -q "^attachment; filename=\"Kwitansi-[A-Za-z0-9._-]*\.pdf\"$" && echo 1 || echo 0)"
chk "kwitansi: struktur sah + memuat judul, nomor, jumlah, terbilang, gambar QR" "$(validasi kwitansi 1 && grep -aq 'KWITANSI PEMBAYARAN' "$D/kwitansi.pdf" && grep -aqF "$NOMRCP" "$D/kwitansi.pdf" && grep -aq '(Rp 1.000.000)' "$D/kwitansi.pdf" && grep -aq 'Terbilang: satu juta rupiah' "$D/kwitansi.pdf" && [ "$(grep -ac '^/Subtype /Image$' "$D/kwitansi.pdf")" = "1" ] && echo 1 || echo 0)"
chk "kwitansi: tak menyegel status (bukan 'BELUM SAH') bila terkonsiliasi" "$(! grep -aq 'BELUM SAH' "$D/kwitansi.pdf" && echo 1 || echo 0)"
if command -v qpdf >/dev/null 2>&1; then chk "kwitansi: qpdf --check bersih" "$(qpdf --check "$D/kwitansi.pdf" 2>&1 | grep -q 'No syntax or stream encoding errors' && echo 1 || echo 0)"; fi
if command -v pdftotext >/dev/null 2>&1; then
  pdftotext -layout "$D/kwitansi.pdf" "$D/kwitansi.txt"
  chk "kwitansi: teks Indonesia tampil (pdftotext: KWITANSI, terbilang, Meterai)" "$(grep -q 'KWITANSI PEMBAYARAN' "$D/kwitansi.txt" && grep -q 'satu juta rupiah' "$D/kwitansi.txt" && grep -q 'Meterai' "$D/kwitansi.txt" && echo 1 || echo 0)"
fi
chk "kwitansi tercatat di audit (RECEIPT_PDF), tanpa PDF_GAGAL" "$([ "$(pdfq "SELECT COUNT(*) FROM audit_events WHERE actionCode='RECEIPT_PDF'")" = "1" ] && [ "$(pdfq "SELECT COUNT(*) FROM audit_events WHERE actionCode='PDF_GAGAL'")" = "0" ] && echo 1 || echo 0)"
NEW=$(find "$ROOT/data/mail-spool" -name '*.eml' -newer "$D/faktur.hdr" 2>/dev/null | head -1)
chk "email kwitansi: pesan baru masuk ke spool (tanpa pengiriman nyata)" "$([ "$(spooln)" -gt "$S0" ] && [ -n "$NEW" ] && echo 1 || echo 0)"
if [ -n "$NEW" ]; then
  EML=$(tr -d '\r' < "$NEW")
  chk "email kwitansi: bagian application/pdf + nama lampiran Kwitansi-<nomor>.pdf" "$(echo "$EML" | grep -q '^Content-Type: application/pdf;' && echo "$EML" | grep -q "filename=.*Kwitansi-[A-Za-z0-9._-]*\.pdf" && echo 1 || echo 0)"
  chk "email kwitansi: lampiran didekodekan base64 → PDF" "$(echo "$EML" | awk '/^Content-Type: application\/pdf/{f=1;next} f&&/^$/{g=1;next} g&&/^--/{exit} g{printf "%s",$0}' | base64 -d 2>/dev/null | head -c 8 | grep -q '^%PDF-1\.' && echo 1 || echo 0)"
  chk "email kwitansi: badan HTML tetap ada (multipart/mixed)" "$(echo "$EML" | grep -q '^Content-Type: multipart/mixed' && echo "$EML" | grep -q '^Content-Type: multipart/alternative' && echo 1 || echo 0)"
else
  chk "email kwitansi: bagian application/pdf" "0"; chk "email kwitansi: lampiran PDF" "0"; chk "email kwitansi: multipart/mixed" "0"
fi

echo "═══ D. Tepi: id tak ada / jelek / tenant lain / peran ═══"
chk "invoice tak ada → 404 HTML (bukan PDF)" "$([ "$(curl -s -b "$CJ" -o "$D/t1.out" -w '%{http_code}' "$BASE/admin/invoice/999999/pdf")" = "404" ] && ! head -c 4 "$D/t1.out" | grep -q '%PDF' && echo 1 || echo 0)"
chk "kwitansi tak ada → 404 HTML" "$([ "$(curl -s -b "$CJ" -o "$D/t2.out" -w '%{http_code}' "$BASE/admin/pembayaran/kwitansi/999999/pdf")" = "404" ] && ! head -c 4 "$D/t2.out" | grep -q '%PDF' && echo 1 || echo 0)"
chk "tanpa id → 404" "$([ "$(curl -s -b "$CJ" -o /dev/null -w '%{http_code}' "$BASE/admin/invoice/pdf")" = "404" ] && [ "$(curl -s -b "$CJ" -o /dev/null -w '%{http_code}' "$BASE/admin/pembayaran/kwitansi/pdf")" = "404" ] && echo 1 || echo 0)"
chk "id bukan angka (…/abc/pdf) → bukan PDF" "$(! curl -s -b "$CJ" "$BASE/admin/invoice/abc/pdf" | head -c 4 | grep -q '%PDF' && echo 1 || echo 0)"
phpq "\$p=public_id(); db()->prepare(\"INSERT INTO receipts (publicId, tenantId, bookingId, number, channel, amount, currency, receivedAt, verificationStatus) VALUES (?,2,$B1,'RCP-TENANT-LAIN','tunai',5,'IDR','2027-01-02 11:00:00','reconciled')\")->execute([\$p]); echo db()->query(\"SELECT id FROM receipts WHERE number='RCP-TENANT-LAIN'\")->fetchColumn();" > "$D/tid"
TID=$(cat "$D/tid" 2>/dev/null | tail -c 12 | tr -dc '0-9')
if [ -n "$TID" ]; then
  chk "kwitansi tenant lain (tenantId=2) → 404" "$([ "$(curl -s -b "$CJ" -o /dev/null -w '%{http_code}' "$BASE/admin/pembayaran/kwitansi/$TID/pdf")" = "404" ] && echo 1 || echo 0)"
else
  chk "kwitansi tenant lain (tenantId=2) → 404" "0"
fi
phpq "db()->exec(\"DELETE FROM receipts WHERE number='RCP-TENANT-LAIN'\");" >/dev/null
chk "login FINANCE" "$([ "$(login "$CJ2" staf@mhutu.test)" = "302" ] && echo 1 || echo 0)"
chk "FINANCE boleh mengunduh faktur (sama seperti halamannya)" "$([ "$(unduh "$CJ2" "/admin/invoice/$INV/pdf" staf)" = "200" ] && head -c 4 "$D/staf.pdf" | grep -q '%PDF' && echo 1 || echo 0)"
chk "audit bertambah tepat 1 (unduhan FINANCE) — INVOICE_PDF = 2" "$([ "$(pdfq "SELECT COUNT(*) FROM audit_events WHERE actionCode='INVOICE_PDF'")" = "2" ] && echo 1 || echo 0)"

echo "═══ E. Tautan di panel ═══"
FP=$(curl -s -b "$CJ" "$BASE/admin/invoice/$INV")
chk "halaman faktur: tombol Unduh PDF + tombol Cetak" "$(echo "$FP" | grep -q "href=\"[^\"]*/invoice/$INV/pdf\">Unduh PDF" && echo "$FP" | grep -q 'window.print()' && echo 1 || echo 0)"
chk "daftar tagihan: tautan PDF di tiap baris" "$([ "$(curl -s -b "$CJ" "$BASE/admin/invoice" | grep -c '/pdf">PDF</a>')" -ge 1 ] && echo 1 || echo 0)"
PL=$(curl -s -b "$CJ" "$BASE/admin/pembayaran")
chk "daftar pembayaran: tautan Kwitansi PDF + kolom aksi" "$(echo "$PL" | grep -q "/pembayaran/kwitansi/$RCP/pdf\">Kwitansi PDF" && echo "$PL" | grep -c 'Kwitansi PDF' | grep -qv '^0$' && echo 1 || echo 0)"

echo "═══ F. Pemulihan ═══"
phpq "save_setting('mail_mode', '$M0'); save_setting('mail_from', '$F0'); settings_reset();" >/dev/null
chk "pengaturan email demo dipulihkan (mode $M0)" "$([ "$(phpq 'echo setting("mail_mode");')" = "$M0" ] && [ "$(phpq 'echo setting("mail_from");')" = "$F0" ] && echo 1 || echo 0)"
rm -rf "$D" "$CJ" "$CJ2"
echo "================================"
echo "HASIL UJI PDF: $PASS PASS, $FAIL FAIL"
exit $FAIL
