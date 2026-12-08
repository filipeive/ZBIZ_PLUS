#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# ZBIZ+ Enterprise Suite — Construtor do Pacote Offline-First para Windows (.zip)
# Gera dist/releases/zbiz-plus-windows-offline.zip pronto para pen drive com:
#   - Aplicação limpa + vendor (--no-dev) + assets compilados (public/build)
#   - Runtime PHP 8.4.28 x64 portátil para Windows (runtime/php) + php.ini + cacert.pem
#   - Instalador install-windows.bat, iniciar-servidor.bat e sincronizar-agora.bat
# ==============================================================================

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT_DIR="${ROOT_DIR}/dist/releases"
OUT_ZIP="${OUT_DIR}/zbiz-plus-windows-offline.zip"

PHP_WIN_VERSION="8.4.28"
PHP_WIN_ZIP_NAME="php-${PHP_WIN_VERSION}-nts-Win32-vs17-x64.zip"
PHP_WIN_URL="https://windows.php.net/downloads/releases/${PHP_WIN_ZIP_NAME}"
PHP_WIN_SHA256="c1f9280588b7b6ad7b518969022f0b0175f106fab9d0639ad0e4ce7cd47ac1ed"

PHP_CACHE_DIR="/tmp/zbiz-win-php-cache"
PHP_CACHE_ZIP="${PHP_CACHE_DIR}/${PHP_WIN_ZIP_NAME}"
CACERT_CACHE="${PHP_CACHE_DIR}/cacert.pem"

echo "=============================================================================="
echo "  ZBIZ+ — Gerar Pacote Offline-First Windows (${OUT_ZIP})"
echo "=============================================================================="

# 1. Garantir assets compilados
if [ ! -f "${ROOT_DIR}/public/build/manifest.json" ]; then
    echo "[1/6] public/build/manifest.json ausente; executando npm run build..."
    (cd "${ROOT_DIR}" && npm run build)
else
    echo "[1/6] Assets compilados detetados em public/build/."
fi

# 2. Obter PHP 8.4.28 Windows portátil + cacert.pem
mkdir -p "${PHP_CACHE_DIR}" "${OUT_DIR}"

if [ -f "${PHP_CACHE_ZIP}" ]; then
    ACTUAL_SHA="$(sha256sum "${PHP_CACHE_ZIP}" | awk '{print $1}')"
    if [ "${ACTUAL_SHA}" != "${PHP_WIN_SHA256}" ]; then
        echo "  ! Hash divergente na cache local (${ACTUAL_SHA}); a transferir novamente..."
        rm -f "${PHP_CACHE_ZIP}"
    fi
fi

if [ ! -f "${PHP_CACHE_ZIP}" ]; then
    echo "[2/6] A transferir PHP ${PHP_WIN_VERSION} (Windows x64 NTS)..."
    PHP_CACHE_PART="${PHP_CACHE_ZIP}.part"
    if [ -f "${PHP_CACHE_ZIP}" ]; then
        rm -f "${PHP_CACHE_ZIP}"
    fi
    curl -fSL --http1.1 -C - --retry 6 --retry-delay 2 --speed-limit 2048 --speed-time 20 -A "Mozilla/5.0" "${PHP_WIN_URL}" -o "${PHP_CACHE_PART}"
    ACTUAL_SHA="$(sha256sum "${PHP_CACHE_PART}" | awk '{print $1}')"
    if [ "${ACTUAL_SHA}" != "${PHP_WIN_SHA256}" ]; then
        echo "ERRO: SHA256 inválido para ${PHP_WIN_ZIP_NAME}!"
        echo "  Esperado: ${PHP_WIN_SHA256}"
        echo "  Obtido:   ${ACTUAL_SHA}"
        rm -f "${PHP_CACHE_PART}"
        exit 1
    fi
    mv "${PHP_CACHE_PART}" "${PHP_CACHE_ZIP}"
else
    echo "[2/6] PHP ${PHP_WIN_VERSION} Windows já em cache (SHA256 verificado)."
fi

if [ ! -s "${CACERT_CACHE}" ]; then
    echo "  -> A transferir cacert.pem..."
    if ! curl -fsSL "https://curl.se/ca/cacert.pem" -o "${CACERT_CACHE}"; then
        if [ -f "/etc/ssl/certs/ca-certificates.crt" ]; then
            echo "  ! Falha ao transferir curl.se/ca/cacert.pem; usando fallback do sistema."
            cp "/etc/ssl/certs/ca-certificates.crt" "${CACERT_CACHE}"
        else
            echo "ERRO: Não foi possível obter cacert.pem."
            exit 1
        fi
    fi
