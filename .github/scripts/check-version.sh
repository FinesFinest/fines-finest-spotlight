#!/usr/bin/env bash
# Prueft, dass ein Tag (v2.1.0 oder 2.1.0) zur Version im Plugin-Kopf, zur Konstante FFSPOT_VERSION
# und zum Stable tag der readme passt. Schreibt PLUGIN_VERSION nach $GITHUB_ENV, wenn es das gibt.
#
# Aufruf: bash .github/scripts/check-version.sh v2.1.0
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
. bin/plugin.env
TAG="${1#v}"
HEADER=$(grep -m1 -E '^[ *]*Version:' "$SLUG/$SLUG.php" | sed 's/.*Version:[[:space:]]*//' | tr -d '\r')
CONST=$(grep -m1 -E "define\( *'[A-Z0-9_]+_VERSION' *, *'" "$SLUG/$SLUG.php" | sed -E "s/.*_VERSION' *, *'([^']+)'.*/\1/")
STABLE=$(grep -m1 '^Stable tag:' "$SLUG/readme.txt" | sed 's/Stable tag:[[:space:]]*//' | tr -d '\r')
echo "Tag: $TAG, Plugin-Kopf: $HEADER, Konstante: $CONST, readme: $STABLE"
if [ "$TAG" != "$HEADER" ] || [ "$TAG" != "$CONST" ] || [ "$TAG" != "$STABLE" ]; then
	echo "Versionen passen nicht zusammen. Abbruch." >&2
	exit 1
fi
if [ -n "${GITHUB_ENV:-}" ]; then echo "PLUGIN_VERSION=$TAG" >> "$GITHUB_ENV"; fi
