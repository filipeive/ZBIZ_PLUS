#!/usr/bin/env bash

# ==============================================================================
# ZBIZ+ Enterprise Cloud & POS Suite
# Instalador e Configurador Offline-First / Kiosk para Linux
# Desenvolvido por Fdsmultiservices
# Suporte WhatsApp: (+258) 86 213 4230 | Email: fdsmultiservices@gmail.com
# ==============================================================================

set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ICON_PATH="${SCRIPT_DIR}/public/favicon.png"
DESKTOP_DIR="${HOME}/Desktop"
[ -d "${HOME}/Área de Trabalho" ] && DESKTOP_DIR="${HOME}/Área de Trabalho"
APP_DIR="${HOME}/.local/share/applications"
AUTOSTART_DIR="${HOME}/.config/autostart"

mkdir -p "${APP_DIR}" "${AUTOSTART_DIR}" "${DESKTOP_DIR}"

detect_php() {
    if [ -x "${SCRIPT_DIR}/runtime/php/php" ]; then
        echo "${SCRIPT_DIR}/runtime/php/php"
    elif [ -x "${HOME}/.local/php84/php" ]; then
        echo "${HOME}/.local/php84/php"
    elif command -v php &>/dev/null; then
        command -v php
    else
        echo ""
    fi
}

clear
echo "=============================================================================="
echo "       ZBIZ+ ENTERPRISE CLOUD & POS SUITE - MOÇAMBIQUE"
echo "       Instalador Offline-First & Terminal POS (Linux)"
echo "       Desenvolvido por: Fdsmultiservices"
echo "       Suporte Técnico: (+258) 86 213 4230 | fdsmultiservices@gmail.com"
echo "=============================================================================="
echo ""
echo "Escolha a opção de instalação:"
echo ""
echo "  [1] Instalar Servidor Local Offline-First (Recomendado)"
echo "      - Configura SQLite local, migrações, seeders e licença (.lic ou chave)."
echo "      - Sincroniza com https://zbizplus.online quando houver internet ou manualmente."
echo ""
echo "  [2] Configurar Terminal POS Kiosk (Modo App Nativo para Nuvem ou Local)"
echo "      - Cria lançador no Desktop sem barra de navegador ou abas."
echo ""
echo "  [3] Abrir ZBIZ+ Nuvem (https://zbizplus.online) no navegador"
echo "  [4] Sincronizar Dados com a Nuvem Agora (Manual)"
echo "  [5] Desinstalar Terminal e Serviços do ZBIZ+ deste computador"
echo "  [0] Sair"
echo ""
read -rp "Digite a opção desejada [1, 2, 3, 4, 5 ou 0]: " OPTION

