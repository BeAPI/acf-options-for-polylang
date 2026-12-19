<?php
/**
 * Plugin Name: Public translated options for WPGraphQL
 */

add_action(
	'graphql_register_types',
	static function () {
		if ( ! function_exists( 'bea_aofp_restore_current_lang' ) || ! function_exists( 'PLL' ) || ! function_exists( 'get_field' ) ) {
			return;
		}

		// Only include values that anonymous visitors may read.
		$fields = [
			'publicSiteTitle'       => [ 'site_title', 'String' ],
			'publicSiteDescription' => [ 'site_description', 'String' ],
			'publicFeatureEnabled'  => [ 'enable_feature', 'Boolean' ],
		];

		foreach ( $fields as $name => [ $key, $type ] ) {
			register_graphql_field(
				'RootQuery',
				$name,
				[
					'type'    => $type,
					'args'    => [
						'language' => [ 'type' => [ 'non_null' => 'String' ] ],
					],
					'resolve' => static function ( $root, $args ) use ( $key, $type ) {
						$slug = strtolower( $args['language'] );
						if ( ! in_array( $slug, pll_languages_list( [ 'fields' => 'slug' ] ), true ) ) {
							return null;
						}

						$pll      = PLL();
						$previous = $pll->curlang;
						try {
							$pll->curlang = $pll->model->get_language( $slug );
							$value        = get_field( $key, 'theme-general-settings' );
							if ( 'Boolean' === $type ) {
								return is_bool( $value ) ? $value : null;
							}

							return is_string( $value ) ? $value : null;
						} finally {
							$pll->curlang = $previous;
						}
					},
				]
			);
		}
	}
);
