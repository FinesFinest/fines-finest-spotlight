#!/usr/bin/env bash
# Baut aus einem Git-Stand die beiden Pakete, die auch bin/build-zip.sh --wporg liefert:
#   build/fines-finest-spotlight.zip        Fassung fuer Kundinnen und GitHub, mit languages/
#   build/fines-finest-spotlight-wporg.zip  Verzeichnis-Fassung: ohne WPORG_EXCLUDE aus bin/plugin.env
#                                           (Standard: languages), ohne Kopf "Domain Path" und "Update URI"
#   build/wporg/fines-finest-spotlight/     dieselbe Verzeichnis-Fassung entpackt (Plugin Check, SVN)
# Quelle ist git archive, also nur, was im Commit steht. Ins Paket kommt nur der Plugin-Ordner.
#
# Aufruf: bash .github/scripts/build-packages.sh [Git-Stand, Standard HEAD]
set -euo pipefail
REF="${1:-HEAD}"
ROOT="$(git rev-parse --show-toplevel)"
cd "$ROOT"
. bin/plugin.env

rm -rf build && mkdir -p build/wporg
git archive --format=zip -o "build/$SLUG.zip" "$REF" "$SLUG/"

git archive --format=tar "$REF" "$SLUG/" | tar -x -C build/wporg
for x in ${WPORG_EXCLUDE:-languages}; do rm -rf "build/wporg/$SLUG/${x:?}"; done
sed -i -E '/^[ *]*(Domain Path|Update URI):/d' "build/wporg/$SLUG/$SLUG.php"
if grep -qE '^[ *]*(Domain Path|Update URI):' "build/wporg/$SLUG/$SLUG.php"; then
	echo "Domain Path oder Update URI steht noch im Plugin-Kopf. Abbruch." >&2
	exit 1
fi
[ ! -e "build/wporg/$SLUG/languages" ] || { echo "languages/ liegt noch in der Verzeichnis-Fassung. Abbruch." >&2; exit 1; }
( cd build/wporg && zip -qr "../$SLUG-wporg.zip" "$SLUG" )

for z in "build/$SLUG.zip" "build/$SLUG-wporg.zip"; do
	echo "$z: $(unzip -Z1 "$z" | grep -vc '/$') Dateien"
done
