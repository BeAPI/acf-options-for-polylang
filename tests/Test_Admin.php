<?php
/**
 * Class Test_Admin
 *
 * @package BEA\ACF_Options_For_Polylang
 */

namespace BEA\ACF_Options_For_Polylang\Tests;

use BEA\ACF_Options_For_Polylang\Admin;

/**
 * Test case for the Admin class.
 */
class Test_Admin extends \WP_UnitTestCase {

	/**
	 * Instance of Admin class.
	 *
	 * @var Admin
	 */
	private $admin;
	private $previous_language;

	/**
	 * Set up the test.
	 */
	public function set_up() {
		parent::set_up();

		// Set admin context for ACF options page.
		set_current_screen( 'toplevel_page_theme-general-settings' );

		$this->previous_language = PLL()->curlang;
		$this->set_polylang_language( 'fr' );

		// Reset the singleton to ensure init() is called in test context.
		Admin::destroy();

		// Initialize the Admin singleton (this will call init() and register hooks).
		$this->admin = Admin::get_instance();
	}

	/**
	 * Tear down the test.
	 */
	public function tear_down() {
		PLL()->curlang = $this->previous_language;
		set_current_screen( 'front' );
		parent::tear_down();
	}

	private function set_polylang_language( string $slug ): void {
		PLL()->curlang = PLL()->model->get_language( $slug );
		$this->assertSame( $slug, pll_current_language() );
	}

	public function test_excluded_page_has_no_translation_notice() {
		add_filter( 'bea.aofp.excluded_post_ids', static fn() => [ 'theme-general-settings' ] );
		$this->expectOutputString( '' );
		$this->admin->submitbox_before_major_actions( [ 'post_id' => 'theme-general-settings' ] );
	}

	/**
	 * Test that the Admin class is instantiated correctly.
	 */
	public function test_admin_instance_exists() {
		$this->assertInstanceOf( Admin::class, $this->admin );
	}

	/**
	 * Test that the filter is registered.
	 */
	public function test_filter_is_registered() {
		// Verify the filter is registered by checking with has_action (which also works for filters).
		$priority = has_action(
			'acf/options_page/submitbox_before_major_actions',
			[ $this->admin, 'submitbox_before_major_actions' ]
		);

		$this->assertNotFalse(
			$priority,
			'Filter acf/options_page/submitbox_before_major_actions should be registered'
		);
	}

	/**
	 * Test submitbox_before_major_actions output with current language set.
	 */
	public function test_submitbox_before_major_actions_with_current_language() {
		$this->set_polylang_language( 'fr' );

		$page = [
			'post_id'   => 'theme-general-settings',
			'menu_slug' => 'theme-general-settings',
		];

		ob_start();
		$this->admin->submitbox_before_major_actions( $page );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'misc-pub-section', $output );
		$this->assertStringContainsString( 'You are changing the options for language', $output );
		$this->assertStringContainsString( 'language switcher', $output );
	}

	/**
	 * Test submitbox_before_major_actions output without current language.
	 */
	public function test_submitbox_before_major_actions_without_current_language() {
		// Remove current language to trigger the "untranslated" message.
		\PLL()->curlang = null;

		$page = [
			'post_id'   => 'theme-general-settings',
			'menu_slug' => 'theme-general-settings',
		];

		ob_start();
		$this->admin->submitbox_before_major_actions( $page );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'misc-pub-section', $output );
		$this->assertStringContainsString( 'Be careful', $output );
		$this->assertStringContainsString( 'untranslated options', $output );
	}

	/**
	 * Test submitbox_before_major_actions output contains HTML tags.
	 */
	public function test_submitbox_before_major_actions_contains_html() {
		$page = [
			'post_id'   => 'theme-general-settings',
			'menu_slug' => 'theme-general-settings',
		];

		ob_start();
		$this->admin->submitbox_before_major_actions( $page );
		$output = ob_get_clean();

		$this->assertStringContainsString( '<p class="misc-pub-section">', $output );
		$this->assertStringContainsString( '</p>', $output );
	}

	/**
	 * Test that submitbox_before_major_actions method is callable.
	 */
	public function test_submitbox_before_major_actions_is_callable() {
		$this->assertTrue(
			is_callable( [ $this->admin, 'submitbox_before_major_actions' ] )
		);
	}

	/**
	 * Test submitbox_before_major_actions produces no output for invalid page data.
	 */
	public function test_submitbox_before_major_actions_with_invalid_page() {
		$invalid_pages = [
			null,
			[],
			[ 'menu_slug' => 'test' ],
			[ 'post_id' => 123 ],
		];

		foreach ( $invalid_pages as $page ) {
			ob_start();
			$this->admin->submitbox_before_major_actions( $page );
			$output = ob_get_clean();

			$this->assertSame( '', $output, 'No output should be produced for invalid page data: ' . wp_json_encode( $page ) );
		}
	}

	/**
	 * Test submitbox_before_major_actions displays the language name when a language is active.
	 */
	public function test_submitbox_before_major_actions_with_active_language_name() {
		$this->set_polylang_language( 'fr' );

		$page = [
			'post_id'   => 'theme-general-settings',
			'menu_slug' => 'theme-general-settings',
		];

		ob_start();
		$this->admin->submitbox_before_major_actions( $page );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'Français', $output, 'Output should contain the French language name.' );
		$this->assertStringNotContainsString( 'untranslated', $output, 'Output should NOT contain the untranslated message.' );
	}
}
