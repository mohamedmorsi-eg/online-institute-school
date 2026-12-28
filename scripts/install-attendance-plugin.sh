#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/moodle}"
MOODLE_MOD_DIR="$MOODLE_DIR/mod"
TARGET_DIR="$MOODLE_MOD_DIR/attendance"
ATTENDANCE_REPOSITORY="https://github.com/danmarsden/moodle-mod_attendance.git"
ATTENDANCE_COMMIT="77b6d766b86711f134c0f5aef9457c5c12bf430f"
ATTENDANCE_VERSION="2026111201"

if [[ ! -f "$MOODLE_DIR/admin/cli/upgrade.php" || ! -d "$MOODLE_MOD_DIR" ]]; then
  echo "ERROR: Moodle source not found at: $MOODLE_DIR" >&2
  echo "Set MOODLE_DIR to the Moodle source directory." >&2
  exit 1
fi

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
echo "Next, run Moodle upgrade and purge caches from inside the Moodle container:"
echo "  php admin/cli/upgrade.php --non-interactive"
echo "  php admin/cli/purge_caches.php"
echo "The plugin is not activated in Moodle until the upgrade completes."
