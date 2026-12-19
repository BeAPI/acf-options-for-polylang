#!/usr/bin/env bash
set -euo pipefail
cd /var/www/html
tar xzf "/deps/wp-$CORE_VERSION.tar.gz" --strip-components=1
plugins=wp-content/plugins
cp -R /deps/advanced-custom-fields-pro-* "$plugins/main"
cp -R /deps/polylang /deps/wp-graphql "$plugins/"
mkdir wp-content/mu-plugins "$plugins/acf-options-for-polylang"
cp -R /plugin/tests/mu-plugins/setup-polylang.php wp-content/mu-plugins/
cp /plugin/tests/mu-plugins/public-options.php wp-content/mu-plugins/
cp -R /plugin/*.php /plugin/classes /plugin/languages "$plugins/acf-options-for-polylang/"
wp() { php /deps/wp --allow-root "$@"; }
wp config create --dbname=aofp --dbuser=tester --dbpass=disposable --dbhost=db --skip-salts --extra-php <<'PHP'
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'DISABLE_WP_CRON', true );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_AUTO_UPDATE_CORE', false );
if ( defined( 'WP_CLI' ) ) {
    define( 'PLL_ADMIN', true );
}
PHP
chmod -R a+rX /var/www/html
wp core install --url=http://127.0.0.1:8891 --title=AOFP --admin_user=admin --admin_password=password --admin_email=test@example.org --skip-email
wp plugin activate main polylang wp-graphql
wp --skip-plugins plugin activate acf-options-for-polylang
wp eval '
global $wp_version;
printf("WordPress %s | PHP %s | ACF %s | Polylang %s | WPGraphQL %s\n", $wp_version, PHP_VERSION, acf()->version, POLYLANG_VERSION, WPGRAPHQL_VERSION);
if (!function_exists("bea_aofp_switch_to_untranslated") || getenv("CORE_VERSION") !== $wp_version || getenv("PHP_SERIES") !== PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION ||
    !PLL()->model->get_language("fr") || !PLL()->model->get_language("en")) {
    WP_CLI::error("Incorrect runtime or languages");
}' > /tmp/versions
test -s /tmp/versions
mv /tmp/versions /tmp/installed
exec apache2-foreground
