#!/bin/bash

echo "START UPDATE"
set -euo pipefail

REPO_DIR="/var/www/html/cyberbox-webui"
GITHUB_REPO="https://github.com/corpus-dev/cyber-webui.git"
BRANCH_STATE_FILE="/tmp/cyber-webui-update-branch.txt"
GITHUB_BRANCH="main"
INSTALL_ROOT_HELPER_SCRIPT="$REPO_DIR/systemd/install-root-helper.sh"
GIT_BIN="/usr/bin/git"
CDSS_INSTALL_URL="https://raw.githubusercontent.com/corpus-dev/CDSS/main/install.sh"
CDSS_BIN_DIR="/opt/cybercorps/bin"

ensure_cdss_installed() {
  if [ ! -d "$CDSS_BIN_DIR" ] || [ -z "$(ls -A "$CDSS_BIN_DIR" 2>/dev/null)" ]; then
    echo "CDSS not found. Installing CDSS..."
    if command -v curl &>/dev/null; then
      curl -sL "$CDSS_INSTALL_URL" | sudo bash -s
    elif command -v wget &>/dev/null; then
      wget -qO- "$CDSS_INSTALL_URL" | sudo bash -s
    else
      echo "Error: neither curl nor wget found. Please install CDSS manually:"
      echo "  curl -sL $CDSS_INSTALL_URL | sudo bash -s"
      exit 1
    fi
    echo "CDSS installation complete."
  else
    echo "CDSS already installed at $CDSS_BIN_DIR"
  fi
}

git_safe() {
  "$GIT_BIN" -c "safe.directory=$REPO_DIR" "$@"
}

refresh_webui_systemd_units() {
  if [ -x "$INSTALL_ROOT_HELPER_SCRIPT" ] || [ -f "$INSTALL_ROOT_HELPER_SCRIPT" ]; then
    echo "Refreshing WebUI systemd units ..."
    /usr/bin/env bash "$INSTALL_ROOT_HELPER_SCRIPT"
    echo "DONE! WebUI systemd units refreshed."
  else
    echo "Skip WebUI systemd refresh: $INSTALL_ROOT_HELPER_SCRIPT not found."
  fi
}

persist_selected_branch() {
  printf '%s\n' "$GITHUB_BRANCH" > "$BRANCH_STATE_FILE"
}

if [ -n "${CYBERBOX_UPDATE_BRANCH:-}" ]; then
  requested_branch="$(printf '%s' "$CYBERBOX_UPDATE_BRANCH" | tr -d ' \t\r\n')"
  if [ "$requested_branch" = "main" ] || [ "$requested_branch" = "dev" ]; then
    GITHUB_BRANCH="$requested_branch"
  fi
elif [ -f "$BRANCH_STATE_FILE" ]; then
  saved_branch="$(tr -d ' \t\r\n' < "$BRANCH_STATE_FILE" 2>/dev/null || true)"
  if [ "$saved_branch" = "main" ] || [ "$saved_branch" = "dev" ]; then
    GITHUB_BRANCH="$saved_branch"
  fi
fi

ensure_cdss_installed

cd "$REPO_DIR"

current_version="$(tr -d ' \t\r\n' < VERSION 2>/dev/null || true)"
if [ -z "$current_version" ]; then
  current_version="unknown"
fi
echo "Current version: $current_version"
echo "Selected branch: $GITHUB_BRANCH"

git_safe fetch "$GITHUB_REPO" "$GITHUB_BRANCH"

github_version="$(git_safe show FETCH_HEAD:VERSION 2>/dev/null | tr -d ' \t\r\n' || true)"
if [ -z "$github_version" ]; then
  echo "Cannot read VERSION from $GITHUB_REPO ($GITHUB_BRANCH), update aborted."
  exit 1
fi
echo "GitHub version: $github_version"

if [ "$GITHUB_BRANCH" != "dev" ]; then
  if [ "$github_version" = "$current_version" ]; then
    echo "Version is the same, update skipped."
    persist_selected_branch
    refresh_webui_systemd_units
    exit 0
  fi

  latest_version="$(printf '%s\n%s\n' "$current_version" "$github_version" | sort -V | tail -n 1)"
  if [ "$latest_version" != "$github_version" ]; then
    echo "GitHub version is not newer, update skipped."
    persist_selected_branch
    refresh_webui_systemd_units
    exit 0
  fi
else
  echo "Dev branch selected: version comparison disabled, update will run."
fi

echo "Updating to version $github_version ..."
git_safe reset --hard FETCH_HEAD
git_safe clean -fd -e var/
persist_selected_branch

refresh_webui_systemd_units

# Ensure CDSS service files are valid after update
CDSS_SERVICE_DIR="/opt/cybercorps/services"
SERVICE_EXAMPLES="${REPO_DIR}/services_example"
echo "Checking CDSS service files..."
for svc in mhddos distress; do
  target="${CDSS_SERVICE_DIR}/${svc}.service"
  if [ ! -s "${target}" ] && [ -f "${SERVICE_EXAMPLES}/${svc}.service" ]; then
    echo "  Restoring ${svc}.service from template..."
    cp "${SERVICE_EXAMPLES}/${svc}.service" "${target}"
  fi
  sed -i 's/--source adss/--source cyberbox/g' "${target}" 2>/dev/null || true
done
# Ensure x100.service exists
x100_target="${CDSS_SERVICE_DIR}/x100.service"
if [ ! -s "${x100_target}" ]; then
  echo "  Creating x100.service..."
  if [ -f "${SERVICE_EXAMPLES}/x100.service" ]; then
    cp "${SERVICE_EXAMPLES}/x100.service" "${x100_target}"
  fi
fi
# Re-run cdss to regenerate ExecStart with parameters
if [ -x "$CDSS_BIN_DIR/cdss" ]; then
  echo "Regenerating CDSS service configurations..."
  "$CDSS_BIN_DIR/cdss" 2>/dev/null || true
fi
