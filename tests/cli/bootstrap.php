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
if ( 'missing' === $args[0] ) {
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
	if ( [ 'Advanced Custom Fields and Polylang are required plugins.' ] !== $notices || has_filter( 'acf/validate_post_id' ) ) {
		WP_CLI::error( 'Expected dependency failure before localization.' );
	}
	WP_CLI::success( 'Missing dependencies reported.' );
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
define( 'BEA_ACF_OPTIONS_FOR_POLYLANG_LANG_ATTRIBUTE', 'name' );
require $plugin_file;
bea_acf_options_for_polylang_load();
PLL()->curlang = PLL()->model->get_language( 'en' );
acf_get_store( 'values' )->reset();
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
