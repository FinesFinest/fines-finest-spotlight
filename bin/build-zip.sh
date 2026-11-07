#!/usr/bin/env bash
# Builds dist/fines-finest-spotlight-<version>.zip with only the plugin folder.
set -euo pipefail
cd "$(dirname "$0")/.."
VERSION=$(grep -m1 "^ \* Version:" fines-finest-spotlight/fines-finest-spotlight.php | awk '{print $3}')
mkdir -p dist
rm -f "dist/fines-finest-spotlight-$VERSION.zip"
for f in $(find fines-finest-spotlight -name '*.php'); do php -l "$f" >/dev/null || { echo "syntax error in $f"; exit 1; }; done
zip -rq "dist/fines-finest-spotlight-$VERSION.zip" fines-finest-spotlight -x '*.DS_Store' -x '*/.*'
unzip -l "dist/fines-finest-spotlight-$VERSION.zip" | tail -1
echo "dist/fines-finest-spotlight-$VERSION.zip"
