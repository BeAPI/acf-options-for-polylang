<?php
/**
 * G1/G2. Run in separate WP-CLI processes with and without the public example.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$fields = WPGraphQL::get_schema()->getQueryType()->getFields();
if ( isset( $fields['themeSettings'] ) ) {
	WP_CLI::error( 'An ACF options group was published automatically.' );
}
$public = [
	'publicSiteTitle'       => 'String',
	'publicSiteDescription' => 'String',
	'publicFeatureEnabled'  => 'Boolean',
];
foreach ( $public as $name => $field_type ) {
	if ( isset( $fields[ $name ] ) && $field_type !== (string) $fields[ $name ]->getType() ) {
		WP_CLI::error( 'Unexpected GraphQL type for ' . $name );
	}
	if ( isset( $fields[ $name ] ) !== ( 'with-example' === $args[0] ) ) {
		WP_CLI::error( 'Unexpected GraphQL visibility for ' . $name );
	}
}
if ( 'without-example' === $args[0] ) {
	WP_CLI::success( 'No automatic options on the development site.' );
	return;
}

$exposed = array_filter( array_keys( $fields ), static fn( $name ) => 0 === strpos( $name, 'public' ) );
if ( array_diff( $exposed, array_keys( $public ) ) || isset( $fields['contactEmail'] ) || isset( $fields['password'] ) ) {
	WP_CLI::error( 'The example must publish only its three explicitly allowed fields.' );
}

// A null result alone cannot show whether the resolver read shared data.
PLL()->curlang = PLL()->model->get_language( 'en' );
$guard         = static function ( $value, $post_id, $field ) {
	if ( 'site_title' === $field['name'] ) {
		WP_CLI::error( 'An unknown slug must not trigger an ACF title read.' );
	}
	return $value;
};
acf_get_store( 'values' )->reset();
add_filter( 'acf/pre_load_value', $guard, 10, 3 );
try {
	$result = graphql( [ 'query' => '{ publicSiteTitle(language: "unknown") }' ] );
} finally {
	remove_filter( 'acf/pre_load_value', $guard );
}
if ( ! empty( $result['errors'] ) || [ 'publicSiteTitle' => null ] !== $result['data'] || 'en' !== pll_current_language() ) {
	WP_CLI::error( 'An unknown slug must return null without changing the language.' );
}

// Observe the language inside ACF, then verify the resolver restores it even on failure.
foreach ( [ 'en', false ] as $initial ) {
	$throw         = false === $initial;
	PLL()->curlang = $initial ? PLL()->model->get_language( $initial ) : false;
	$seen          = [];
	$filter        = static function ( $value, $post_id, $field ) use ( &$seen, $throw ) {
		if ( 'site_description' !== $field['name'] ) {
			return $value;
		}
		$seen[] = pll_current_language();
		if ( $throw ) {
			throw new RuntimeException( 'ACF test exception' );
		}
		return [ 'unexpected type' ];
	};
	acf_get_store( 'values' )->reset();
	add_filter( 'acf/pre_load_value', $filter, 10, 3 );
	try {
		$result = graphql( [ 'query' => '{ publicSiteDescription(language: "fr") }' ] );
	} finally {
		remove_filter( 'acf/pre_load_value', $filter );
	}
	if ( [ 'fr' ] !== $seen || pll_current_language() !== $initial ) {
		WP_CLI::error( 'The resolver must read in French and restore the previous context.' );
	}
	$has_error = ! empty( $result['errors'] );
	if ( [ 'publicSiteDescription' => null ] !== $result['data'] || $throw !== $has_error ) {
		WP_CLI::error( 'Unexpected type must yield null. A failed read must also report an error.' );
	}
}
WP_CLI::success( 'GraphQL handles unexpected types and restores the language after exceptions.' );
