#!/bin/bash
# ═══════════════════════════════════════════════════════════════
# MHUTU — Rollback 1-klik
# ═══════════════════════════════════════════════════════════════
# Memulihkan public_html dari arsip rilis yang dibuat otomatis oleh
# .cpanel/deploy.sh (folder $HOME/mhutu-releases/<timestamp>).
#
# Pemakaian di terminal cPanel:
#   /bin/bash .cpanel/rollback.sh            ← daftar arsip + pakai terbaru bila yakin
#   /bin/bash .cpanel/rollback.sh 20261225-101500   ← restore rilis spesifik
#   /bin/bash .cpanel/rollback.sh --ya       ← restore TERBARU tanpa konfirmasi
#
# Aman: config.php, data/uploads/, data/logs/, data/cache/, data/*.sqlite
# dan .git/ TIDAK PERNAH ditimpa oleh restore.
set -euo pipefail

DEST="$HOME/public_html"
REL="$HOME/mhutu-releases"

if [ ! -d "$REL" ]; then
    echo "rollback: belum ada arsip — deploy.sh baru membuat arsip pada deploy berikutnya."
    exit 1
fi

mapfile -t SNAP < <(ls -1d "$REL"/20* 2>/dev/null | sort -r)
if [ "${#SNAP[@]}" -eq 0 ]; then
    echo "rollback: arsip kosong."
    exit 1
fi

echo "Arsip rilis tersedia:"
i=1
for s in "${SNAP[@]}"; do
    info="$(cat "$s/.release-info.txt" 2>/dev/null || echo "(tanpa info)")"
    echo "  [$i] $(basename "$s") — $info"
    i=$((i + 1))
done

TARGET=""
if [ "${1:-}" = "--ya" ]; then
    TARGET="${SNAP[0]}"
elif [ -n "${1:-}" ] && [ -d "$REL/$1" ]; then
    TARGET="$REL/$1"
else
    printf 'Pilih nomor arsip untuk restore [1-%d] (kosongkan = batal): ' "${#SNAP[@]}"
    read -r pick
    [ -z "$pick" ] && { echo "rollback: dibatalkan."; exit 0; }
    case "$pick" in
        *[!0-9]*) echo "rollback: pilihan tidak valid."; exit 1 ;;
    esac
    [ "$pick" -ge 1 ] && [ "$pick" -le "${#SNAP[@]}" ] || { echo "rollback: nomor di luar jangkauan."; exit 1; }
    TARGET="${SNAP[$((pick - 1))]}"
fi

echo "Restore dari: $(basename "$TARGET")"

# Salin isi arsip → public_html (tanpa menyentuh runtime)
for item in index.php install.php migrate.php cek-mhutu.php config-sample.php .htaccess app admin assets data lang themes views api; do
    [ -e "$TARGET/$item" ] || continue
    if [ -d "$TARGET/$item" ]; then
        mkdir -p "$DEST/$item"
        cp -a "$TARGET/$item/." "$DEST/$item/"
    else
        cp -a "$TARGET/$item" "$DEST/"
    fi
done

printf 'MHUTU rollback %s dari %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$(basename "$TARGET")" > "$DEST/.last-deploy.txt"
echo "ROLLBACK OK — config.php, data/uploads, data/logs tetap utuh."
