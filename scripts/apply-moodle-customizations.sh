#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/moodle}"
COMPOSE_FILE="$ROOT/infra/dev/compose.yaml"
ENV_FILE="$ROOT/.env"

if [[ ! -f "$ENV_FILE" ]]; then
  echo "ERROR: $ENV_FILE is missing. Create it from .env.example; do not share its contents." >&2
  exit 1
fi

# Moodle 5.3+ separates the public web root from the repository root.
# Keep the CLI entry point at the repository root, but deploy plugins into
# the directory Moodle reports as CFG->dirroot.
if [[ ! -f "$MOODLE_DIR/admin/cli/upgrade.php" ]]; then
  echo "ERROR: Moodle CLI source not found at: $MOODLE_DIR/admin/cli/upgrade.php" >&2
  exit 1
fi

if [[ -f "$MOODLE_DIR/public/config.php" ]]; then
  MOODLE_WEBROOT="${MOODLE_WEBROOT:-$MOODLE_DIR/public}"
else
  MOODLE_WEBROOT="${MOODLE_WEBROOT:-$MOODLE_DIR}"
fi

if [[ ! -f "$MOODLE_WEBROOT/config.php" ]]; then
  echo "ERROR: Moodle web-root config not found at: $MOODLE_WEBROOT/config.php" >&2
  exit 1
fi

PLUGIN_DEST="$MOODLE_WEBROOT/local/onlineinstitute"
THEME_DEST="$MOODLE_WEBROOT/theme/onlineinstitute"
# Keep the repository-root CLI mirror in sync for read-only maintenance audits.
# Moodle itself discovers the plugin only from CFG->dirroot (the public web root).
PLUGIN_CLI_DEST="$MOODLE_DIR/local/onlineinstitute"

echo "Moodle repository root: $MOODLE_DIR"
echo "Moodle web root:        $MOODLE_WEBROOT"
install -d "$PLUGIN_DEST" "$THEME_DEST"
cp -a "$ROOT/moodle-local/onlineinstitute/." "$PLUGIN_DEST/"
install -d "$PLUGIN_CLI_DEST"
cp -a "$ROOT/moodle-local/onlineinstitute/." "$PLUGIN_CLI_DEST/"
cp -a "$ROOT/moodle-theme/onlineinstitute/." "$THEME_DEST/"

if [[ ! -f "$PLUGIN_DEST/version.php" ]]; then
  echo "ERROR: Plugin deployment verification failed: $PLUGIN_DEST/version.php is missing." >&2
  exit 1
fi

if [[ ! -f "$THEME_DEST/config.php" ]]; then
  echo "ERROR: Theme deployment verification failed: $THEME_DEST/config.php is missing." >&2
  exit 1
fi

docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" --profile moodle exec -T moodle sh -lc '
  php admin/cli/upgrade.php --non-interactive &&
  php admin/cli/purge_caches.php
'

echo "Online Institute plugin/theme files deployed and Moodle upgrade/cache purge completed."
echo "The theme is installed but is NOT selected as the site theme."
echo "Review and select it from Site administration > Appearance > Themes > Theme selector."
