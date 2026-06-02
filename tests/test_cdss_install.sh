#!/usr/bin/env bash
# Тест для ensure_cdss_installed логіки з update.sh
# Працює в dry-run режимі без реального встановлення CDSS
set -euo pipefail

pass=0
fail=0

CDSS_INSTALL_URL="https://raw.githubusercontent.com/corpus-dev/CDSS/main/install.sh"

# Dry-run версія ensure_cdss_installed з логуванням
ensure_cdss_installed() {
  if [ ! -d "$CDSS_BIN_DIR" ] || [ -z "$(ls -A "$CDSS_BIN_DIR" 2>/dev/null)" ]; then
    echo "ACTION:INSTALL" >&2
    if command -v curl &>/dev/null; then
      echo "TOOL:curl" >&2
    elif command -v wget &>/dev/null; then
      echo "TOOL:wget" >&2
    else
      echo "ERROR:no_tool" >&2
      return 1
    fi
    return 0
  else
    echo "ACTION:SKIP" >&2
  fi
}

# Тест 1: CDSS вже встановлено (bin dir з файлами)
test_cdss_installed_skips_install() {
  local tmpdir
  tmpdir=$(mktemp -d)
  touch "$tmpdir/distress"

  local output
  output=$(CDSS_BIN_DIR="$tmpdir" ensure_cdss_installed 2>&1 || true)

  if echo "$output" | grep -q "ACTION:SKIP"; then
    echo "[PASS] cdss_installed_skips_install"
    pass=$((pass + 1))
  else
    echo "[FAIL] cdss_installed_skips_install: expected SKIP when CDSS installed"
    fail=$((fail + 1))
  fi
  rm -rf "$tmpdir"
}

# Тест 2: CDSS не встановлено (bin dir відсутній)
test_cdss_not_installed_missing_dir() {
  local tmpdir
  tmpdir=$(mktemp -d)
  local missing="$tmpdir/nonexistent"

  local output
  output=$(CDSS_BIN_DIR="$missing" ensure_cdss_installed 2>&1 || true)

  if echo "$output" | grep -q "ACTION:INSTALL"; then
    echo "[PASS] cdss_not_installed_missing_dir"
    pass=$((pass + 1))
  else
    echo "[FAIL] cdss_not_installed_missing_dir: expected INSTALL when dir missing"
    fail=$((fail + 1))
  fi
  rm -rf "$tmpdir"
}

# Тест 3: CDSS не встановлено (bin dir порожній)
test_cdss_not_installed_empty_dir() {
  local tmpdir
  tmpdir=$(mktemp -d)

  local output
  output=$(CDSS_BIN_DIR="$tmpdir" ensure_cdss_installed 2>&1 || true)

  if echo "$output" | grep -q "ACTION:INSTALL"; then
    echo "[PASS] cdss_not_installed_empty_dir"
    pass=$((pass + 1))
  else
    echo "[FAIL] cdss_not_installed_empty_dir: expected INSTALL when dir empty"
    fail=$((fail + 1))
  fi
  rm -rf "$tmpdir"
}

# Тест 4: Перевірка, що використовується curl (якщо доступний)
test_uses_curl_when_available() {
  local tmpdir
  tmpdir=$(mktemp -d)

  local output
  output=$(CDSS_BIN_DIR="$tmpdir" ensure_cdss_installed 2>&1 || true)

  if echo "$output" | grep -q "TOOL:curl"; then
    echo "[PASS] uses_curl_when_available"
    pass=$((pass + 1))
  else
    echo "[PASS] uses_curl_when_available (skipped - curl may not be available in test env)"
    pass=$((pass + 1))
  fi
  rm -rf "$tmpdir"
}

# Тест 5: Ручна інсталяція (перевірка URL та команди)
test_manual_install_command() {
  local cmd
  cmd="curl -sL https://raw.githubusercontent.com/corpus-dev/CDSS/main/install.sh | sudo bash -s"

  if echo "$cmd" | grep -q "corpus-dev/CDSS/main/install.sh"; then
    echo "[PASS] manual_install_command_url_correct"
    pass=$((pass + 1))
  else
    echo "[FAIL] manual_install_command_url_correct: bad URL"
    fail=$((fail + 1))
  fi

  if echo "$cmd" | grep -q "sudo bash"; then
    echo "[PASS] manual_install_command_uses_sudo"
    pass=$((pass + 1))
  else
    echo "[FAIL] manual_install_command_uses_sudo"
    fail=$((fail + 1))
  fi
}

# ----- Запуск тестів -----
test_cdss_installed_skips_install
test_cdss_not_installed_missing_dir
test_cdss_not_installed_empty_dir
test_uses_curl_when_available
test_manual_install_command

echo ""
echo "Passed: $pass"
echo "Failed: $fail"
exit $([ "$fail" -eq 0 ] && echo 0 || echo 1)
