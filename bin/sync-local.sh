#!/usr/bin/env bash
# Copy the working copy into a local WordPress site for testing (no git, no dev files).
#   bin/sync-local.sh /path/to/wordpress
set -euo pipefail
cd "$(dirname "$0")/.."
WP="${1:?Usage: bin/sync-local.sh /path/to/wordpress}"
DEST="$WP/wp-content/plugins/gg-admin-brand"
[ -f "$WP/wp-config.php" ] || { echo "Not a WordPress install: $WP" >&2; exit 1; }
mkdir -p "$DEST"
rsync -a --delete --exclude .git --exclude bin --exclude dist --exclude scheme/build.py \
  --exclude .gitignore --exclude .gitattributes ./ "$DEST/"
echo "Synced to $DEST"
