#!/usr/bin/env bash
# Regenerates .pot, de_DE.po, .mo and the JSON file for the block script.
# Needs WP-CLI (wp or a phar). Usage: WP="php /path/wp-cli.phar --allow-root" bash bin/build-translations.sh
set -euo pipefail
cd "$(dirname "$0")/.."
WP="${WP:-wp}"
$WP i18n make-pot fines-finest-spotlight fines-finest-spotlight/languages/fines-finest-spotlight.pot \
	--slug=fines-finest-spotlight --domain=fines-finest-spotlight --exclude=languages \
	--headers='{"Report-Msgid-Bugs-To":"https://fines-finest.com/","Language-Team":"Fines Finest <fine@fines-finest.com>"}'
php bin/make-po.php
$WP i18n make-mo fines-finest-spotlight/languages
$WP i18n make-json fines-finest-spotlight/languages --no-purge --pretty-print
ls -la fines-finest-spotlight/languages
