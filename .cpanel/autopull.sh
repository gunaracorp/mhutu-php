#!/bin/bash
# ═══════════════════════════════════════════════════════════════
# MHUTU — Auto-pull helper (opsional)
# ═══════════════════════════════════════════════════════════════
# Bila ingin deploy TANPA menekan tombol di cPanel:
# pasang cron di cPanel (CRON Jobs) tiap 15 menit:
#   /bin/bash /home/USER/repositories/mhutu-php/.cpanel/autopull.sh
#
# Script menarik commit terbaru dari origin lalu menjalankan deploy.sh.
# Aman dijalankan berulang (idempoten).
set -euo pipefail

REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO"

BEFORE="$(git rev-parse HEAD 2>/dev/null || echo none)"
git pull --ff-only origin "$(git rev-parse --abbrev-ref HEAD)" >/dev/null 2>&1 || true
AFTER="$(git rev-parse HEAD 2>/dev/null || echo none)"

if [ "$BEFORE" != "$AFTER" ]; then
    echo "autopull: commit baru terdeteksi ($BEFORE → $AFTER) — menjalankan deploy"
    /bin/bash "$REPO/.cpanel/deploy.sh"
else
    echo "autopull: tidak ada perubahan"
fi
