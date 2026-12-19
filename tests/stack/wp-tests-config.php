<?php
// The WP test library recreates these tables. Never share the browser prefix.
define( 'ABSPATH', '/var/www/html/' );
define( 'DB_NAME', 'aofp' );
define( 'DB_USER', 'tester' );
define( 'DB_PASSWORD', 'disposable' );
define( 'DB_HOST', 'db' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'AOFP tests' );
define( 'WP_PHP_BINARY', PHP_BINARY );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
$table_prefix = 'wptests_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required by the WordPress test bootstrap to isolate its tables.
