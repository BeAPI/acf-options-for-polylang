<?php
// Linked as object-cache.php only for the loopback benchmark in wp-env.
if ( ! defined( 'ABSPATH' ) || 'tests-wordpress' !== DB_NAME || 'tests-mysql' !== DB_HOST
	|| '127.0.0.1' !== ( $_SERVER['REMOTE_ADDR'] ?? '' )
	|| ! preg_match( '/^[a-f0-9]{24}$/D', $_SERVER['HTTP_X_AOFP_REDIS'] ?? '' ) ) {
	return;
}

define( 'WP_REDIS_HOST', '127.0.0.1' );
define( 'WP_REDIS_PORT', 6391 );
define( 'WP_REDIS_CLIENT', 'predis' );
define( 'WP_REDIS_PREFIX', 'aofp:' . $_SERVER['HTTP_X_AOFP_REDIS'] . ':' );
define( 'WP_REDIS_MAXTTL', 60 );
define( 'WP_REDIS_PLUGIN_PATH', dirname( __DIR__ ) . '/_output/redis-benchmark/redis-cache' );
require WP_REDIS_PLUGIN_PATH . '/includes/object-cache.php';
