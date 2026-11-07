#!/usr/bin/env bash
# Wipes database and uploads of the test site and rebuilds everything, so the browser checks start clean.
set -euo pipefail
ROOT="${WP_TEST_ROOT:-/home/user/wp-test}"
DIR="$(cd "$(dirname "$0")/.." && pwd)"
rm -rf "$ROOT/wp/wp-content/database" "$ROOT/wp/wp-content/uploads" "$ROOT/wp/wp-content/debug.log"
mkdir -p "$ROOT/wp/wp-content/uploads"
bash "$DIR/bin/setup-test-site.sh" >/dev/null
cp "$ROOT/testdata/box.png" "$ROOT/wp/wp-content/uploads/test-sideload.png"
bash "$DIR/bin/create-test-content.sh" >/dev/null
if [ -d "$ROOT/plugin-check" ]; then
	php "$ROOT/wp-cli.phar" --allow-root --path="$ROOT/wp" plugin activate plugin-check >/dev/null 2>&1 || true
fi
echo "test site reset"
