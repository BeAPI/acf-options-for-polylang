<?php
// Loaded as an MU plugin only inside the wp-env test site.
namespace AOFP\Benchmark;

use BEA\ACF_Options_For_Polylang\Option_Cache;

if ( ! defined( 'ABSPATH' ) || 'local' !== wp_get_environment_type() ) {
	return;
}

$seeding = defined( 'AOFP_SEED' );
if ( ! $seeding && ( '127.0.0.1' !== ( $_SERVER['REMOTE_ADDR'] ?? '' ) || ! isset( $_SERVER['HTTP_X_AOFP_CASE'] ) ) ) {
	return;
}
define( 'AOFP_BENCHMARK', true );

if ( ! $seeding && 'plugin' === $_SERVER['HTTP_X_AOFP_COMPARISON'] && 'off' === $_SERVER['HTTP_X_AOFP_MODE'] ) {
	add_filter(
		'option_active_plugins',
		static function ( $plugins ) {
			return array_diff( $plugins, [ 'acf-options-for-polylang/bea-acf-options-for-polylang.php' ] );
		}
	);
}

const FIELDS = 48;
const ROWS   = 10;
const META   = 12;

function field_value( $index ) {
	return 'Content ' . $index . ' ' . str_repeat( 'Editorial content. ', 8 );
}

add_action(
	'acf/init',
	static function () {
		$pages = defined( 'AOFP_SEED' ) ? AOFP_SEED : get_option( 'aofp_bench_pages' );
		$rules = [];
		for ( $i = 1; $i <= $pages; ++$i ) {
			$slug = "bench-$i";
			acf_add_options_page(
				[
					'page_title' => $slug,
					'menu_slug'  => $slug,
					'post_id'    => $slug,
					'autoload'   => false,
				]
			);
			$rules[] = [
				[
					'param'    => 'options_page',
					'operator' => '==',
					'value'    => $slug,
				],
			];
		}

		$fields = [];
		for ( $i = 0; $i < FIELDS; ++$i ) {
			$fields[] = [
				'key'   => "field_bench_$i",
				'name'  => "bench_$i",
				'label' => "Content $i",
				'type'  => $i % 2 ? 'text' : 'textarea',
			];
		}
		acf_add_local_field_group(
			[
				'key'      => 'group_bench',
				'title'    => 'Editorial content',
				'fields'   => $fields,
				'location' => $rules,
			]
		);
	}
);

if ( $seeding ) {
	return;
}

// Linux getrusage reports cumulative CPU time for the Apache worker.
function cpu_ms( $before, $after, $clock ) {
	return ( $after[ $clock . '.tv_sec' ] - $before[ $clock . '.tv_sec' ] ) * 1000
		+ ( $after[ $clock . '.tv_usec' ] - $before[ $clock . '.tv_usec' ] ) / 1000;
}

