<?php
/**
 * L1, L4 and L5. Each invocation skips the plugin during WordPress bootstrap.
 * Use dedicated test data so the browser fixtures are unaffected.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! defined( 'AOFP_REST_TESTS' ) || ! AOFP_REST_TESTS ) {
	exit( 1 );
}

if ( defined( 'BEA_ACF_OPTIONS_FOR_POLYLANG_VERSION' ) ) {
	WP_CLI::error( 'Expected a request without the plugin.' );
}

$plugin_file = WP_PLUGIN_DIR . '/acf-options-for-polylang/bea-acf-options-for-polylang.php';
if ( in_array( $args[0], [ 'missing', 'missing-acf', 'missing-polylang' ], true ) ) {
	if ( 'missing-acf' === $args[0] ) {
		require WP_PLUGIN_DIR . '/polylang/polylang.php';
	} elseif ( 'missing-polylang' === $args[0] ) {
		require glob( WP_PLUGIN_DIR . '/*/acf.php' )[0];
	}
	if ( ( 'missing-acf' === $args[0] ) !== defined( 'POLYLANG_VERSION' ) || ( 'missing-polylang' === $args[0] ) !== function_exists( 'acf' ) ) {
		WP_CLI::error( 'Unexpected dependencies for ' . $args[0] );
	}
	update_option( 'options_probe_dependency', 'Keep' );
	remove_all_actions( 'admin_notices' );
	require $plugin_file;
	$notices = [];
	set_error_handler(
		static function ( $level, $message ) use ( &$notices ) {
			$notices[] = $message;
			return true;
		},
		E_USER_NOTICE
	);
	try {
		bea_acf_options_for_polylang_load();
	} finally {
		restore_error_handler();
	}
	ob_start();
	do_action( 'admin_notices' );
	$html    = ob_get_clean();
	$message = 'Advanced Custom Fields and Polylang are required plugins.';
	if ( [ $message ] !== $notices || false === strpos( $html, $message ) || 'Keep' !== get_option( 'options_probe_dependency' ) ) {
		WP_CLI::error( 'Expected an admin notice and unchanged options for ' . $args[0] );
	}
	if ( 'missing' === $args[0] && has_filter( 'acf/validate_post_id' ) ) {
		WP_CLI::error( 'Localization hooks must not load without dependencies.' );
	}
	WP_CLI::success( 'Missing dependencies reported for ' . $args[0] );
	return;
}

$page_id = 'theme-general-settings';
acf_add_local_field(
	[
		'key'  => 'field_probe_legacy',
		'name' => 'probe_legacy',
		'type' => 'text',
	]
);
if ( 'after' === $args[0] ) {
	if ( 'Updated' !== get_field( 'probe_legacy', $page_id ) || 'Bonjour' !== get_option( $page_id . '_Français_probe_legacy' ) ) {
		WP_CLI::error( 'Native ACF must still see the edited common value and retain the translation separately.' );
	}
	WP_CLI::success( 'Native ACF reads the updated common value.' );
	return;
}

// Reset only the private probe keys so repeated runs must perform a fresh write.
delete_option( $page_id . '_Français_probe_legacy' );
delete_option( '_' . $page_id . '_Français_probe_legacy' );
update_field( 'field_probe_legacy', 'Original', $page_id );
// F2: read storage written before the plugin loads, including empty and falsy values.
$legacy = [
	'text'      => [ 'text', 'Shared', '' ],
	'gallery'   => [ 'gallery', [ 15, 12 ], [] ],
	'flag'      => [ 'true_false', '1', '0' ],
	'zero'      => [ 'text', 'Shared', '0' ],
];
$stored = [];
foreach ( $legacy as $suffix => [ $field_type, $shared, $english ] ) {
	$name = 'probe_old_' . $suffix;
	acf_add_local_field(
		[
			'name' => $name,
			'key'  => 'field_' . $name,
			'type' => $field_type,
		]
	);
	foreach ( [
		$page_id => $shared,
		$page_id . '_English' => $english,
	] as $storage_id => $value ) {
		$key = $storage_id . '_' . $name;
		update_option( $key, $value );
		update_option( '_' . $key, 'field_' . $name );
		$stored[ $key ]       = get_option( $key );
		$stored[ '_' . $key ] = get_option( '_' . $key );
	}
}
define( 'BEA_ACF_OPTIONS_FOR_POLYLANG_LANG_ATTRIBUTE', 'name' );
require $plugin_file;
bea_acf_options_for_polylang_load();
PLL()->curlang = PLL()->model->get_language( 'en' );
acf_get_store( 'values' )->reset();
if ( 'Shared' !== get_field( 'probe_old_text', $page_id ) || [ 15, 12 ] !== get_field( 'probe_old_gallery', $page_id, false )
	|| false !== get_field( 'probe_old_flag', $page_id ) || '0' !== get_field( 'probe_old_zero', $page_id ) ) {
	WP_CLI::error( 'Legacy empty fields must inherit while false and zero remain local.' );
}
foreach ( $stored as $key => $value ) {
	if ( get_option( $key ) !== $value ) {
		WP_CLI::error( 'Unexpected change to legacy key ' . $key );
	}
}
if ( 'Original' !== get_field( 'probe_legacy', $page_id ) || false !== get_option( $page_id . '_English_probe_legacy' ) ) {
	WP_CLI::error( 'Expected the original common value without a local copy.' );
}
PLL()->curlang = false;
update_field( 'field_probe_legacy', 'Updated', $page_id );
PLL()->curlang = PLL()->model->get_language( 'fr' );
update_field( 'field_probe_legacy', 'Bonjour', $page_id );
acf_get_store( 'values' )->reset();
if ( 'Bonjour' !== get_field( 'probe_legacy', $page_id ) || 'Bonjour' !== get_option( $page_id . '_Français_probe_legacy' ) ) {
	WP_CLI::error( 'Expected the Polylang name suffix.' );
}
WP_CLI::success( 'Existing data and configured language names respected.' );
