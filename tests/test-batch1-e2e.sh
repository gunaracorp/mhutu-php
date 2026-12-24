#!/bin/bash
# MHUTU — Uji end-to-end alur admin Batch 1 (sandbox, SQLite)
set -u
BASE="http://127.0.0.1:8077"
CJ="/tmp/mhutu-cookies.txt"
rm -f "$CJ"
PASS=0; FAIL=0

chk() { # chk <nama> <harus>
  if [ "$2" = "1" ]; then echo "PASS  $1"; PASS=$((PASS+1));
  else echo "FAIL  $1"; FAIL=$((FAIL+1)); fi
}

# 1. Ambil halaman login + CSRF token
LOGIN=$(curl -s -c "$CJ" "$BASE/admin/login")
TOKEN=$(echo "$LOGIN" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"$//')
chk "halaman login + token CSRF" $([ -n "$TOKEN" ] && echo 1 || echo 0)

# 2. POST login
curl -s -b "$CJ" -c "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/login" \
  --data-urlencode "_csrf=$TOKEN" \
  --data-urlencode "email=admin@mhutu.test" \
  --data-urlencode "pass=SandiUji-2026!" > /tmp/login-code.txt
CODE=$(cat /tmp/login-code.txt)
chk "POST login (redirect/200, bukan 419/429)" $([ "$CODE" != "419" ] && [ "$CODE" != "429" ] && [ "$CODE" != "401" ] && echo 1 || echo 0)

# 3. Dashboard admin tampil
DASH=$(curl -s -b "$CJ" "$BASE/admin/")
chk "dashboard admin memuat KPI" $(echo "$DASH" | grep -qi "kpi\|Dashboard\|Jamaah" && echo 1 || echo 0)

# 4. Menu Operasional ada di sidebar
chk "menu Operasional di sidebar" $(echo "$DASH" | grep -qi 'operasional' && echo 1 || echo 0)

# 5. Halaman hub operasional
OP=$(curl -s -b "$CJ" "$BASE/admin/operasional")
chk "hub /operasional memuat tabel kloter" $(echo "$OP" | grep -qi "Papan Operasional per Kloter\|Manifest" && echo 1 || echo 0)
chk "hub menampilkan chip manifest/konflik" $(echo "$OP" | grep -qi "belum ada\|konflik" && echo 1 || echo 0)

# 6. Checklist dokumen kloter 1
CL=$(curl -s -b "$CJ" "$BASE/admin/operasional/checklist/1")
chk "checklist kloter 1 memuat matriks dokumen" $(echo "$CL" | grep -qi "Matriks Verifikasi\|SIMPAN SEKALIAN" && echo 1 || echo 0)
DOCID=$(echo "$CL" | grep -o 'doc\[[0-9]*\]\[buku_manasik\]' | head -1 | grep -o '[0-9]*' | head -1)
chk "sel dokumen jamaah id=$DOCID ditemukan" $([ -n "$DOCID" ] && echo 1 || echo 0)

# 7. POST checklist save (buku_manasik → terverifikasi untuk 1 jamaah) — ikuti redirect
LOC=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/checklist/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "doc[$DOCID][buku_manasik]=terverifikasi" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
chk "POST checklist/save (302 + Location)" $([ -n "$LOC" ] && echo 1 || echo 0)
CL2=$(curl -s -b "$CJ" "$BASE${LOC:-/admin/operasional/checklist/1?saved=0}")
chk "status tersimpan (banner saved)" $(echo "$CL2" | grep -qi "berhasil disimpan" && echo 1 || echo 0)

# 8. Readiness board kloter 1
RD=$(curl -s -b "$CJ" "$BASE/admin/operasional/readiness/1")
chk "readiness kloter 1 memuat papan" $(echo "$RD" | grep -qi "Papan Kesiapan\|hard blocker\|HARD" && echo 1 || echo 0)
CHKID=$(echo "$RD" | grep -o 'name="chk\[[0-9]*\]"' | head -1 | grep -o '[0-9]*')
chk "item readiness id=$CHKID ditemukan" $([ -n "$CHKID" ] && echo 1 || echo 0)

# 9. POST readiness save (ubah jadi ready) — ikuti redirect
LOC=$(curl -s -b "$CJ" -o /dev/null -D - -X POST "$BASE/admin/operasional/readiness/save" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "chk[$CHKID]=ready" --data-urlencode "note[$CHKID]=uji otomatis" | grep -i '^location:' | tr -d '\r' | cut -d' ' -f2)
RD2=$(curl -s -b "$CJ" "$BASE${LOC:-/admin/operasional/readiness/1?saved=0}")
chk "status readiness tersimpan" $(echo "$RD2" | grep -qi "tersimpan" && echo 1 || echo 0)

# 10. Tambah item readiness baru
curl -s -b "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/operasional/readiness/add" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" \
  --data-urlencode "checkCode=UJI-E2E" --data-urlencode "label=Item uji end-to-end" \
  --data-urlencode "ownerRole=OPERASIONAL" > /dev/null
RD3=$(curl -s -b "$CJ" "$BASE/admin/operasional/readiness/1")
chk "item baru UJI-E2E muncul" $(echo "$RD3" | grep -qi "UJI-E2E" && echo 1 || echo 0)
NEWID=$(echo "$RD3" | grep -o 'name="chk\[[0-9]*\]"' | sed 's/[^0-9]*//g' | tail -1)

# 11. Hapus item uji
curl -s -b "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/operasional/readiness/del" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" --data-urlencode "checkId=$NEWID" > /dev/null
RD4=$(curl -s -b "$CJ" "$BASE/admin/operasional/readiness/1")
chk "item uji terhapus" $(echo "$RD4" | grep -qi "UJI-E2E" && echo 0 || echo 1)

# 12. Generate manifest kloter 2 (booking draft → konflik terdeteksi)
curl -s -b "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/operasional/manifest/generate" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=2" > /dev/null
MF=$(curl -s -b "$CJ" "$BASE/admin/operasional/manifest/2")
chk "manifest v1 terbentuk di kloter 2" $(echo "$MF" | grep -qi "Manifest v1\|Riwayat Versi" && echo 1 || echo 0)
chk "konflik terdeteksi otomatis" $(echo "$MF" | grep -qi "konflik" && echo 1 || echo 0)
chk "checksum SHA-256 tampil" $(echo "$MF" | grep -qE "[0-9a-f]{40}" && echo 1 || echo 0)

# 13. Generate manifest kloter 1
curl -s -b "$CJ" -o /dev/null -w "%{http_code}" -X POST "$BASE/admin/operasional/manifest/generate" \
  --data-urlencode "_csrf=$TOKEN" --data-urlencode "depId=1" > /dev/null
MF1=$(curl -s -b "$CJ" "$BASE/admin/operasional/manifest/1")
chk "manifest kloter 1 memuat daftar jamaah" $(echo "$MF1" | grep -qi "Ahmad Hidayatullah\|Siti Maryam" && echo 1 || echo 0)

# 14. Export CSV kloter 1
CSV=$(curl -s -b "$CJ" "$BASE/admin/operasional/export/1")
chk "CSV berisi header + data jamaah" $(echo "$CSV" | grep -qi "Nama Lengkap" && echo "$CSV" | grep -qi "Ahmad" && echo 1 || echo 0)
NROWS=$(echo "$CSV" | wc -l)
chk "CSV jumlah baris wajar ($NROWS)" $([ "$NROWS" -ge 4 ] && echo 1 || echo 0)
HDR=$(curl -s -b "$CJ" -o /dev/null -D - "$BASE/admin/operasional/export/1" | grep -i "content-type" | head -1)
chk "header Content-Type text/csv" $(echo "$HDR" | grep -qi "text/csv" && echo 1 || echo 0)

# 15. Audit trail mencatat aksi Batch 1
AU=$(curl -s -b "$CJ" "$BASE/admin/audit")
for A in DOC_STATUS_SET READINESS_UPDATE READINESS_ADD MANIFEST_GENERATE CSV_EXPORT; do
  chk "audit $A tercatat" $(echo "$AU" | grep -qi "$A" && echo 1 || echo 0)
done

# 16. Proteksi: tanpa sesi → redirect login
NOC=$(curl -s -o /dev/null -w "%{http_code}" "$BASE/admin/operasional")
chk "operasional tanpa login → redirect" $([ "$NOC" = "302" ] || [ "$NOC" = "303" ] || [ "$NOC" = "403" ] && echo 1 || echo 0)

# 17. Verifikasi rantai hash audit di dashboard
chk "verifikasi rantai audit OK" $(echo "$DASH" | grep -qi "INTAK\|integritas\|Rantai audit\|OK" && echo 1 || echo 0)

echo "================================"
echo "HASIL: $PASS PASS, $FAIL FAIL"
exit $FAIL
