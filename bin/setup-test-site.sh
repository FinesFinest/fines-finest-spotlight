#!/usr/bin/env bash
# Builds a local WordPress test site without wordpress.org: core from the GitHub mirror,
# SQLite instead of MySQL, PHP's built-in server. Usage: bash bin/setup-test-site.sh
set -euo pipefail

ROOT="${WP_TEST_ROOT:-/home/user/wp-test}"
PLUGIN_SRC="$(cd "$(dirname "$0")/.." && pwd)/fines-finest-spotlight"
WP_TAG="${WP_TAG:-7.1.4}"
URL="${WP_TEST_URL:-http://127.0.0.1:8080}"

mkdir -p "$ROOT"
cd "$ROOT"

if [ ! -d wp ]; then
	echo "== WordPress $WP_TAG from github.com/WordPress/WordPress"
	git clone --quiet --depth 1 --branch "$WP_TAG" https://github.com/WordPress/WordPress wp
fi

if [ ! -d wp/wp-content/plugins/sqlite-database-integration ]; then
	echo "== SQLite integration from github.com/WordPress/sqlite-database-integration (monorepo, plugin lives in packages/)"
	[ -d sqlite-src ] || git clone --quiet --depth 1 https://github.com/WordPress/sqlite-database-integration sqlite-src
	cp -r sqlite-src/packages/plugin-sqlite-database-integration wp/wp-content/plugins/sqlite-database-integration
	# wp-includes/database is a dangling symlink in the package; the driver is mounted there at build time.
	rm -f wp/wp-content/plugins/sqlite-database-integration/wp-includes/database
	cp -r sqlite-src/packages/mysql-on-sqlite/src wp/wp-content/plugins/sqlite-database-integration/wp-includes/database
fi

if [ ! -f wp-cli.phar ]; then
	echo "== WP-CLI"
	curl -sSL -o wp-cli.phar https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
fi
php wp-cli.phar --allow-root --version

if [ ! -f wp/wp-content/db.php ]; then
	echo "== db.php drop-in"
	cp wp/wp-content/plugins/sqlite-database-integration/db.copy wp/wp-content/db.php
	sed -i "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$ROOT/wp/wp-content/plugins/sqlite-database-integration#g; s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#g" wp/wp-content/db.php
fi

if [ ! -f wp/wp-config.php ]; then
	echo "== wp-config.php"
	php wp-cli.phar --allow-root config create --path=wp --dbname=wp --dbuser=wp --dbpass=wp --dbhost=localhost --skip-check --extra-php <<'PHP'
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'FS_METHOD', 'direct' );
define( 'DISALLOW_FILE_EDIT', false );
PHP
fi

ln -sfn "$PLUGIN_SRC" wp/wp-content/plugins/fines-finest-spotlight

# Helpers that live in the repo: router for the built-in server, local image fetching, test images, Plugin Check.
FIX="$(dirname "$PLUGIN_SRC")/tests/fixtures"
cp "$FIX/router.php" "$ROOT/router.php"
mkdir -p wp/wp-content/mu-plugins && cp "$FIX/test-allow-local.php" wp/wp-content/mu-plugins/
[ -f "$ROOT/testdata/box.png" ] || php "$FIX/make-testdata.php" "$ROOT/testdata"
if [ ! -d "$ROOT/plugin-check" ]; then
	git clone --quiet --depth 1 https://github.com/WordPress/plugin-check "$ROOT/plugin-check" || echo "Plugin Check could not be cloned"
fi
if [ -d "$ROOT/plugin-check" ] && [ ! -d "$ROOT/plugin-check/vendor" ]; then
	(cd "$ROOT/plugin-check" && composer install --no-dev --no-interaction --quiet) || echo "Plugin Check: composer install failed"
fi
[ -d "$ROOT/plugin-check" ] && ln -sfn "$ROOT/plugin-check" wp/wp-content/plugins/plugin-check

if ! php wp-cli.phar --allow-root core is-installed --path=wp 2>/dev/null; then
	echo "== core install"
	php wp-cli.phar --allow-root core install --path=wp --url="$URL" --title="Spotlight Test" --admin_user=admin --admin_password=admin-test-only --admin_email=admin@example.com --skip-email
fi

php wp-cli.phar --allow-root option update timezone_string Europe/Berlin --path=wp
php wp-cli.phar --allow-root option update date_format "j. F Y" --path=wp
php wp-cli.phar --allow-root plugin activate fines-finest-spotlight --path=wp
php wp-cli.phar --allow-root plugin list --path=wp
echo "== done. Start the server with: PHP_CLI_SERVER_WORKERS=6 php -S ${URL#http://} -t $ROOT/wp $ROOT/router.php"