fi

# 3. Criar staging limpo
STAGE_PARENT="$(mktemp -d /tmp/zbiz-win-pkg-XXXXXX)"
cleanup() {
    rm -rf "${STAGE_PARENT}"
}
trap cleanup EXIT

STAGE_APP="${STAGE_PARENT}/ZBIZ_PLUS"
mkdir -p "${STAGE_APP}"

echo "[3/6] A copiar ficheiros limpos da aplicação..."
rsync -a \
    --exclude='bootstrap/cache/*.php' \
    --exclude='database/*.sqlite' \
    --exclude='database/*.sqlite-journal' \
    --exclude='public/storage' \
    --exclude='public/downloads/*.exe' \
    --exclude='public/downloads/*.deb' \
    --exclude='public/downloads/*.AppImage' \
    --include='app/***' \
    --include='bootstrap/***' \
    --include='config/***' \
    --include='database/***' \
    --include='lang/***' \
    --include='public/***' \
    --include='resources/***' \
    --include='routes/***' \
    --include='artisan' \
    --include='composer.json' \
    --include='composer.lock' \
    --include='.env.example' \
    --include='install-windows.bat' \
    --include='iniciar-servidor.bat' \
    --include='sincronizar-agora.bat' \
    --exclude='*' \
    "${ROOT_DIR}/" "${STAGE_APP}/"

mkdir -p \
    "${STAGE_APP}/storage/app/public" \
    "${STAGE_APP}/storage/framework/cache/data" \
    "${STAGE_APP}/storage/framework/sessions" \
    "${STAGE_APP}/storage/framework/views" \
    "${STAGE_APP}/storage/logs" \
    "${STAGE_APP}/bootstrap/cache"

for gitkeep_dir in \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
do
    : > "${STAGE_APP}/${gitkeep_dir}/.gitkeep"
done

# 4. Instalar dependências Composer (--no-dev)
echo "[4/6] A preparar vendor/ (--no-dev --optimize-autoloader)..."
if [ -x "/home/fdev-ms/.local/php84/php" ] && [ -f "/home/fdev-ms/.local/php84/composer.phar" ]; then
    COMPOSER_BIN=("/home/fdev-ms/.local/php84/php" "/home/fdev-ms/.local/php84/composer.phar")
elif [ -x "/home/fdev-ms/.local/php84/composer" ]; then
    COMPOSER_BIN=("/home/fdev-ms/.local/php84/composer")
elif command -v composer &>/dev/null; then
    COMPOSER_BIN=("$(command -v composer)")
else
    echo "ERRO: Composer não encontrado."
    exit 1
fi

if [ -d "${ROOT_DIR}/vendor" ]; then
    cp -a "${ROOT_DIR}/vendor" "${STAGE_APP}/vendor"
    COMPOSER_DISABLE_NETWORK=1 "${COMPOSER_BIN[@]}" install \
        --working-dir="${STAGE_APP}" \
        --no-dev --optimize-autoloader --no-interaction --no-scripts --prefer-dist
else
    "${COMPOSER_BIN[@]}" install \
        --working-dir="${STAGE_APP}" \
        --no-dev --optimize-autoloader --no-interaction --no-scripts --prefer-dist
fi

for prune_sub in docs pages plugins build; do
    rm -rf "${STAGE_APP}/vendor/almasaeed2010/adminlte/${prune_sub}"
done

# 5. Extrair PHP Windows portátil + configurar php.ini + verificar DLLs
echo "[5/6] A configurar runtime PHP ${PHP_WIN_VERSION} portátil para Windows..."
WIN_PHP_DIR="${STAGE_APP}/runtime/php"
mkdir -p "${WIN_PHP_DIR}"
unzip -q "${PHP_CACHE_ZIP}" -d "${WIN_PHP_DIR}"
cp "${CACERT_CACHE}" "${WIN_PHP_DIR}/cacert.pem"

REQUIRED_DLLS=(
    php_curl.dll
    php_fileinfo.dll
    php_gd.dll
    php_intl.dll
    php_mbstring.dll
    php_openssl.dll
    php_pdo_mysql.dll
    php_pdo_sqlite.dll
    php_sqlite3.dll
    php_zip.dll
)
for dll in "${REQUIRED_DLLS[@]}"; do
    if [ ! -f "${WIN_PHP_DIR}/ext/${dll}" ]; then
        echo "ERRO: Extensão obrigatória ausente em runtime/php/ext/: ${dll}"
        exit 1
    fi
done

