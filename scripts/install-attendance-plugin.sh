#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/moodle}"

# Moodle 5.3+ may keep its web root under public/ while CLI scripts remain
# in the repository root. Plugins must be installed under CFG->dirroot/mod.
if [[ ! -f "$MOODLE_DIR/admin/cli/upgrade.php" ]]; then
  echo "ERROR: Moodle CLI source not found at: $MOODLE_DIR/admin/cli/upgrade.php" >&2
  echo "Set MOODLE_DIR to the Moodle repository root." >&2
  exit 1
fi

if [[ -f "$MOODLE_DIR/public/config.php" ]]; then
  MOODLE_WEBROOT="${MOODLE_WEBROOT:-$MOODLE_DIR/public}"
else
  MOODLE_WEBROOT="${MOODLE_WEBROOT:-$MOODLE_DIR}"
fi

if [[ ! -f "$MOODLE_WEBROOT/config.php" || ! -d "$MOODLE_WEBROOT/mod" ]]; then
  echo "ERROR: Moodle web root or mod directory not found at: $MOODLE_WEBROOT" >&2
  echo "Set MOODLE_WEBROOT to the directory configured as Moodle CFG->dirroot." >&2
  exit 1
fi

MOODLE_MOD_DIR="$MOODLE_WEBROOT/mod"
TARGET_DIR="$MOODLE_MOD_DIR/attendance"
ATTENDANCE_REPOSITORY="https://github.com/danmarsden/moodle-mod_attendance.git"
ATTENDANCE_COMMIT="77b6d766b86711f134c0f5aef9457c5c12bf430f"
ATTENDANCE_VERSION="2026111201"

if [[ -e "$TARGET_DIR" ]]; then
  if [[ -d "$TARGET_DIR/.git" ]] && [[ "$(git -C "$TARGET_DIR" rev-parse HEAD 2>/dev/null || true)" == "$ATTENDANCE_COMMIT" ]]; then
    echo "Attendance plugin source is already installed at the pinned commit."
    exit 0
  fi
  echo "ERROR: $TARGET_DIR already exists and is not the expected pinned checkout." >&2
  echo "No existing plugin files were changed. Review the directory manually before proceeding." >&2
  exit 1
fi

TEMP_ROOT="$(mktemp -d "$MOODLE_MOD_DIR/.attendance-install.XXXXXX")"
cleanup() {
  rm -rf "$TEMP_ROOT"
}
trap cleanup EXIT

git clone --quiet --no-checkout --filter=blob:none "$ATTENDANCE_REPOSITORY" "$TEMP_ROOT/repo"
git -C "$TEMP_ROOT/repo" checkout --quiet --detach "$ATTENDANCE_COMMIT"

if [[ "$(git -C "$TEMP_ROOT/repo" rev-parse HEAD)" != "$ATTENDANCE_COMMIT" ]]; then
  echo "ERROR: Attendance source commit verification failed." >&2
  exit 1
fi

VERSION_FILE="$TEMP_ROOT/repo/version.php"
if [[ ! -f "$VERSION_FILE" ]] ||
   ! grep -Eq "\\\$plugin->component[[:space:]]*=[[:space:]]*'mod_attendance'" "$VERSION_FILE" ||
   ! grep -Eq "\\\$plugin->version[[:space:]]*=[[:space:]]*$ATTENDANCE_VERSION" "$VERSION_FILE"; then
  echo "ERROR: The checked out source does not match the expected Attendance plugin metadata." >&2
  exit 1
fi

mv "$TEMP_ROOT/repo" "$TARGET_DIR"
echo "Installed Attendance plugin source version $ATTENDANCE_VERSION at pinned commit $ATTENDANCE_COMMIT."
echo "Moodle web root: $MOODLE_WEBROOT"
echo "Plugin destination: $TARGET_DIR"
echo "The plugin source is installed but is not activated in Moodle until a Moodle upgrade completes."
echo "Review the plugin requirements before running: php admin/cli/upgrade.php --non-interactive"
