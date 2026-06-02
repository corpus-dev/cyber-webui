#!/usr/bin/env bash
# Скрипт для одноразової міграції з itarmybox-webui (ADSS) на cyber-webui (CDSS)
# Після міграції повернення до ADSS неможливе.
set -euo pipefail

NEW_WEBUI_DIR="/var/www/html/cyberbox-webui"
OLD_WEBUI_DIR="/var/www/html/itarmybox-webui"
GITHUB_REPO="https://github.com/corpus-dev/cyber-webui.git"
CDSS_INSTALL_URL="https://raw.githubusercontent.com/corpus-dev/CDSS/main/install.sh"
CDSS_BIN_DIR="/opt/cybercorps/bin"

echo "=== Міграція з itarmybox-webui на cyber-webui ==="
echo "⚠️  Це одноразова міграція. Повернення до ADSS неможливе."
echo ""

if [ ! -d "$OLD_WEBUI_DIR" ]; then
    echo "❌ itarmybox-webui не знайдено в $OLD_WEBUI_DIR"
    exit 1
fi

# 1. Зупинити старі сервіси
echo "[1/7] Зупинка старих сервісів..."
sudo systemctl stop itarmybox-root-helper.socket 2>/dev/null || true
sudo systemctl stop 'itarmybox-root-helper@*' 2>/dev/null || true
sudo systemctl disable itarmybox-root-helper.socket 2>/dev/null || true

# 2. Видалити старі systemd-одиниці
echo "[2/7] Видалення старих systemd-одиниць..."
for unit in \
    itarmybox-root-helper.socket \
    itarmybox-root-helper@.service \
    itarmybox-distress-autotune.service \
    itarmybox-distress-autotune.timer \
    itarmybox-distress-autotune-safety.service \
    itarmybox-distress-autotune-safety.timer \
    itarmybox-distress-bps-collector.service \
    itarmybox-distress-bps-collector.timer \
    itarmybox-system-health.service \
    itarmybox-system-health.timer \
    itarmybox-wifi-txpower.service; do
    sudo rm -f "/etc/systemd/system/$unit" 2>/dev/null || true
done
sudo systemctl daemon-reload

# 3. Зберегти старі налаштування
echo "[3/7] Резервне копіювання..."
BACKUP_DIR="/tmp/itarmybox-backup-$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"
if [ -f "$OLD_WEBUI_DIR/VERSION" ]; then
    cp "$OLD_WEBUI_DIR/VERSION" "$BACKUP_DIR/"
fi
if [ -d "/opt/itarmy/services" ]; then
    cp -r "/opt/itarmy/services" "$BACKUP_DIR/" 2>/dev/null || true
fi

# 4. Міграція state-файлів
echo "[4/7] Міграція state-файлів..."
mkdir -p "${NEW_WEBUI_DIR}/var/state"
if [ -f "/opt/itarmy/distress-autotune.json" ]; then
    cp "/opt/itarmy/distress-autotune.json" "${NEW_WEBUI_DIR}/var/state/distress-autotune.json" 2>/dev/null || true
fi
if [ -f "/opt/itarmy/wifi-txpower.json" ]; then
    cp "/opt/itarmy/wifi-txpower.json" "${NEW_WEBUI_DIR}/var/state/wifi-txpower.json" 2>/dev/null || true
fi
if [ -d "/opt/itarmy/services" ]; then
    mkdir -p "/opt/cybercorps/services"
    cp -r "/opt/itarmy/services"/* "/opt/cybercorps/services/" 2>/dev/null || true
fi

# 5. Клонувати або оновити cyber-webui
echo "[5/7] Встановлення cyber-webui..."
if [ -d "$NEW_WEBUI_DIR" ]; then
    echo "⚠️  $NEW_WEBUI_DIR вже існує. Оновлюємо..."
    cd "$NEW_WEBUI_DIR"
    git pull 2>/dev/null || true
else
    sudo mkdir -p "$(dirname "$NEW_WEBUI_DIR")"
    cd "$(dirname "$NEW_WEBUI_DIR")"
    sudo git clone "$GITHUB_REPO" "$NEW_WEBUI_DIR"
fi

# 6. Встановити або оновити CDSS
echo "[6/7] Встановлення/оновлення CDSS..."
if [ ! -d "$CDSS_BIN_DIR" ] || [ -z "$(ls -A "$CDSS_BIN_DIR" 2>/dev/null)" ]; then
    echo "Встановлення CDSS..."
    if command -v curl &>/dev/null; then
        curl -sL "$CDSS_INSTALL_URL" | sudo bash -s
    elif command -v wget &>/dev/null; then
        wget -qO- "$CDSS_INSTALL_URL" | sudo bash -s
    else
        echo "⚠️  Не знайдено curl або wget. Встановіть CDSS вручну:"
        echo "   curl -sL $CDSS_INSTALL_URL | sudo bash -s"
    fi
else
    echo "CDSS вже встановлено."
fi

# 7. Встановити нові systemd-одиниці та налаштувати nginx
echo "[7/7] Встановлення нових systemd-одиниць..."
sudo bash "${NEW_WEBUI_DIR}/systemd/install-root-helper.sh"
sudo systemctl daemon-reload
sudo systemctl enable --now cyberbox-root-helper.socket 2>/dev/null || true
sudo systemctl enable --now cyberbox-distress-autotune.timer 2>/dev/null || true
sudo systemctl enable --now cyberbox-distress-bps-collector.timer 2>/dev/null || true
sudo systemctl enable --now cyberbox-system-health.timer 2>/dev/null || true
sudo systemctl enable cyberbox-wifi-txpower.service 2>/dev/null || true

# Налаштувати nginx
echo "... налаштування nginx"
if [ -f "/etc/nginx/sites-enabled/default" ]; then
    sudo sed -i 's|root /var/www/html/itarmybox-webui|root /var/www/html/cyberbox-webui|g' /etc/nginx/sites-enabled/default 2>/dev/null || true
    sudo sed -i 's|/itarmybox-webui|/cyberbox-webui|g' /etc/nginx/sites-enabled/default 2>/dev/null || true
fi
sudo cp "${NEW_WEBUI_DIR}/nginx.conf" /etc/nginx/sites-available/cyberbox-webui 2>/dev/null || true
if [ ! -f "/etc/nginx/sites-enabled/cyberbox-webui" ]; then
    sudo ln -sf /etc/nginx/sites-available/cyberbox-webui /etc/nginx/sites-enabled/ 2>/dev/null || true
fi
sudo nginx -t && sudo systemctl reload nginx 2>/dev/null || echo "⚠️  Перевірте конфігурацію nginx вручну"

echo ""
echo "✅ Міграцію завершено!"
echo "📁 Резервна копія: $BACKUP_DIR"
echo ""
echo "⚠️  Важливо: отримайте новий Corpus ID у боті @corps_statistics_bot"
echo "   та введіть його на сторінці налаштувань."
