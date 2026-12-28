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

if [[ ! -f "$MOODLE_DIR/admin/cli/upgrade.php" ]]; then
  echo "ERROR: Moodle source not found at: $MOODLE_DIR" >&2
  exit 1
fi

install -d "$MOODLE_DIR/local/onlineinstitute" "$MOODLE_DIR/theme/onlineinstitute"
cp -a "$ROOT/moodle-local/onlineinstitute/." "$MOODLE_DIR/local/onlineinstitute/"
cp -a "$ROOT/moodle-theme/onlineinstitute/." "$MOODLE_DIR/theme/onlineinstitute/"

docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" --profile moodle exec -T moodle sh -lc '
  php admin/cli/upgrade.php --non-interactive &&
  php admin/cli/purge_caches.php
'

echo "Online Institute plugin/theme files deployed and Moodle upgrade/cache purge completed."
echo "The theme is installed but is NOT selected as the site theme."
echo "Review and select it from Site administration > Appearance > Themes > Theme selector."
