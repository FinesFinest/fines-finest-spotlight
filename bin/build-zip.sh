#!/usr/bin/env bash
# Baut die ZIP (nur der Plugin-Ordner) und ein Git-Bundle.
# Mit --wporg zusätzlich die Verzeichnis-Fassung: ohne WPORG_EXCLUDE (Standard: languages), ohne Kopf "Domain Path" und "Update URI".
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
. "$ROOT/bin/plugin.env"
P="$ROOT/$SLUG"
VERSION=$(grep -m1 -E '^[ *]*Version:' "$P/$SLUG.php" | sed 's/.*Version:[[:space:]]*//' | tr -d '\r')
STABLE=$(grep -m1 '^Stable tag:' "$P/readme.txt" | sed 's/Stable tag:[[:space:]]*//' | tr -d '\r')
[ "$VERSION" = "$STABLE" ] || { echo "Version im Kopf ($VERSION) und Stable tag in der readme ($STABLE) sind verschieden." >&2; exit 1; }
CONST=$(grep -m1 -E "define\( *'[A-Z0-9_]+_VERSION' *, *'" "$P/$SLUG.php" | sed -E "s/.*_VERSION' *, *'([^']+)'.*/\1/" || true)
[ -z "$CONST" ] || [ "$CONST" = "$VERSION" ] || { echo "Konstante _VERSION ($CONST) passt nicht zur Version im Kopf ($VERSION)." >&2; exit 1; }
grep -q "^= $VERSION =" "$P/readme.txt" || echo "Hinweis: Im Changelog der readme fehlt der Eintrag = $VERSION =." >&2
while IFS= read -r f; do php -l "$f" >/dev/null || { echo "Syntaxfehler in $f" >&2; exit 1; }; done < <(find "$P" -name '*.php')
if git -C "$ROOT" rev-parse --git-dir >/dev/null 2>&1 && [ -n "$(git -C "$ROOT" status --porcelain -- "$SLUG")" ]; then
	echo "Hinweis: Im Plugin-Ordner gibt es Änderungen ohne Commit. Für eine Abgabe erst committen, damit ZIP und Bundle zusammenpassen." >&2
fi
OUT="$ROOT/dist"; mkdir -p "$OUT"
ZIP="$OUT/$SLUG-$VERSION.zip"; rm -f "$ZIP"
( cd "$ROOT" && zip -qr "$ZIP" "$SLUG" -x '*.DS_Store' '*/.git*' '*.po~' '*/node_modules/*' )
echo "ZIP: $ZIP ($(unzip -l "$ZIP" | tail -1 | awk '{print $2}') Dateien, MD5 $(md5sum "$ZIP" | cut -d' ' -f1))"
if [ "${1:-}" = "--wporg" ]; then
	T=$(mktemp -d); cp -a "$P" "$T/$SLUG"
	for x in ${WPORG_EXCLUDE:-languages}; do rm -rf "${T:?}/$SLUG/$x"; done
	sed -i -E '/^[ *]*(Domain Path|Update URI):/d' "$T/$SLUG/$SLUG.php"
	WZIP="$OUT/$SLUG-$VERSION-wporg.zip"; rm -f "$WZIP"
	( cd "$T" && zip -qr "$WZIP" "$SLUG" -x '*.DS_Store' '*/.git*' '*.po~' '*/node_modules/*' )
	rm -rf "$T"
	echo "Verzeichnis-Fassung: $WZIP ($(unzip -l "$WZIP" | tail -1 | awk '{print $2}') Dateien, MD5 $(md5sum "$WZIP" | cut -d' ' -f1))"
fi
if git -C "$ROOT" rev-parse --git-dir >/dev/null 2>&1; then
	git -C "$ROOT" bundle create "$OUT/$SLUG.bundle" --all >/dev/null 2>&1 && echo "Bundle: $OUT/$SLUG.bundle (MD5 $(md5sum "$OUT/$SLUG.bundle" | cut -d' ' -f1))"
fi
