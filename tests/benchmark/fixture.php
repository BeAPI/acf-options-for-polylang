<?php
// Loaded as an MU plugin only inside the disposable Compose site.
namespace AOFP\Benchmark;

if ( ! defined( 'ABSPATH' ) || 'local' !== wp_get_environment_type() ) {
	return;
}

$seeding = defined( 'AOFP_SEED' );
if ( ! $seeding && ( '127.0.0.1' !== ( $_SERVER['REMOTE_ADDR'] ?? '' ) || ! isset( $_SERVER['HTTP_X_AOFP_CASE'] ) ) ) {
	return;
}
define( 'AOFP_BENCHMARK', true );

if ( ! $seeding && 'off' === $_SERVER['HTTP_X_AOFP_MODE'] ) {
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

add_action(
	'wp_footer',
	static function () {
		global $wpdb;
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

		$values = [];
		$sql    = $wpdb->num_queries;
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
		$queries = $wpdb->num_queries - $sql;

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
			'enabled'   => function_exists( 'bea_aofp_switch_to_untranslated' ),
			'language'  => pll_current_language(),
			'page'      => acf_get_valid_post_id( $page ),
			'related'   => $related,
			'fields_ms' => $elapsed,
			'queries'   => $queries,
		];
		echo '<!--aofp ' . wp_json_encode( $result ) . ' -->';
	}
);