case "$OPTION" in
    1)
        echo ""
        echo "--- Instalação de Servidor Local Offline-First ---"
        PHP_BIN="$(detect_php)"
        if [ -z "$PHP_BIN" ]; then
            echo "❌ PHP 8.2+ não encontrado neste sistema."
            echo "   Instale php-cli + extensões (php-sqlite3, php-mbstring, php-xml, php-curl, php-zip) e volte a executar."
            exit 1
        fi
        echo "🔍 PHP detetado: ${PHP_BIN}"

        read -rp "URL da Nuvem para Sync [ENTER = https://zbizplus.online/api/sync/ingest]: " CLOUD_URL
        CLOUD_URL="${CLOUD_URL:-https://zbizplus.online/api/sync/ingest}"

        read -rp "Token / Chave da Nuvem [ENTER = zbiz_sync_default_token]: " CLOUD_TOKEN
        CLOUD_TOKEN="${CLOUD_TOKEN:-zbiz_sync_default_token}"

        echo ""
        echo "Modo de sincronização com a nuvem:"
        echo "  1) Automática quando houver internet (cron a cada 10 min) [Padrão]"
        echo "  2) Apenas Manual (através do atalho 'ZBIZ+ Sincronizar Nuvem')"
        read -rp "Escolha [1 ou 2]: " SYNC_CHOICE
        SYNC_MODE="auto"
        if [ "$SYNC_CHOICE" = "2" ]; then
            SYNC_MODE="manual"
        fi

        echo ""
        read -rp "Opcional: Chave ZBIZ-XXXX... ou caminho de ficheiro .lic [ENTER para pular]: " LIC_INPUT
        LIC_ARGS=()
        if [ -n "$LIC_INPUT" ]; then
            if [ -f "$LIC_INPUT" ]; then
                LIC_ARGS=(--license-file="$LIC_INPUT")
            else
                LIC_ARGS=(--license-key="$LIC_INPUT")
            fi
        fi

        cd "${SCRIPT_DIR}"
        "${PHP_BIN}" artisan zbiz:offline-setup \
            --db=sqlite \
            --cloud-url="${CLOUD_URL}" \
            --sync-token="${CLOUD_TOKEN}" \
            --sync-mode="${SYNC_MODE}" \
            "${LIC_ARGS[@]}"

        if [ "$SYNC_MODE" = "auto" ]; then
            CRON_CMD="*/10 * * * * cd ${SCRIPT_DIR} && ${PHP_BIN} artisan zbiz:sync-push --auto > /dev/null 2>&1"
            if command -v crontab &>/dev/null; then
                (crontab -l 2>/dev/null | grep -Fv "zbiz:sync-push" ; echo "$CRON_CMD") | crontab -
                echo "✅ Sincronização automática agendada no Cron (quando houver internet)!"
            fi
        else
            if command -v crontab &>/dev/null; then
                (crontab -l 2>/dev/null | grep -Fv "zbiz:sync-push") | crontab - || true
            fi
            echo "✅ Modo manual selecionado: execute '${SCRIPT_DIR}/sincronizar-agora.sh' quando quiser sincronizar."
        fi

        # Serviço systemd do utilizador
        SERVICE_DIR="${HOME}/.config/systemd/user"
        mkdir -p "${SERVICE_DIR}"
        cat << EOF > "${SERVICE_DIR}/zbizplus.service"
[Unit]
Description=ZBIZ+ Local Offline-First Server
After=network.target

[Service]
Type=simple
WorkingDirectory=${SCRIPT_DIR}
ExecStart=${PHP_BIN} artisan serve --host=127.0.0.1 --port=8000
Restart=always
RestartSec=5

[Install]
WantedBy=default.target
EOF

        if command -v systemctl &>/dev/null && systemctl --user status &>/dev/null 2>&1; then
            systemctl --user daemon-reload
            systemctl --user enable zbizplus.service
            systemctl --user restart zbizplus.service
            echo "✅ Serviço local ativado via systemd (http://127.0.0.1:8000)!"
        else
            nohup "${PHP_BIN}" artisan serve --host=127.0.0.1 --port=8000 > /dev/null 2>&1 &
            echo "✅ Servidor local iniciado em segundo plano na porta 8000!"
        fi

        LOCAL_ENTRY="[Desktop Entry]
Version=1.0
Type=Application
Name=ZBIZ+ Sistema Local
Comment=Abrir ZBIZ+ Offline-First Local
Exec=xdg-open http://127.0.0.1:8000/login
Icon=${ICON_PATH}
Terminal=false
Categories=Office;Finance;PointOfSale;
"
        SYNC_ENTRY="[Desktop Entry]
