#!/bin/bash
# MHUTU — Uji end-to-end EMAIL (v3.5.0): mode spool/off/SMTP, SMTP tiruan, kegagalan SMTP,
# kait kwitansi, peran DIREKTUR, CSRF, pelindung berkas. TIDAK ada pengiriman nyata.
# Prasyarat: server uji hidup (php -S 127.0.0.1:8077 router.php), DB demo
#   (php tests/setup-demo.php --force), akun admin@mhutu.test / staf@mhutu.test.
#   Jalankan: bash tests/test-mail-e2e.sh          (PHP=/jalur/php bila php tidak di PATH)
set -u
BASE="${BASE:-http://127.0.0.1:8077}"
PHP="${PHP:-php}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
CJ="/tmp/mhutu-cookies-mail.txt"; CJ2="/tmp/mhutu-cookies-mail-staf.txt"
PORT=2525; OUT=/tmp/mhutu-fake-smtp.json; SLOG=/tmp/mhutu-fake-smtp.log
SMTP_PID=""
rm -f "$CJ" "$CJ2" "$OUT"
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
tokof() { curl -s -b "$CJ" -c "$CJ" "$BASE/admin/pengaturan" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//'; }
# mailset <mode> <host> <port> <secure> <user> [pass] → kode HTTP
mailset() {
  local t; t=$(tokof)
  if [ "${6:-}" = "" ]; then
    curl -s -b "$CJ" -c "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/pengaturan/email" \
      --data-urlencode "_csrf=$t" --data-urlencode "mail_mode=$1" --data-urlencode "smtp_host=$2" \
      --data-urlencode "smtp_port=$3" --data-urlencode "smtp_secure=$4" --data-urlencode "smtp_user=$5" \
      --data-urlencode "mail_from=kirim@mhutu.test" --data-urlencode "mail_from_name=MHUTU Uji"
  else
    curl -s -b "$CJ" -c "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/pengaturan/email" \
      --data-urlencode "_csrf=$t" --data-urlencode "mail_mode=$1" --data-urlencode "smtp_host=$2" \
      --data-urlencode "smtp_port=$3" --data-urlencode "smtp_secure=$4" --data-urlencode "smtp_user=$5" \
      --data-urlencode "smtp_pass=$6" --data-urlencode "mail_from=kirim@mhutu.test" --data-urlencode "mail_from_name=MHUTU Uji"
  fi
}
# testsend <to> → "status · log #N" (dari kotak hasil di halaman)
testsend() {
  local t; t=$(tokof)
  curl -s -b "$CJ" -c "$CJ" -X POST "$BASE/admin/pengaturan/email-uji" --data-urlencode "_csrf=$t" --data-urlencode "to=$1" \
    | grep -o '<strong>[a-z]*</strong> · log #[0-9]*' | head -1 | sed 's/<[^>]*>//g'
}
# mailq <SQL> → hasil satu kolom dari DB demo (CLI, dari akar repo)
mailq() { (cd "$ROOT" && "$PHP" -r 'require "app/bootstrap.php"; echo db()->query($argv[1])->fetchColumn();' "$1" 2>/dev/null); }
# phpq <kode> → jalankan kode PHP di akar repo (mis. phpq 'echo mail_mode();'); kode dikirim
# base64 supaya tanda kutip di dalamnya tak mengganggu
phpq() { (cd "$ROOT" && "$PHP" -r 'require "app/bootstrap.php"; eval(base64_decode($argv[1]));' "$(printf '%s' "$1" | base64 | tr -d '\n')" 2>/dev/null); }
spooln() { find "$ROOT/data/mail-spool" -name '*.eml' 2>/dev/null | wc -l; }
cleanup() { [ -n "$SMTP_PID" ] && kill "$SMTP_PID" 2>/dev/null; }
trap cleanup EXIT

echo "═══ A. Perlindungan berkas & keutuhan vendor ═══"
for u in /data/mail-spool/.htaccess /data/logs/app.log /data/mhutu.sqlite /app/lib/PHPMailer/src/PHPMailer.php \
         /app/lib/PHPMailer/composer.json "/tests/setup-demo.php?--force" /tests/fake-smtp.php; do
  chk "tak dilayani lewat web (404): $u" "$([ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE$u")" = "404" ] && echo 1 || echo 0)"
