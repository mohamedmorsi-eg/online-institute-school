#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/moodle}"

if [[ ! -f "$MOODLE_DIR/admin/cli/upgrade.php" ]]; then
  echo "ERROR: Moodle source not found at: $MOODLE_DIR" >&2
  echo "Set MOODLE_DIR to the Moodle source directory." >&2
  exit 1
fi

install -d "$MOODLE_DIR/local/onlineinstitute" "$MOODLE_DIR/theme/onlineinstitute"
cp -a "$ROOT/moodle-local/onlineinstitute/." "$MOODLE_DIR/local/onlineinstitute/"
cp -a "$ROOT/moodle-theme/onlineinstitute/." "$MOODLE_DIR/theme/onlineinstitute/"

if [[ -f "$MOODLE_DIR/config.php" ]]; then
  chown -R www-data:www-data "$MOODLE_DIR/local/onlineinstitute" "$MOODLE_DIR/theme/onlineinstitute" 2>/dev/null || true
fi

echo "Custom plugin and theme files copied."
echo "Next: run Moodle upgrade and purge caches from inside the Moodle container:"
echo "  php admin/cli/upgrade.php --non-interactive"
echo "  php admin/cli/purge_caches.php"
