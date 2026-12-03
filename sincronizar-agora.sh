#!/usr/bin/env bash
set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "${SCRIPT_DIR}"

if [ -x "${SCRIPT_DIR}/runtime/php/php" ]; then
    PHP_BIN="${SCRIPT_DIR}/runtime/php/php"
elif [ -x "${HOME}/.local/php84/php" ]; then
    PHP_BIN="${HOME}/.local/php84/php"
elif command -v php &>/dev/null; then
    PHP_BIN="$(command -v php)"
else
    echo "[ERRO] PHP não encontrado. Execute ./install-linux.sh primeiro."
    exit 1
fi

echo "=============================================================================="
echo "       ZBIZ+ — SINCRONIZAÇÃO MANUAL PARA A NUVEM (zbizplus.online)"
echo "=============================================================================="
"${PHP_BIN}" artisan zbiz:sync-push
