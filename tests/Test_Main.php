<?php
/**
 * Class Test_Main
 *
 * @package BEA\ACF_Options_For_Polylang
 */

namespace BEA\ACF_Options_For_Polylang\Tests;

use BEA\ACF_Options_For_Polylang\Main;
use BEA\ACF_Options_For_Polylang\Helpers;

/**
 * Test case for the Main class.
 */
class Test_Main extends \WP_UnitTestCase {

	/**
	 * Instance of Main class.
	 *
	 * @var Main
	 */
	private $main;
	private $previous_language;

	/**
	 * Set up the test.
	 */
	public function set_up() {
		parent::set_up();

		$this->previous_language = PLL()->curlang;
		set_current_screen( 'front' );
		acf_get_store( 'values' )->reset();

		$this->main = Main::get_instance();
	}

	/**
	 * Tear down the test.
	 */
	public function tear_down() {
		PLL()->curlang = $this->previous_language;
		acf_get_store( 'values' )->reset();
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * Keep the WordPress locale independent of Polylang.
	 */
	private function set_polylang_language( string $slug ): void {
		PLL()->curlang = PLL()->model->get_language( $slug );
		$this->assertSame( $slug, pll_current_language() );
	}

	/**
	 * Test that the Main class is instantiated correctly.
	 */
	public function test_main_instance_exists() {
		$this->assertInstanceOf( Main::class, $this->main );
	}

	/**
	 * Test that the filters are registered.
	 */
	public function test_filters_are_registered() {
		$this->assertNotFalse( has_filter( 'acf/validate_post_id', [ $this->main, 'set_options_id_lang' ] ) );
		$this->assertNotFalse( has_filter( 'acf/load_value', [ $this->main, 'maybe_load_untranslated_value' ] ) );
		$this->assertNotFalse( has_filter( 'acf/settings/current_language', [ $this->main, 'set_current_site_lang' ] ) );
		$this->assertNotFalse( has_filter( 'acf/load_value', [ $this->main, 'get_default_value' ] ) );
		$this->assertNotFalse( has_filter( 'acf/load_reference', [ $this->main, 'get_default_reference' ] ) );
	}

	/**
	 * Test set_current_site_lang method.
	 */
	public function test_set_current_site_lang() {
		PLL()->curlang = false;
		$this->assertFalse( $this->main->set_current_site_lang() );
	}

	/**
	 * Test that set_current_site_lang returns different locale when language changes at runtime.
	 *
	 * Non-regression: Ensures that a switch from French to English (or vice versa) yields
	 * the correct locale so ACF options can store/retrieve different values per language.
	 */
	public function test_set_current_site_lang_changes_with_runtime_language_switch() {
		$this->set_polylang_language( 'fr' );
		$this->assertEquals( 'fr_FR', $this->main->set_current_site_lang(), 'French locale should be returned when language is FR.' );

		$this->set_polylang_language( 'en' );
		$this->assertEquals( 'en_US', $this->main->set_current_site_lang(), 'English locale should be returned when language is EN.' );

		$this->set_polylang_language( 'fr' );
		$this->assertEquals( 'fr_FR', $this->main->set_current_site_lang(), 'Switching back to FR should return fr_FR again.' );
	}

	/**
	 * Test that set_options_id_lang returns different option IDs per current language at runtime.
	 *
	 * Non-regression: Ensures that the same logical option page (e.g. theme-general-settings)
	 * resolves to different storage keys (e.g. theme-general-settings_fr_FR vs theme-general-settings_en_US)
	 * so that values can differ between languages.
	 */
	public function test_set_options_id_lang_returns_different_id_per_runtime_language() {
		$original_id = 'theme-general-settings';
		$this->assertTrue( Helpers::is_option_page( $original_id ) );

		$this->set_polylang_language( 'fr' );
		$result_fr = $this->main->set_options_id_lang( $original_id, $original_id );
		$this->assertStringContainsString( '_fr_FR', $result_fr, 'Option ID should contain fr_FR when current language is FR.' );
		$this->assertEquals( 'theme-general-settings_fr_FR', $result_fr );

		$this->set_polylang_language( 'en' );
		$result_en = $this->main->set_options_id_lang( $original_id, $original_id );
		$this->assertStringContainsString( '_en_US', $result_en, 'Option ID should contain en_US when current language is EN.' );
		$this->assertEquals( 'theme-general-settings_en_US', $result_en );

		$this->assertNotEquals( $result_fr, $result_en, 'Option IDs must differ between FR and EN so values can differ per language.' );
	}

	/**
	 * Test get_default_reference method.
	 */
	public function test_get_default_reference_with_existing_reference() {
		$reference   = 'field_123456';
		$field_name  = 'test_field';
		$post_id     = 'options';

		$result = $this->main->get_default_reference( $reference, $field_name, $post_id );

		// Should return the existing reference.
		$this->assertEquals( $reference, $result );
	}

	/**
	 * Test get_default_reference method with localized post_id.
	 */
	public function test_get_default_reference_with_localized_post_id() {
		$this->set_polylang_language( 'fr' );
		update_option( '_options_site_title', 'field_site_title' );
		$this->assertSame( 'field_site_title', $this->main->get_default_reference( '', 'site_title', 'options_fr_FR' ) );
	}

	/**
	 * Test set_options_id_lang with a non-option page.
	 */
	public function test_set_options_id_lang_with_non_option_page() {
		$future_post_id   = '123';
		$original_post_id = '123';

		$result = $this->main->set_options_id_lang( $future_post_id, $original_post_id );

		// Should return the same post ID.
		$this->assertEquals( $future_post_id, $result );
	}

	/**
	 * Numeric post IDs must stay intact even when a language suffix is active.
	 */
	public function test_set_options_id_lang_preserves_numeric_post_ids() {
		$this->set_polylang_language( 'en' );
		$post = self::factory()->post->create_and_get();

		$this->assertSame( 'theme-general-settings_en_US', $this->main->set_options_id_lang( 'theme-general-settings', 'theme-general-settings' ) );
		$this->assertSame( $post->ID, $this->main->set_options_id_lang( $post->ID, $post->ID ) );
		$this->assertSame( $post->ID, $this->main->set_options_id_lang( $post->ID, $post ) );
	}

	/**
	 * Test set_options_id_lang with already localized post_id.
	 */
	public function test_set_options_id_lang_with_already_localized() {
		$this->set_polylang_language( 'fr' );
		$future_post_id   = 'options_fr_FR';
		$original_post_id = 'options_fr_FR';

		$result = $this->main->set_options_id_lang( $future_post_id, $original_post_id );

		// Should return the same post ID.
		$this->assertEquals( $future_post_id, $result );
	}

	/**
	 * Test get_default_value in admin context.
	 */
	public function test_get_default_value_in_admin() {
		$this->set_polylang_language( 'en' );
		update_option( 'options_site_title', 'Shared' );
		$field = acf_get_field( 'field_site_title' );
		set_current_screen( 'toplevel_page_theme-general-settings' );
		$this->assertNull( $this->main->get_default_value( null, 'options_en_US', $field ) );
		set_current_screen( 'front' );
		$this->assertSame( 'Shared', $this->main->get_default_value( null, 'options_en_US', $field ) );
	}

	/**
	 * Test get_default_value with non-empty value.
	 */
	public function test_get_default_value_with_non_empty_value() {
		$this->set_polylang_language( 'en' );
		update_option( 'options_site_title', 'Shared' );
		update_option( 'options_en_US_site_title', 'English' );
		$field = acf_get_field( 'field_site_title' );
		$this->assertSame( 'English', $this->main->get_default_value( 'English', 'options_en_US', $field ) );
	}

	/**
	 * Test get_default_value with filter to disable default.
	 */
	public function test_get_default_value_with_filter_disabled() {
		$this->set_polylang_language( 'fr' );
		update_option( 'options_site_title', 'Shared' );
		$field = acf_get_field( 'field_site_title' );
		add_filter( 'bea.aofp.get_default', '__return_false' );
		$this->assertSame( '', $this->main->get_default_value( '', 'options_fr_FR', $field ) );
		remove_filter( 'bea.aofp.get_default', '__return_false' );
		$this->assertSame( 'Shared', $this->main->get_default_value( '', 'options_fr_FR', $field ) );
	}

	/**
	 * Test maybe_load_untranslated_value returns value when not in untranslated context.
	 */
	public function test_maybe_load_untranslated_value_returns_value_when_not_in_untranslated_context() {
		$value   = 'original_value';
		$post_id = 'theme-general-settings_fr_FR';
		$field   = [
			'type' => 'text',
			'name' => 'site_title',
			'key'  => 'field_site_title',
		];

		$result = $this->main->maybe_load_untranslated_value( $value, $post_id, $field );

		$this->assertEquals( $value, $result );
	}

	/**
	 * Test maybe_load_untranslated_value returns value when post_id is not localized.
	 */
	public function test_maybe_load_untranslated_value_returns_value_when_post_id_not_localized() {
		Main::switch_to_untranslated();
		try {
			$value   = 'original_value';
			$post_id = 'theme-general-settings';
			$field   = [
				'type' => 'text',
				'name' => 'site_title',
				'key'  => 'field_site_title',
			];

			$result = $this->main->maybe_load_untranslated_value( $value, $post_id, $field );

			$this->assertEquals( $value, $result );
		} finally {
			Main::restore_current_lang();
		}
	}

	/**
	 * Test maybe_load_untranslated_value returns value when post_id is not an option key.
	 */
	public function test_maybe_load_untranslated_value_returns_value_when_not_option_key() {
		Main::switch_to_untranslated();
		try {
			$value   = 'original_value';
			$post_id = 'my_custom_thing_fr_FR';
			$field   = [
				'type' => 'text',
				'name' => 'some_field',
				'key'  => 'field_some_field',
			];

			$result = $this->main->maybe_load_untranslated_value( $value, $post_id, $field );

			$this->assertEquals( $value, $result );
		} finally {
			Main::restore_current_lang();
		}
	}

	/**
	 * Test maybe_load_untranslated_value loads unsuffixed value in untranslated context.
	 */
	public function test_maybe_load_untranslated_value_loads_unsuffixed_value_in_untranslated_context() {
		$this->set_polylang_language( 'fr' );

		// Store the value directly in the DB the way ACF does for options pages.
		update_option( 'theme-general-settings_site_title', 'Default Title' );
		update_option( '_theme-general-settings_site_title', 'field_site_title' );

		Main::switch_to_untranslated();
		try {
			$field = acf_get_field( 'field_site_title' );
			$result = $this->main->maybe_load_untranslated_value( '', 'theme-general-settings_fr_FR', $field );

			$this->assertEquals( 'Default Title', $result );
		} finally {
			Main::restore_current_lang();
		}
	}

	/**
	 * Test switch_to_untranslated causes set_options_id_lang to return unsuffixed post_id,
	 * and restore_current_lang re-enables the suffix.
	 */
	public function test_switch_to_untranslated_and_restore() {
		$original_id = 'theme-general-settings';
		$this->assertTrue( Helpers::is_option_page( $original_id ) );

		$this->set_polylang_language( 'en' );

		Main::switch_to_untranslated();
		try {
			$result_during = $this->main->set_options_id_lang( $original_id, $original_id );
			$this->assertEquals( $original_id, $result_during, 'In untranslated context, post_id should not be suffixed.' );
		} finally {
			Main::restore_current_lang();
		}
		$result_after = $this->main->set_options_id_lang( $original_id, $original_id );
		$this->assertStringContainsString( '_en_US', $result_after, 'After restore, post_id should be suffixed again.' );
	}

	/**
	 * Test that nested switch_to_untranslated calls require matching restore_current_lang calls.
	 */
	public function test_switch_to_untranslated_nesting() {
		$original_id = 'theme-general-settings';
		$this->assertTrue( Helpers::is_option_page( $original_id ) );

		$this->set_polylang_language( 'en' );

		Main::switch_to_untranslated();
		try {
			Main::switch_to_untranslated();
			Main::restore_current_lang();
			$this->assertSame( $original_id, $this->main->set_options_id_lang( $original_id, $original_id ) );
		} finally {
			Main::restore_current_lang();
		}
		$result = $this->main->set_options_id_lang( $original_id, $original_id );
		$this->assertStringContainsString( '_en_US', $result, 'After all restores, post_id should be suffixed again.' );
	}

	/**
	 * Test that restore_current_lang without prior switch is a safe no-op.
	 */
	public function test_restore_current_lang_without_switch_is_noop() {
		$original_id = 'theme-general-settings';
		$this->assertTrue( Helpers::is_option_page( $original_id ) );

		$this->set_polylang_language( 'en' );

		Main::restore_current_lang();

		$result = $this->main->set_options_id_lang( $original_id, $original_id );
		$this->assertStringContainsString( '_en_US', $result, 'restore_current_lang without switch should not affect behavior.' );
	}

	/**
	 * Test get_default_value falls back to default when localized value is empty.
	 */
	public function test_get_default_value_falls_back_to_default_when_empty() {
		$this->set_polylang_language( 'fr' );

		update_option( 'options_site_title', 'Default Title' );
		update_option( 'options_fr_FR_site_title', '' );
		$field = acf_get_field( 'field_site_title' );
		$this->assertSame( 'Default Title', $this->main->get_default_value( '', 'options_fr_FR', $field ) );
	}

	/**
	 * Test get_default_value falls back when ACF already replaced a missing localized value by the field default_value.
	 *
	 * ACF applies `default_value` before `acf/load_value`: a true_false field with default 0 reaches the filter as 0.
	 */
	public function test_get_default_value_falls_back_when_localized_value_is_field_default() {
		$this->set_polylang_language( 'fr' );
		set_current_screen( 'front' );

		update_option( 'options_display_overline', '1' );
		update_option( '_options_display_overline', 'field_display_overline' );
		acf_get_store( 'values' )->reset();

		$field = [
			'type'          => 'true_false',
			'name'          => 'display_overline',
			'key'           => 'field_display_overline',
			'default_value' => 0,
		];

		$localized_post_id = 'options_' . pll_current_language( Helpers::get_lang_attribute() );

		$result = $this->main->get_default_value( 0, $localized_post_id, $field );

		$this->assertSame( '1', $result );
	}

	/**
	 * Test get_default_value keeps a value explicitly stored for the current language, even 0.
	 */
	public function test_get_default_value_keeps_stored_localized_falsy_value() {
		$this->set_polylang_language( 'fr' );
		set_current_screen( 'front' );

		$localized_post_id = 'options_' . pll_current_language( Helpers::get_lang_attribute() );

		update_option( 'options_display_overline', '1' );
		update_option( '_options_display_overline', 'field_display_overline' );
		update_option( $localized_post_id . '_display_overline', '0' );
		update_option( '_' . $localized_post_id . '_display_overline', 'field_display_overline' );
		acf_get_store( 'values' )->reset();

		$field = [
			'type'          => 'true_false',
			'name'          => 'display_overline',
			'key'           => 'field_display_overline',
			'default_value' => 0,
		];

		$result = $this->main->get_default_value( '0', $localized_post_id, $field );

		$this->assertSame( '0', $result );
	}

	/**
	 * Test get_default_value leaves the value of a numeric post id untouched when nothing is stored.
	 *
	 * The stored-value check only applies to localized option ids. original_option_id() returns 0
	 * for a numeric post id: falling back would replace the loaded value (here set by an earlier
	 * acf/load_value callback) by acf_get_value( 0 ), i.e. the bare field default_value.
	 */
	public function test_get_default_value_keeps_value_for_numeric_post_id() {
		$this->set_polylang_language( 'fr' );
		add_filter( 'bea.aofp.get_default_enable', '__return_true' );

		$post_id = self::factory()->post->create();
		acf_get_store( 'values' )->reset();

		$field = [
			'type'          => 'text',
			'name'          => 'subtitle',
			'key'           => 'field_subtitle',
			'default_value' => 'Default subtitle',
		];

		$result = $this->main->get_default_value( 'Computed subtitle', $post_id, $field );

		remove_filter( 'bea.aofp.get_default_enable', '__return_true' );

		$this->assertSame( 'Computed subtitle', $result );
	}

	public function test_empty_gallery_uses_ordered_shared_ids() {
		$this->set_polylang_language( 'fr' );
		update_option( 'options_gallery', [ 15, 12 ] );
		$field = acf_get_field( 'field_gallery' );
		foreach ( [ [], [ '', '' ] ] as $empty ) {
			update_option( 'options_fr_FR_gallery', $empty );
			$this->assertSame( [ 15, 12 ], $this->main->get_default_value( $empty, 'options_fr_FR', $field ) );
		}
	}

	public function test_null_uses_shared_value() {
		$this->set_polylang_language( 'en' );
		update_option( 'options_site_title', 'Common title' );
		$field = acf_get_field( 'field_site_title' );
		$this->assertSame( 'Common title', $this->main->get_default_value( null, 'options_en_US', $field ) );
	}

	public function test_empty_repeater_uses_the_shared_rows() {
		$this->set_polylang_language( 'fr' );
		update_option( 'options_links', 2 );
		update_option( 'options_links_0_label', 'First' );
		update_option( 'options_links_1_label', 'Second' );
		update_option( 'options_fr_FR_links', '' );
		$field = acf_get_field( 'field_links_repeater' );
		$rows  = $this->main->get_default_value( '', 'options_fr_FR', $field );
		$this->assertCount( 2, $rows );
		$this->assertSame( [ 'First', 'Second' ], array_column( $rows, 'field_link_label' ) );
	}

	public function test_default_enable_filter_can_force_retrieval_in_admin() {
		$this->set_polylang_language( 'en' );
		set_current_screen( 'edit-post' );
		add_filter( 'bea.aofp.get_default_enable', '__return_true' );
		update_option( 'options_site_title', 'Forced Default' );
		$field = acf_get_field( 'field_site_title' );
		$this->assertSame( 'Forced Default', $this->main->get_default_value( '', 'options_en_US', $field ) );
	}

	public function test_only_repeater_subfields_skip_positional_fallback() {
		$this->set_polylang_language( 'en' );
		set_current_screen( 'front' );
		update_option( 'options_links_0_url', 'https://example.org/shared' );
		$field = [
			'type' => 'url',
			'name' => 'links_0_url',
			'key'  => 'field_link_url',
		];

		// A top-level field can have the same name as a row subfield.
		$this->assertSame( 'https://example.org/shared', $this->main->get_default_value( '', 'options_en_US', $field ) );
		$field['parent_repeater'] = 'field_links_repeater';
		$this->assertSame( '', $this->main->get_default_value( '', 'options_en_US', $field ) );
		$this->assertNull( $this->main->get_default_value( null, 'options_en_US', $field ) );
	}
}