done
chk "berkas vendor utuh (tests/vendor-check.php: SHA-256 + hash blob Git)" "$("$PHP" "$ROOT/tests/vendor-check.php" >/dev/null 2>&1 && echo 1 || echo 0)"
chk "config.php demo tak tersentuh oleh permintaan web ke setup-demo" "$([ "$(mailq "SELECT COUNT(*) FROM users")" -ge "2" ] && echo 1 || echo 0)"
chk "tabel mail_log ada + migrasi 0008 tercatat" "$([ "$(mailq "SELECT COUNT(*) FROM migrations WHERE mid='0008_mail_log'")" = "1" ] && echo 1 || echo 0)"

echo "═══ B. Halaman pengaturan + peran ═══"
chk "login DIREKTUR" "$([ "$(login "$CJ" admin@mhutu.test)" = "302" ] && echo 1 || echo 0)"
chk "login FINANCE" "$([ "$(login "$CJ2" staf@mhutu.test)" = "302" ] && echo 1 || echo 0)"
P=$(curl -s -b "$CJ" "$BASE/admin/pengaturan")
chk "pengaturan: panel Email & SMTP + uji + log" "$(echo "$P" | grep -q 'Email &amp; SMTP' && echo "$P" | grep -q 'Kirim Email Uji' && echo "$P" | grep -q 'Catatan Pengiriman' && echo 1 || echo 0)"
chk "pengaturan: menyebut PHPMailer 7.5.3" "$(echo "$P" | grep -q 'PHPMailer <code>7.5.3</code>' && echo 1 || echo 0)"
chk "tanpa token → 419 (ubah)" "$([ "$(curl -s -b "$CJ" -o /dev/null -w '%{http_code}' -X POST "$BASE/admin/pengaturan/email" --data-urlencode "mail_mode=off")" = "419" ] && echo 1 || echo 0)"
chk "tanpa token → 419 (uji)" "$([ "$(curl -s -b "$CJ" -o /dev/null -w '%{http_code}' -X POST "$BASE/admin/pengaturan/email-uji" --data-urlencode "to=x@y.z")" = "419" ] && echo 1 || echo 0)"
T2=$(curl -s -b "$CJ2" -c "$CJ2" "$BASE/admin/pengaturan" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
chk "FINANCE dengan token sah → 403 (ubah)" "$([ "$(curl -s -b "$CJ2" -o /dev/null -w '%{http_code}' -X POST "$BASE/admin/pengaturan/email" --data-urlencode "_csrf=$T2" --data-urlencode "mail_mode=off")" = "403" ] && echo 1 || echo 0)"
chk "FINANCE dengan token sah → 403 (uji)" "$([ "$(curl -s -b "$CJ2" -o /dev/null -w '%{http_code}' -X POST "$BASE/admin/pengaturan/email-uji" --data-urlencode "_csrf=$T2" --data-urlencode "to=x@y.z")" = "403" ] && echo 1 || echo 0)"
chk "penolakan tercatat di audit (MAIL_SETTINGS_DENY)" "$([ "$(mailq "SELECT COUNT(*) FROM audit_events WHERE actionCode='MAIL_SETTINGS_DENY'")" -ge "2" ] && echo 1 || echo 0)"
chk "FINANCE: tak ada tombol simpan/kirim (hanya lihat)" "$(P2=$(curl -s -b "$CJ2" "$BASE/admin/pengaturan"); echo "$P2" | grep -q 'Hanya DIREKTUR yang boleh mengubah' && ! echo "$P2" | grep -q '>KIRIM EMAIL UJI<' && echo 1 || echo 0)"

echo "═══ C. Validasi isian + sandi tak bocor ═══"
chk "simpan sah (mode spool) → 200 + pesan tersimpan" "$([ "$(mailset spool 127.0.0.1 2525 none userku)" = "200" ] && curl -s -b "$CJ" "$BASE/admin/pengaturan" | grep -q 'mode aktif: <strong>spool' && echo 1 || echo 0)"
chk "sandi tersimpan di DB" "$([ "$(mailset spool 127.0.0.1 2525 none userku 'Sandi-Rahasia-123')" = "200" ] && [ "$(mailq "SELECT value FROM settings WHERE key='smtp_pass'")" = "Sandi-Rahasia-123" ] && echo 1 || echo 0)"
P=$(curl -s -b "$CJ" "$BASE/admin/pengaturan")
chk "sandi TIDAK pernah dirender di HTML" "$(echo "$P" | grep -q 'Sandi-Rahasia-123' && echo 0 || echo 1)"
chk "field sandi kosong + penanda 'sudah tersimpan'" "$(echo "$P" | grep -q 'name="smtp_pass" value=""' && echo "$P" | grep -q 'sudah tersimpan' && echo 1 || echo 0)"
R=$(t=$(tokof); curl -s -b "$CJ" -X POST "$BASE/admin/pengaturan/email" --data-urlencode "_csrf=$t" --data-urlencode "mail_mode=hack" --data-urlencode "smtp_host=evil host;rm -rf" --data-urlencode "smtp_port=99999" --data-urlencode "smtp_secure=x" --data-urlencode "mail_from=bukan email")
chk "isian tak valid dilewati + dijelaskan" "$(echo "$R" | grep -q 'Sebagian isian dilewati' && echo 1 || echo 0)"
chk "nilai lama tetap setelah isian tak valid" "$([ "$(mailq "SELECT value FROM settings WHERE key='mail_mode'")" = "spool" ] && [ "$(mailq "SELECT value FROM settings WHERE key='smtp_port'")" = "2525" ] && echo 1 || echo 0)"

echo "═══ D. Mode SPOOL (bawaan) — tanpa pengiriman nyata ═══"
mailset spool 127.0.0.1 2525 none userku >/dev/null   # tanpa field sandi → sandi tak berubah
chk "field sandi kosong = sandi tak diubah" "$([ "$(mailq "SELECT value FROM settings WHERE key='smtp_pass'")" = "Sandi-Rahasia-123" ] && echo 1 || echo 0)"
rm -rf "$ROOT/data/mail-spool"; N0=$(mailq "SELECT COUNT(*) FROM mail_log WHERE status='spooled'")
S=$(testsend "spool@contoh.id")
chk "uji → spooled" "$(echo "$S" | grep -q '^spooled · log #' && echo 1 || echo 0)"
F=$(find "$ROOT/data/mail-spool" -name '*.eml' 2>/dev/null | head -1)
chk "1 berkas .eml ditulis ke data/mail-spool" "$([ "$(spooln)" = "1" ] && [ -n "$F" ] && echo 1 || echo 0)"
M=$(tr -d '\r' < "$F")   # baris MIME berakhiran CRLF → buang CR agar jangkar $ cocok
chk ".eml: header To, From, Subject, multipart" "$(grep -q '^To: spool@contoh.id$' <<<"$M" && grep -q '^From: MHUTU Uji <kirim@mhutu.test>$' <<<"$M" && grep -q '^Subject: ' <<<"$M" && grep -q '^Content-Type: multipart/alternative' <<<"$M" && echo 1 || echo 0)"
chk ".eml: tanpa header Bcc/CC, X-Mailer = MHUTU" "$(! grep -qi '^Bcc:\|^Cc:' <<<"$M" && grep -q '^X-Mailer: MHUTU$' <<<"$M" && echo 1 || echo 0)"
chk ".htaccess penolak ikut dibuat di folder spool" "$([ -f "$ROOT/data/mail-spool/.htaccess" ] && grep -q 'Require all denied' "$ROOT/data/mail-spool/.htaccess" && echo 1 || echo 0)"
chk "log: 1 baris spooled, penerima & pengirim tercatat" "$([ "$(mailq "SELECT COUNT(*) FROM mail_log WHERE status='spooled'")" = "$((N0 + 1))" ] && [ "$(mailq "SELECT senderName || '/' || senderRole FROM mail_log WHERE toEmail='spool@contoh.id' ORDER BY id DESC LIMIT 1")" = "Admin Uji/DIREKTUR" ] && echo 1 || echo 0)"
chk "kirim sukses TIDAK membanjiri audit trail (hanya mail_log)" "$([ "$(mailq "SELECT COUNT(*) FROM audit_events WHERE actionCode='MAIL_SEND'")" = "0" ] && echo 1 || echo 0)"
L=$(curl -s -b "$CJ" "$BASE/admin/pengaturan")
chk "log tampil di halaman: baris spool@contoh.id (spooled)" "$(echo "$L" | grep -q '<td>spool@contoh.id</td>' && echo "$L" | tr '\n' ' ' | grep -q 'spool@contoh.id</td> *<td>[^<]*</td> *<td>spool</td> *<td><span class="chip warn">spooled' && echo 1 || echo 0)"
# Alamat tak valid / hasil injeksi header ditolak di RUTE (sebelum mail_send): tak ada .eml, tak ada baris log.
# Penolakan di dalam mail_send() sendiri (mis. bila dipanggil dari kode lain) diuji di tests/unit/MailTest.php.
N0=$(mailq "SELECT COUNT(*) FROM mail_log")
T=$(t=$(tokof); curl -s -b "$CJ" -X POST "$BASE/admin/pengaturan/email-uji" --data-urlencode "_csrf=$t" --data-urlencode "to=bukan-email")
chk "uji ke alamat tak valid → ditolak di rute, tanpa keluaran (.eml & log tak bertambah)" "$(echo "$T" | grep -q 'Alamat email uji tak valid' && ! echo "$T" | grep -q '</strong> · log #' && [ "$(spooln)" = "1" ] && [ "$(mailq "SELECT COUNT(*) FROM mail_log")" = "$N0" ] && echo 1 || echo 0)"
T=$(t=$(tokof); curl -s -b "$CJ" -X POST "$BASE/admin/pengaturan/email-uji" --data-urlencode "_csrf=$t" --data-urlencode $'to=victim@contoh.id\r\nBcc: x@y.z')
chk "injeksi header lewat alamat (CR/LF) → ditolak, tak ada .eml baru" "$(echo "$T" | grep -q 'Alamat email uji tak valid' && [ "$(spooln)" = "1" ] && echo 1 || echo 0)"
chk "tak ada baris log untuk alamat hasil injeksi (ditolak sebelum mail_send)" "$([ "$(mailq "SELECT COUNT(*) FROM mail_log WHERE toEmail LIKE 'victim@contoh.id%'")" = "0" ] && echo 1 || echo 0)"

echo "═══ E. Mode MATI ('off') ═══"
mailset off 127.0.0.1 2525 none userku >/dev/null
chk "mode aktif = off" "$([ "$(phpq 'echo mail_mode();')" = "off" ] && echo 1 || echo 0)"
S=$(testsend "off@contoh.id")
chk "uji → off (hanya tercatat)" "$(echo "$S" | grep -q '^off · log #' && echo 1 || echo 0)"
chk "tanpa .eml baru pada mode off" "$([ "$(spooln)" = "1" ] && echo 1 || echo 0)"

echo "═══ F. Mode SMTP ke SMTP TIRUAN (127.0.0.1:2525, tanpa TLS/auth) ═══"
"$PHP" "$ROOT/tests/fake-smtp.php" $PORT "$OUT" > "$SLOG" 2>&1 &
SMTP_PID=$!
for i in 1 2 3 4 5 6 7 8 9 10; do grep -q "siap" "$SLOG" 2>/dev/null && break; sleep 0.3; done
chk "SMTP tiruan berjalan" "$([ -n "$SMTP_PID" ] && kill -0 "$SMTP_PID" 2>/dev/null && grep -q "siap di 127.0.0.1:$PORT" "$SLOG" && echo 1 || echo 0)"
chk "smtp tanpa host → jatuh ke spool (tak pernah kirim ke sembarang tujuan)" "$([ "$(mailset smtp "" 2525 none '')" = "200" ] && curl -s -b "$CJ" "$BASE/admin/pengaturan" | grep -q 'mode aktif: <strong>spool' && echo 1 || echo 0)"
[ "$(mailset smtp 127.0.0.1 $PORT none '')" = "200" ] || echo "  (gagal menyetel mode smtp)"
S=$(testsend "terima@contoh.id")
chk "uji → sent (SMTP asli ke tiruan)" "$(echo "$S" | grep -q '^sent · log #' && echo 1 || echo 0)"
chk "tiruan menerima 1 pesan: envelope benar" "$("$PHP" -r '$j=json_decode(file_get_contents($argv[1]),true); exit(count($j)===1 && $j[0]["mail_from"]==="MAIL FROM:<kirim@mhutu.test>" && $j[0]["rcpt_to"]===["RCPT TO:<terima@contoh.id>"] ? 0 : 1);' "$OUT" && echo 1 || echo 0)"
chk "pesan: header To/From/Subject + X-Mailer MHUTU + dua bagian MIME" "$("$PHP" -r '$j=json_decode(file_get_contents($argv[1]),true); $d=$j[0]["data"]; exit(str_contains($d,"To: terima@contoh.id\r\n") && str_contains($d,"From: MHUTU Uji <kirim@mhutu.test>\r\n") && str_contains($d,"Subject: Uji pengiriman email") && str_contains($d,"X-Mailer: MHUTU\r\n") && substr_count($d,"Content-Type: text/plain")===1 && substr_count($d,"Content-Type: text/html")===1 ? 0 : 1);' "$OUT" && echo 1 || echo 0)"
chk "pesan: tanpa header Bcc/CC & subjek uji utuh" "$("$PHP" -r '$j=json_decode(file_get_contents($argv[1]),true); $h=explode("\r\n\r\n",$j[0]["data"],2)[0]; exit(!preg_match("/^(Bcc|Cc):/mi",$h) && str_contains($h,"Subject: Uji pengiriman email dari MHUTU") ? 0 : 1);' "$OUT" && echo 1 || echo 0)"
chk "log: status sent, mode smtp, messageId terisi" "$([ "$(mailq "SELECT status || '/' || mode FROM mail_log WHERE toEmail='terima@contoh.id' ORDER BY id DESC LIMIT 1")" = "sent/smtp" ] && [ -n "$(mailq "SELECT messageId FROM mail_log WHERE toEmail='terima@contoh.id' ORDER BY id DESC LIMIT 1")" ] && echo 1 || echo 0)"

echo "═══ G. SMTP gagal → tercatat, tak pernah melempar ═══"
mailset smtp 127.0.0.1 2526 none '' >/dev/null
S=$(testsend "gagal@contoh.id")
chk "port tertutup → failed + keterangan" "$(echo "$S" | grep -q '^failed · log #' && echo 1 || echo 0)"
chk "log: failed dengan pesan 'Could not connect'" "$([ "$(mailq "SELECT status FROM mail_log WHERE toEmail='gagal@contoh.id' ORDER BY id DESC LIMIT 1")" = "failed" ] && [ -n "$(mailq "SELECT error FROM mail_log WHERE toEmail='gagal@contoh.id' AND error LIKE '%Could not connect%'")" ] && echo 1 || echo 0)"
chk "audit: kegagalan kirim tercatat (MAIL_SEND, alamat tersamar, keterangan GAGAL)" "$([ "$(mailq "SELECT COUNT(*) FROM audit_events WHERE actionCode='MAIL_SEND' AND summary LIKE '%ga***@contoh.id%' AND summary LIKE '%GAGAL%'")" -ge "1" ] && echo 1 || echo 0)"
mailset smtp 127.0.0.1 $PORT tls '' >/dev/null
S=$(testsend "tlsgagal@contoh.id")
chk "TLS diminta, tiruan menolak → failed (bukan diam-diam tanpa enkripsi)" "$(echo "$S" | grep -q '^failed · log #' && echo 1 || echo 0)"

echo "═══ H. Kait kwitansi → email jamaah (mode spool) ═══"
mailset spool 127.0.0.1 2525 none '' >/dev/null
R0=$(mailq "SELECT COUNT(*) FROM mail_log WHERE relatedType='Receipt'")
T=$(curl -s -b "$CJ" -c "$CJ" "$BASE/admin/pembayaran/new" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
chk "pencatatan pembayaran tetap sukses (302) dengan email aktif" "$([ "$(curl -s -b "$CJ" -o /dev/null -w '%{http_code}' -X POST "$BASE/admin/pembayaran/save" --data-urlencode "_csrf=$T" --data-urlencode "bookingId=1" --data-urlencode "amount=250000" --data-urlencode "invoiceId=" --data-urlencode "channel=transfer_bca" --data-urlencode "providerRef=TRF-MAIL-1")" = "302" ] && echo 1 || echo 0)"
chk "2 email kwitansi (2 jamaah beremail di booking 1)" "$([ "$(mailq "SELECT COUNT(*) FROM mail_log WHERE relatedType='Receipt'")" = "$((R0 + 2))" ] && echo 1 || echo 0)"
chk "kwitansi: status spooled, subjek 'Kwitansi RCP-…'" "$([ "$(mailq "SELECT COUNT(*) FROM mail_log WHERE relatedType='Receipt' AND status='spooled' AND subject LIKE 'Kwitansi RCP-%'")" -ge "2" ] && echo 1 || echo 0)"
F=$(grep -l "Subject: Kwitansi RCP-" $(find "$ROOT/data/mail-spool" -name '*.eml') 2>/dev/null | head -1)
M=$(tr -d '\r' < "$F")
chk ".eml kwitansi: nama jamaah, nomor kwitansi, jumlah Rp" "$([ -n "$F" ] && grep -q '^To: jamaah[12]@contoh.id$' <<<"$M" && grep -q 'Ahmad Hidayatullah\|Siti Maryam Khadijah' <<<"$M" && grep -q 'Rp 250.000' <<<"$M" && echo 1 || echo 0)"
chk "audit RECEIPT_CREATE mencatat '(kwitansi → email: 2)'" "$([ "$(mailq "SELECT COUNT(*) FROM audit_events WHERE actionCode='RECEIPT_CREATE' AND summary LIKE '%(kwitansi → email: 2)'")" -ge "1" ] && echo 1 || echo 0)"
chk "hitungan di halaman: status 30 hari terisi" "$(curl -s -b "$CJ" "$BASE/admin/pengaturan" | grep -q 'terkirim <strong>1</strong>' && echo 1 || echo 0)"

echo "═══ I. env_file → rahasia SMTP (di luar webroot, tanpa env Apache/FPM) ═══"
ENVF=/tmp/mhutu-envfile-$$.env; CFG=/tmp/mhutu-envcfg-$$.php; EDB=/tmp/mhutu-envfile-$$.sqlite
printf 'MHUTU_SMTP_HOST=envfile.contoh.id\nMHUTU_SMTP_PASS=Sandi-EnvFile\n# komentar = dilewati\n' > "$ENVF"
"$PHP" -r '$c = require $argv[1] . "/config-sample.php"; $c["installed"] = true; $c["debug"] = false; $c["db"]["driver"] = "sqlite"; $c["db"]["sqlite_path"] = $argv[2]; $c["env_file"] = $argv[3]; file_put_contents($argv[4], "<?php return " . var_export($c, true) . ";");' "$ROOT" "$EDB" "$ENVF" "$CFG"
R=$("$PHP" -r 'putenv("MHUTU_CONFIG_FILE=" . $argv[1]); chdir($argv[2]); require $argv[2] . "/app/bootstrap.php"; echo getenv("MHUTU_SMTP_HOST") . "|" . getenv("MHUTU_SMTP_PASS") . "|" . mail_config()["pass"];' "$CFG" "$ROOT" 2>/dev/null)
chk "env_file: MHUTU_SMTP_HOST/PASS terbaca lewat getenv()" "$([ "$R" = "envfile.contoh.id|Sandi-EnvFile|Sandi-EnvFile" ] && echo 1 || echo 0)"
R2=$(MHUTU_SMTP_PASS='Sandi-Lingkungan' "$PHP" -r 'putenv("MHUTU_CONFIG_FILE=" . $argv[1]); chdir($argv[2]); require $argv[2] . "/app/bootstrap.php"; echo mail_config()["pass"];' "$CFG" "$ROOT" 2>/dev/null)
chk "environment sungguhan menang atas env_file" "$([ "$R2" = "Sandi-Lingkungan" ] && echo 1 || echo 0)"
rm -f "$ENVF" "$CFG" "$EDB" "$EDB-journal" "$EDB-wal" "$EDB-shm"

echo "═══ J. Kembalikan ke bawaan ═══"
mailset spool "" "" tls '' >/dev/null
chk "mode kembali ke spool, host kosong" "$([ "$(phpq 'echo mail_mode();')" = "spool" ] && [ "$(mailq "SELECT value FROM settings WHERE key='smtp_host'")" = "" ] && echo 1 || echo 0)"
rm -f "$CJ" "$CJ2"

echo "================================"
echo "HASIL UJI EMAIL: $PASS PASS, $FAIL FAIL"
exit $FAIL