Version=1.0
Type=Application
Name=ZBIZ+ Sincronizar Nuvem
Comment=Sincronizar dados locais do ZBIZ+ para a Nuvem
Exec=${SCRIPT_DIR}/sincronizar-agora.sh
Icon=${ICON_PATH}
Terminal=true
Categories=Office;Network;
"
        chmod +x "${SCRIPT_DIR}/sincronizar-agora.sh" 2>/dev/null || true
        echo "$LOCAL_ENTRY" > "${APP_DIR}/zbiz-plus-local.desktop"
        echo "$LOCAL_ENTRY" > "${DESKTOP_DIR}/ZBIZ+ Sistema Local.desktop"
        echo "$SYNC_ENTRY" > "${APP_DIR}/zbiz-plus-sync.desktop"
        echo "$SYNC_ENTRY" > "${DESKTOP_DIR}/ZBIZ+ Sincronizar Nuvem.desktop"
        chmod +x "${APP_DIR}/zbiz-plus-local.desktop" "${DESKTOP_DIR}/ZBIZ+ Sistema Local.desktop" "${APP_DIR}/zbiz-plus-sync.desktop" "${DESKTOP_DIR}/ZBIZ+ Sincronizar Nuvem.desktop"
        if command -v gio &>/dev/null; then
            gio set "${DESKTOP_DIR}/ZBIZ+ Sistema Local.desktop" metadata::trusted true 2>/dev/null || true
            gio set "${DESKTOP_DIR}/ZBIZ+ Sincronizar Nuvem.desktop" metadata::trusted true 2>/dev/null || true
        fi

        echo ""
        echo "✅ Instalação Offline-First concluída! Aceda a: http://127.0.0.1:8000/login"
        ;;

    2)
        echo ""
        echo "--- Configuração do Terminal POS Kiosk ---"
        read -rp "Informe a URL do ZBIZ+ [ENTER para Nuvem: https://zbizplus.online/login]: " TARGET_URL
        TARGET_URL="${TARGET_URL:-https://zbizplus.online/login}"

        echo ""
        echo "Formato de exibição:"
        echo "  1) Modo App Nativo (Janela limpa, barra de título compacta) [Padrão]"
        echo "  2) Modo Kiosk Total (Tela inteira travada para caixa)"
        read -rp "Escolha [1 ou 2]: " MODE_CHOICE
        MODE_CHOICE="${MODE_CHOICE:-1}"

        read -rp "Deseja iniciar automaticamente ao ligar o computador? [S/n]: " AUTOSTART_CHOICE
        AUTOSTART_CHOICE="${AUTOSTART_CHOICE:-S}"

        BROWSER=""
        for cand in google-chrome chromium-browser chromium brave-browser msedge firefox; do
            if command -v "$cand" &>/dev/null; then
                BROWSER="$cand"
                break
            fi
        done

        if [ -z "$BROWSER" ]; then
            echo "❌ Nenhum navegador compatível encontrado (Chrome/Chromium/Firefox)."
            exit 1
        fi

        if [ "$MODE_CHOICE" = "2" ]; then
            EXEC_CMD="${BROWSER} --kiosk ${TARGET_URL} --kiosk-printing --no-first-run --disable-pinch"
        elif [ "$BROWSER" = "firefox" ]; then
            EXEC_CMD="firefox --kiosk ${TARGET_URL}"
        else
            EXEC_CMD="${BROWSER} --app=${TARGET_URL} --no-first-run"
        fi

        DESKTOP_ENTRY="[Desktop Entry]
Version=1.0
Type=Application
Name=ZBIZ+ Terminal POS
Comment=Terminal de Venda e Gestão Empresarial ZBIZ+
Exec=${EXEC_CMD}
Icon=${ICON_PATH}
Terminal=false
StartupNotify=true
Categories=Office;Finance;PointOfSale;
"
        echo "$DESKTOP_ENTRY" > "${APP_DIR}/zbiz-plus.desktop"
        echo "$DESKTOP_ENTRY" > "${DESKTOP_DIR}/ZBIZ+ Terminal POS.desktop"
        chmod +x "${APP_DIR}/zbiz-plus.desktop" "${DESKTOP_DIR}/ZBIZ+ Terminal POS.desktop"
        if command -v gio &>/dev/null; then
            gio set "${DESKTOP_DIR}/ZBIZ+ Terminal POS.desktop" metadata::trusted true 2>/dev/null || true
        fi

        if [[ "$AUTOSTART_CHOICE" =~ ^[Ss]$ ]]; then
            echo "$DESKTOP_ENTRY" > "${AUTOSTART_DIR}/zbiz-plus.desktop"
            chmod +x "${AUTOSTART_DIR}/zbiz-plus.desktop"
        fi

        echo "✅ Terminal POS configurado para ${TARGET_URL}!"
        ;;

    3)
        xdg-open "https://zbizplus.online" 2>/dev/null || echo "Abra no navegador: https://zbizplus.online"
        ;;

    4)
        "${SCRIPT_DIR}/sincronizar-agora.sh"
        ;;

    5)
        "${SCRIPT_DIR}/uninstall-linux.sh"
        ;;

    *)
        echo "Encerrado."
        exit 0
        ;;
esac
