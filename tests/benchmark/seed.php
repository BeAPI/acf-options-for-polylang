<?php
namespace AOFP\Benchmark;

if ( 'cli' !== PHP_SAPI || 'tests-wordpress' !== getenv( 'WORDPRESS_DB_NAME' ) ) {
	exit( 1 );
}
if ( ! function_exists( 'memory_reset_peak_usage' ) || ! function_exists( 'getrusage' ) ) {
	throw new \RuntimeException( 'The benchmark requires PHP 8.2+ with getrusage().' );
}
if ( extension_loaded( 'xdebug' ) ) {
	throw new \RuntimeException( 'Restart wp-env without Xdebug before benchmarking CPU and memory.' );
}
define( 'AOFP_SEED', (int) $argv[1] );
define( 'PLL_ADMIN', true );
$_SERVER['HTTP_HOST']   = 'localhost:' . (int) ( getenv( 'AOFP_PORT' ) ?: 8889 );
$_SERVER['REQUEST_URI'] = '/';
require '/var/www/html/wp-load.php';

if ( 'tests-wordpress' !== DB_NAME || 'tests-mysql' !== DB_HOST || 'local' !== wp_get_environment_type() || ! defined( 'AOFP_BENCHMARK' ) ) {
	throw new \RuntimeException( 'Expected the disposable benchmark database' );
}

global $wpdb, $wp_version;
$post_count    = (int) $argv[2];
$benchmark_ids = get_option( 'aofp_bench_ids', [] );
wp_defer_term_counting( true );
$wpdb->query( 'START TRANSACTION' );
for ( $i = count( $benchmark_ids ); $i < $post_count; ++$i ) {
	$article_id = wp_insert_post(
		[
			'post_title'  => "Article $i",
			'post_status' => 'publish',
			'post_type'   => 'post',
		],
		true
	);
	if ( is_wp_error( $article_id ) ) {
		throw new \RuntimeException( esc_html( $article_id->get_error_message() ) );
	}
	pll_set_post_language( $article_id, 'en' );
	$benchmark_ids[] = $article_id;
	for ( $j = 0; $j < META; ++$j ) {
		update_field( "field_bench_$j", field_value( $j ), $article_id );
	}
}
wp_defer_term_counting( false );
update_option( 'aofp_bench_ids', $benchmark_ids, false );
update_option( 'aofp_bench_post', $benchmark_ids[0] );

$links = [];
for ( $i = 0; $i < ROWS; ++$i ) {
	$links[] = [
		'field_link_label'        => "Link $i",
		'field_link_url'          => "https://example.org/article/$i",
		'field_link_related_post' => [ $benchmark_ids[ $i ] ],
	];
}

for ( $page_number = 1 + (int) get_option( 'aofp_bench_pages', 0 ); $page_number <= AOFP_SEED; ++$page_number ) {
	foreach ( [ '', 'fr', 'en' ] as $slug ) {
		PLL()->curlang = $slug ? PLL()->model->get_language( $slug ) : false;
		acf_get_store( 'values' )->reset();
		// Half the English fields are deliberately absent, including their references.
		$limit = 'en' === $slug ? FIELDS / 2 : FIELDS;
		for ( $i = 0; $i < $limit; ++$i ) {
			update_field( "field_bench_$i", field_value( $i ), "bench-$page_number" );
		}
		update_field( 'field_links_repeater', $links, "bench-$page_number" );
	}
}
// Exercise a populated F5 choice map on each page in both cache variants.
$custom = 'cache' === ( $argv[3] ?? 'plugin' );
for ( $i = 1; $i <= AOFP_SEED; ++$i ) {
	\BEA\ACF_Options_For_Polylang\Inheritance::set_customized(
		"bench-{$i}_en_US",
		[
			'key' => 'field_bench_0',
			'name' => 'bench_0',
		],
		$custom
	);
}
update_option( 'aofp_bench_pages', AOFP_SEED );
$wpdb->query( 'COMMIT' );

$options = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->options WHERE option_name REGEXP '^_?bench-[0-9]+_'" );
$meta    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key REGEXP '^_?bench_[0-9]+$'" );
if ( AOFP_SEED * ( FIELDS * 5 + 6 * ( 1 + 3 * ROWS ) ) !== $options || $post_count * META * 2 !== $meta ) {
	throw new \RuntimeException( esc_html( "Incomplete or larger dataset ($options options, $meta meta). Run npm run test:up first." ) );
}
echo wp_json_encode(
	[
		'wordpress' => $wp_version,
		'php'       => PHP_VERSION,
		'xdebug'    => extension_loaded( 'xdebug' ),
		'db'        => $wpdb->db_server_info(),
		'acf'       => acf()->version,
		'polylang'  => POLYLANG_VERSION,
		'pages'     => AOFP_SEED,
		'posts'     => $post_count,
		'options'   => $options,
		'postmeta'  => $meta,
	]
) . PHP_EOL;
