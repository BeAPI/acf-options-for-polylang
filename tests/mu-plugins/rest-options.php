<?php
/**
 * L6 HTTP fixtures. Mapped only on the wp-env tests site.
 */
namespace AOFP\RestTests;

if ( ! defined( 'ABSPATH' ) || ! defined( 'AOFP_REST_TESTS' ) || ! AOFP_REST_TESTS ) {
	return;
}

const PAGE = 'theme-general-settings';

add_action(
	'acf/init',
	static function () {
		foreach ( [ 'probe_title', 'probe_description' ] as $name ) {
			acf_add_local_field(
				[
					'key'  => 'field_' . $name,
					'name' => $name,
					'type' => 'text',
				]
			);
		}
	}
);

// Seed independent, known storage keys once per test environment startup.
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	\WP_CLI::add_command(
		'aofp seed-rest',
		static function () {
			foreach ( [ PAGE, 'options' ] as $page ) {
				foreach ( [
					'' => 'Common',
					'_fr_FR' => 'FR',
					'_en_US' => 'EN',
					'_fr' => 'FRslug',
					'_en' => 'ENslug',
				] as $suffix => $title ) {
					$key = $page . $suffix . '_probe_title';
					update_option( $key, $page . '/' . $title );
					update_option( '_' . $key, 'field_probe_title' );
				}
			}
			update_option( PAGE . '_probe_description', 'Shared' );
			update_option( '_' . PAGE . '_probe_description', 'field_probe_description' );

			foreach ( [ 'fr', 'en' ] as $lang ) {
				$slug = 'aofprestfixture-' . $lang;
				$post = get_page_by_path( $slug, OBJECT, 'post' );
				$id   = $post ? $post->ID : wp_insert_post(
					[
						'post_title'  => $slug,
						'post_name'   => $slug,
						'post_status' => 'publish',
					],
					true
				);
				if ( is_wp_error( $id ) ) {
					\WP_CLI::error( $id->get_error_message() );
				}
				pll_set_post_language( $id, $lang );
			}
		}
	);
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'aofp-tests/v1',
			'/options',
			[
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function ( $request ) {
					// Never set curlang or parse lang here. Polylang owns the request.
					if ( $request['slug'] ) {
						add_filter( 'bea.aofp.lang_attribute', static fn() => 'slug' );
					}
					if ( $request['strict'] ) {
						add_filter( 'bea.aofp.get_default', '__return_false' );
					}
					return [
						'language'    => pll_current_language(),
						'title'       => get_field( 'probe_title', PAGE ),
						'standard'    => get_field( 'probe_title', 'options' ),
						'description' => get_field( 'probe_description', PAGE ),
					];
				},
			]
		);
		register_rest_field(
			'post',
			'aofpProbe',
			[ 'get_callback' => static fn() => get_field( 'probe_title', PAGE ) ]
		);
	}
);

// Exercise the real admin-ajax.php context in a separate HTTP request (F3).
add_action(
	'wp_ajax_nopriv_aofp_probe',
	static function () {
		if ( isset( $_GET['strict'] ) ) {
			add_filter( 'bea.aofp.get_default_enable', '__return_false' );
		}
		wp_send_json( [ pll_current_language(), get_field( 'probe_description', PAGE ) ] );
	}
);

// Observe the language resolved by Polylang for an authenticated options editor.
add_action(
	'wp_ajax_aofp_editor_language',
	static function () {
		wp_send_json( pll_current_language() );
	}
);