python3 - "${WIN_PHP_DIR}" "${STAGE_APP}" <<'PY'
import os
import re
import sys

win_php_dir, stage_app = sys.argv[1], sys.argv[2]
ini_src = os.path.join(win_php_dir, "php.ini-production")
ini_dst = os.path.join(win_php_dir, "php.ini")

with open(ini_src, "r", encoding="utf-8", errors="replace") as f:
    ini = f.read()

replacements = [
    (r'(?m)^;?\s*extension_dir\s*=\s*"ext"', 'extension_dir = "ext"'),
    (r'(?m)^;?\s*memory_limit\s*=.*$', 'memory_limit = 512M'),
    (r'(?m)^;?\s*max_execution_time\s*=.*$', 'max_execution_time = 180'),
    (r'(?m)^;?\s*upload_max_filesize\s*=.*$', 'upload_max_filesize = 32M'),
    (r'(?m)^;?\s*post_max_size\s*=.*$', 'post_max_size = 36M'),
    (r'(?m)^;?\s*date\.timezone\s*=.*$', 'date.timezone = Africa/Maputo'),
    (r'(?m)^;?\s*curl\.cainfo\s*=.*$', 'curl.cainfo = "runtime\\php\\cacert.pem"'),
    (r'(?m)^;?\s*openssl\.cafile\s*=.*$', 'openssl.cafile = "runtime\\php\\cacert.pem"'),
]
for pat, rep in replacements:
    ini = re.sub(pat, lambda _m, r=rep: r, ini)

for ext in ("curl", "fileinfo", "gd", "intl", "mbstring", "openssl", "pdo_mysql", "pdo_sqlite", "sqlite3", "zip"):
    ini = re.sub(rf'(?m)^;\s*extension={ext}\b', f'extension={ext}', ini)

with open(ini_dst, "w", encoding="utf-8", newline="\r\n") as f:
    f.write(ini)

for bat in ("install-windows.bat", "iniciar-servidor.bat", "sincronizar-agora.bat"):
    p = os.path.join(stage_app, bat)
    with open(p, "r", encoding="utf-8") as f:
        text = f.read().replace("\r\n", "\n").replace("\r", "\n")
    with open(p, "w", encoding="utf-8", newline="\r\n") as f:
        f.write(text)

readme = """==============================================================================
ZBIZ+ ENTERPRISE SUITE - INSTALACAO OFFLINE-FIRST NO WINDOWS
==============================================================================

Este pacote ja inclui o PHP 8.4 portatil em runtime\\php\\ e todas as dependencias
necessarias para rodar localmente em SQLite sem precisar de XAMPP ou MySQL.

PASSOS PARA INSTALAR NA REPOGRAFIA:
1. Extraia a pasta ZBIZ_PLUS para C:\\ZBIZ_PLUS
2. Clique com o botao direito em install-windows.bat -> "Executar como administrador"
   (para registar a sincronizacao automatica de 10 em 10 minutos no Windows).
3. Escolha a Opcao [1] e informe:
   - URL da Nuvem: prima ENTER (https://zbizplus.online/api/sync/ingest)
   - Token / Chave da Nuvem: a sua chave (ex: ZBIZ-6RFM-N62H-KKMG-DPHI)
   - Modo de sincronizacao: [A] Automatica ou [M] Manual
   - Licenca: informe a chave ZBIZ-... (se tiver internet na instalacao) ou
     o caminho do ficheiro .lic (se estiver 100% offline).
4. Apos concluir, abra pelo atalho da Area de Trabalho:
   - "ZBIZ+ Sistema Local" (http://127.0.0.1:8000/login)
   - "ZBIZ+ Sincronizar Nuvem" (envia vendas/stock manualmente quando quiser)

NOTA SOBRE WINDOWS:
Se o Windows indicar falta de VCRUNTIME140.dll ao abrir o php.exe, instale
o pacote oficial "Microsoft Visual C++ Redistributable x64 (2015-2022)".

Suporte Fdsmultiservices: (+258) 86 213 4230 | fdsmultiservices@gmail.com
"""
with open(os.path.join(stage_app, "LEIA-ME-WINDOWS.txt"), "w", encoding="utf-8", newline="\r\n") as f:
    f.write(readme)
PY

# 6. Empacotar ZIP final
echo "[6/6] A gerar ${OUT_ZIP}..."
rm -f "${OUT_ZIP}"
(cd "${STAGE_PARENT}" && zip -rq "${OUT_ZIP}" "ZBIZ_PLUS")

echo "✓ Pacote gerado com sucesso: ${OUT_ZIP}"
ls -lh "${OUT_ZIP}"