add_action(
	'wp_footer',
	static function () {
		global $wpdb, $wp_filter;

		// Keep localization and inheritance active in both arms of the cache comparison.
		$disable = 'cache' === $_SERVER['HTTP_X_AOFP_COMPARISON'] && 'off' === $_SERVER['HTTP_X_AOFP_MODE'];
		$priming = 'on' === $_SERVER['HTTP_X_AOFP_MODE'];
		$hooks = [
			'acf/pre_load_value'           => 'prime_group',
			'acf/load_value/type=repeater' => 'prime_rows',
		];
		foreach ( $hooks as $hook => $method ) {
			$found = 0;
			foreach ( $wp_filter[ $hook ]->callbacks ?? [] as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$fn = $callback['function'];
					if ( is_array( $fn ) && $fn[0] instanceof Option_Cache && $method === $fn[1] ) {
						++$found;
						if ( $disable && ! remove_filter( $hook, $fn, $priority ) ) {
							throw new \RuntimeException( 'Cannot remove option cache hook.' );
						}
					}
				}
			}
			if ( (int) ( $priming || $disable ) !== $found ) {
				throw new \RuntimeException( 'Unexpected option cache hook count.' );
			}
		}
		$case   = $_SERVER['HTTP_X_AOFP_CASE'];
		$page   = 'bench-' . (int) $_SERVER['HTTP_X_AOFP_PAGE'];
		$target = 'post' === $case ? (int) get_option( 'aofp_bench_post' ) : $page;
		$offset = 'missing' === $case ? FIELDS / 2 : 0;
		$count  = [
			'control'    => 0,
			'post'       => META,
			'translated' => FIELDS / 2,
			'missing'    => FIELDS / 2,
			'mixed'      => FIELDS,
			'repeat'     => FIELDS / 2,
		][ $case ];

		$redis = null;
		if ( ! empty( $_SERVER['HTTP_X_AOFP_REDIS'] ) ) {
			global $wp_object_cache;
			if ( ! wp_using_ext_object_cache() || ! $wp_object_cache->redis_status() ) {
				throw new \RuntimeException( 'Redis connection required.' );
			}
			$redis = $wp_object_cache->redis_instance();
			$warm = ! wp_cache_add( 'probe', 'present', 'aofp', 60 );
			if ( 'present' !== wp_cache_get( 'probe', 'aofp' ) ) {
				throw new \RuntimeException( 'Missing Redis probe.' );
			}
			$initial = $redis->info( 'stats' )['Stats'];
		}
		$values = [];
		$sql    = $wpdb->num_queries;
		$before = getrusage();
		$base   = memory_get_usage();
		memory_reset_peak_usage();
		$start  = hrtime( true );
		for ( $pass = 0; $pass < ( 'repeat' === $case ? 5 : 1 ); ++$pass ) {
			for ( $i = $offset; $i < $offset + $count; ++$i ) {
				$values[] = get_field( "bench_$i", $target );
			}
		}
		if ( 'mixed' === $case ) {
			$links = get_field( 'links', $page );
		}
		$elapsed = ( hrtime( true ) - $start ) / 1e6;
		$peak    = memory_get_peak_usage() - $base;
		$net     = memory_get_usage() - $base;
		$after   = getrusage();
		$user    = cpu_ms( $before, $after, 'ru_utime' );
		$system  = cpu_ms( $before, $after, 'ru_stime' );
		$queries = $wpdb->num_queries - $sql;

		if ( $redis ) {
			$final = $redis->info( 'stats' )['Stats'];
			if ( ! $wp_object_cache->redis_status() || $final['evicted_keys'] ) {
				throw new \RuntimeException( 'Invalid Redis sample.' );
			}
		}

		// Different storage paths must still return equivalent, nonempty content.
		foreach ( $values as $index => $value ) {
			if ( field_value( $offset + $index % $count ) !== $value ) {
				throw new \RuntimeException( esc_html( "Incorrect field $index on $page" ) );
			}
		}
		$related = [];
		if ( 'mixed' === $case ) {
			if ( ! is_array( $links ) || ROWS !== count( $links ) ) {
				throw new \RuntimeException( 'Repeater not loaded' );
			}
			foreach ( $links as $i => $link ) {
				if ( "Link $i" !== $link['label'] || ! ( $link['related_post'][0] instanceof \WP_Post ) ) {
					throw new \RuntimeException( 'Invalid link' );
				}
				$related[] = $link['related_post'][0]->ID;
			}
		}
		$result = [
			'priming'   => $priming,
			'enabled'   => function_exists( 'bea_aofp_switch_to_untranslated' ),
			'language'  => pll_current_language(),
			'page'      => acf_get_valid_post_id( $page ),
			'related'   => $related,
			'fields_ms' => $elapsed,
			'queries'   => $queries,
			'cpu_user_ms' => $user,
			'cpu_system_ms' => $system,
			'cpu_ms' => $user + $system,
			'peak_bytes' => $peak,
			'net_bytes' => $net,
		];
		if ( $redis ) {
			$result['state'] = $warm ? 'warm' : 'cold';
			$result['redis'] = $wp_object_cache->redis_version();
			$result['predis'] = \Predis\Client::VERSION;
			// The second snapshot includes the first INFO command.
			$result['commands'] = $final['total_commands_processed'] - $initial['total_commands_processed'] - 1;
			$result['hits'] = $final['keyspace_hits'] - $initial['keyspace_hits'];
			$result['misses'] = $final['keyspace_misses'] - $initial['keyspace_misses'];
		}
		echo '<!--aofp ' . wp_json_encode( $result ) . ' -->';
	}
);
