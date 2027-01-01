#!/bin/bash
# ═══════════════════════════════════════════════════════════════
# MHUTU — deploy isi repo → $HOME/public_html
# ═══════════════════════════════════════════════════════════════
# Aman untuk instalasi produksi. TIDAK menyentuh:
#   config.php          (kredensial DB hasil installer)
#   data/*.sqlite*      (database SQLite produksi/demo)
#   data/uploads/ data/logs/ data/cache/  (file runtime)
#   .git/               (repo internal)
# Tanda deploy sukses: $DEST/.last-deploy.txt
#
# Rollback 1-klik: SEBELUM menyalin versi baru, isi public_html
# diarsipkan ke $HOME/mhutu-releases/<timestamp>/ (retensi 5 rilis).
# Pemulihan: /bin/bash .cpanel/rollback.sh [id]
set -euo pipefail

REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DEST="$HOME/public_html"
REL="$HOME/mhutu-releases"

cd "$REPO"
mkdir -p "$DEST"

COMMIT="$(git rev-parse --short HEAD 2>/dev/null || echo unknown)"

# ═══ Arsipkan rilis aktif SEBELUM deploy (rollback 1-klik) ═══
if [ -d "$DEST/app" ] && [ -f "$DEST/index.php" ]; then
    TS="$(date +%Y%m%d-%H%M%S)"
    SNAP="$REL/$TS"
    mkdir -p "$SNAP"
    if command -v rsync >/dev/null 2>&1; then
        rsync -a \
            --exclude='.git/' \
            --exclude='.github/' \
            --exclude='.cpanel/' \
            --exclude='docs/' \
            --exclude='config.php' \
            --exclude='*.sqlite' \
            --exclude='*.sqlite-journal' \
            --exclude='*.sqlite-wal' \
            --exclude='*.sqlite-shm' \
            --exclude='data/uploads/' \
            --exclude='data/logs/' \
            --exclude='data/cache/' \
            --exclude='data/backup/' \
            --exclude='.last-deploy.txt' \
            "$DEST/" "$SNAP/"
    else
        # Fallback tanpa rsync — salin eksplisit per item (tanpa wildcard)
        for item in index.php install.php migrate.php cek-mhutu.php config-sample.php .htaccess app admin assets data lang themes views api; do
            [ -e "$DEST/$item" ] || continue
            if [ -d "$DEST/$item" ]; then
                mkdir -p "$SNAP/$item"
                cp -a "$DEST/$item/." "$SNAP/$item/"
            else
                cp -a "$DEST/$item" "$SNAP/$item"
            fi
        done
    fi
    printf 'MHUTU arsip rilis %s (sebelum deploy commit %s)\n' "$TS" "$COMMIT" > "$SNAP/.release-info.txt"
    # Retensi: simpan 5 arsip terbaru
    ls -1d "$REL"/20* 2>/dev/null | sort -r | tail -n +6 | while read -r old; do
        rm -rf "$old"
    done
    echo "deploy: rilis aktif diarsipkan → mhutu-releases/$TS (rollback: .cpanel/rollback.sh $TS)"
fi

printf 'MHUTU deploy %s | commit %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$COMMIT" > "$DEST/.last-deploy.txt"

# ═══ Salin versi baru ═══
if command -v rsync >/dev/null 2>&1; then
    rsync -a \
        --exclude='.git/' \
        --exclude='.github/' \
        --exclude='.cpanel/' \
        --exclude='docs/' \
        --exclude='config.php' \
        --exclude='*.sqlite' \
        --exclude='*.sqlite-journal' \
        --exclude='*.sqlite-wal' \
        --exclude='*.sqlite-shm' \
        --exclude='data/uploads/' \
        --exclude='data/logs/' \
        --exclude='data/cache/' \
        --exclude='data/backup/' \
        "$REPO/" "$DEST/"
    MODE="rsync"
else
    # Fallback tanpa rsync: salin EKSPLISIT per item (tanpa wildcard!)
    for item in index.php install.php migrate.php cek-mhutu.php config-sample.php .htaccess app admin assets data lang themes views api; do
        [ -e "$item" ] || continue
        if [ -d "$item" ]; then
            mkdir -p "$DEST/$item"
            cp -a "$item/." "$DEST/$item/"
        else
            cp -a "$item" "$DEST/"
        fi
    done
    MODE="cp-fallback"
fi

echo "DEPLOY OK | mode $MODE | commit $COMMIT | $REPO → $DEST"
