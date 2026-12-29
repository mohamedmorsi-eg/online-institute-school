#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
MOODLE_DIR="${MOODLE_DIR:-$ROOT/moodle}"

# Moodle 5.3+ may keep its web root under public/ while CLI scripts remain
# in the repository root. Plugins/extensions belong under CFG->dirroot.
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

BBB_ACTIVITY_DIR="$MOODLE_WEBROOT/mod/bigbluebuttonbn"
EXTENSION_PARENT="$BBB_ACTIVITY_DIR/extension"
TARGET_DIR="$EXTENSION_PARENT/bnx"
REPOSITORY="https://github.com/blindsidenetworks-moodle/moodle-bbbext_bnx.git"
TAG="1.3.1"
COMMIT="1c35d28a66476e228d51811d345027e9e251f1f7"
VERSION="2026110504"

if [[ ! -d "$BBB_ACTIVITY_DIR" || ! -f "$BBB_ACTIVITY_DIR/version.php" ]]; then
  echo "ERROR: Moodle's BigBlueButton activity is missing at $BBB_ACTIVITY_DIR." >&2
  echo "This extension does not install the base activity or a BigBlueButton server." >&2
  exit 1
fi

if [[ -e "$TARGET_DIR" ]]; then
  if [[ -d "$TARGET_DIR/.git" ]] &&
     [[ "$(git -C "$TARGET_DIR" rev-parse HEAD 2>/dev/null || true)" == "$COMMIT" ]]; then
    echo "BN Experience 1.3.1 is already installed at the pinned commit."
    exit 0
  fi
  echo "ERROR: $TARGET_DIR already exists and is not the expected pinned checkout." >&2
  echo "No existing files were changed. Review the directory manually." >&2
  exit 1
fi

mkdir -p "$EXTENSION_PARENT"
TEMP_ROOT="$(mktemp -d "$EXTENSION_PARENT/.bnx-install.XXXXXX")"
cleanup() {
  rm -rf "$TEMP_ROOT"
}
trap cleanup EXIT

git clone --quiet --no-checkout --filter=blob:none "$REPOSITORY" "$TEMP_ROOT/repo"
git -C "$TEMP_ROOT/repo" checkout --quiet --detach "$COMMIT"

if [[ "$(git -C "$TEMP_ROOT/repo" rev-parse HEAD)" != "$COMMIT" ]]; then
  echo "ERROR: BNX source commit verification failed." >&2
  exit 1
fi

VERSION_FILE="$TEMP_ROOT/repo/version.php"
if [[ ! -f "$VERSION_FILE" ]] ||
   ! grep -Fq "\$plugin->component    = 'bbbext_bnx';" "$VERSION_FILE" ||
   ! grep -Fq "\$plugin->release      = '$TAG';" "$VERSION_FILE" ||
   ! grep -Fq "\$plugin->version      = $VERSION;" "$VERSION_FILE" ||
   ! grep -Fq "\$plugin->supported    = [503, 503];" "$VERSION_FILE"; then
  echo "ERROR: Checked-out BNX metadata does not match the expected Moodle 5.3 release." >&2
  exit 1
fi

mv "$TEMP_ROOT/repo" "$TARGET_DIR"
echo "Installed BigBlueButton BN Experience $TAG at pinned commit $COMMIT."
echo "Moodle web root: $MOODLE_WEBROOT"
echo "Extension destination: $TARGET_DIR"
echo "Next run Moodle upgrade and purge caches inside the Moodle container:"
echo "  php admin/cli/upgrade.php --non-interactive"
echo "  php admin/cli/purge_caches.php"
echo "Then enable BNX under Site administration > Plugins > BigBlueButton > Manage BigBlueButton extension plugins."
echo "A working BigBlueButton server URL and shared secret must be configured separately."
