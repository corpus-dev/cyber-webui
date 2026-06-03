#!/usr/bin/env bash
set -euo pipefail

WEBUI_DIR="/var/www/html/cyberbox-webui"
SYSTEMD_DIR="/etc/systemd/system"
CDSS_SERVICE_DIR="/opt/cybercorps/services"
SKIP_ROOT_HELPER_SOCKET_REFRESH="${CYBERBOX_SKIP_ROOT_HELPER_REFRESH:-0}"
WEBUI_STATE_DIR="${WEBUI_DIR}/var/state"
WEBUI_DISTRESS_STATE="${WEBUI_STATE_DIR}/distress-autotune.json"
WEBUI_WIFI_STATE="${WEBUI_STATE_DIR}/wifi-txpower.json"
DISTRESS_DROPIN_DIR="${SYSTEMD_DIR}/distress.service.d"

mkdir -p "${WEBUI_STATE_DIR}"
mkdir -p "${DISTRESS_DROPIN_DIR}"

ln -sf "${WEBUI_DIR}/systemd/cyberbox-root-helper.socket" "${SYSTEMD_DIR}/cyberbox-root-helper.socket"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-root-helper@.service" "${SYSTEMD_DIR}/cyberbox-root-helper@.service"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-distress-bps-collector.service" "${SYSTEMD_DIR}/cyberbox-distress-bps-collector.service"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-distress-bps-collector.timer" "${SYSTEMD_DIR}/cyberbox-distress-bps-collector.timer"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-distress-autotune-safety.service" "${SYSTEMD_DIR}/cyberbox-distress-autotune-safety.service"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-distress-autotune-safety.timer" "${SYSTEMD_DIR}/cyberbox-distress-autotune-safety.timer"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-distress-autotune.service" "${SYSTEMD_DIR}/cyberbox-distress-autotune.service"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-distress-autotune.timer" "${SYSTEMD_DIR}/cyberbox-distress-autotune.timer"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-system-health.service" "${SYSTEMD_DIR}/cyberbox-system-health.service"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-system-health.timer" "${SYSTEMD_DIR}/cyberbox-system-health.timer"
ln -sf "${WEBUI_DIR}/systemd/cyberbox-wifi-txpower.service" "${SYSTEMD_DIR}/cyberbox-wifi-txpower.service"
ln -sf "${WEBUI_DIR}/systemd/distress.service.d/cyberbox-upload-cap.conf" "${DISTRESS_DROPIN_DIR}/cyberbox-upload-cap.conf"

# Create symlinks for CDSS service files to the CDSS service dir
mkdir -p "${CDSS_SERVICE_DIR}"
ln -sf "${CDSS_SERVICE_DIR}/mhddos.service" "${SYSTEMD_DIR}/mhddos.service"
ln -sf "${CDSS_SERVICE_DIR}/distress.service" "${SYSTEMD_DIR}/distress.service"
ln -sf "${CDSS_SERVICE_DIR}/x100.service" "${SYSTEMD_DIR}/x100.service"

systemctl daemon-reload
if [ "$SKIP_ROOT_HELPER_SOCKET_REFRESH" != "1" ]; then
  systemctl enable --now cyberbox-root-helper.socket
else
  echo "Skipping root helper socket refresh for this run."
fi
systemctl enable cyberbox-distress-bps-collector.timer
systemctl restart cyberbox-distress-bps-collector.timer
systemctl enable cyberbox-distress-autotune-safety.timer
systemctl restart cyberbox-distress-autotune-safety.timer
systemctl enable cyberbox-distress-autotune.timer
systemctl restart cyberbox-distress-autotune.timer
systemctl enable cyberbox-system-health.timer
systemctl restart cyberbox-system-health.timer
systemctl enable cyberbox-wifi-txpower.service

echo "Root helper socket is enabled: /run/cyberbox-root-helper.sock"
