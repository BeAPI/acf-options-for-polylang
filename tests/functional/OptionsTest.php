<?php
namespace BEA\ACF_Options_For_Polylang\Tests;

/**
 * Exercise the public ACF API, real Polylang languages and WordPress storage.
 * WP_UnitTestCase rolls back writes and restores hooks after each test.
 */
class OptionsTest extends \WP_UnitTestCase {
	private const PAGE = 'theme-general-settings';
	private $previous_language;

	public function set_up() {
		parent::set_up();
		$this->previous_language = PLL()->curlang;
		set_current_screen( 'front' );
		$this->language( 'fr' );
		$this->assertNotEmpty( acf_get_options_page( self::PAGE ) );
	}

	public function tear_down() {
		PLL()->curlang = $this->previous_language;
		acf_get_store( 'values' )->reset();
		parent::tear_down();
	}

	private function language( $slug ) {
		PLL()->curlang = $slug ? PLL()->model->get_language( $slug ) : false;
		$this->assertSame( $slug, pll_current_language() );
		acf_get_store( 'values' )->reset();
	}

	public function test_existing_unsuffixed_data_is_shared_without_copying_into_translations() {
		update_option( 'theme-general-settings_site_title', 'Before activation' );
		update_option( '_theme-general-settings_site_title', 'field_site_title' );
		$this->language( false );
		$this->assertSame( 'Before activation', get_field( 'site_title', self::PAGE ) );
		$this->language( 'fr' );
		update_field( 'field_site_title', 'Bonjour', self::PAGE );
		$this->language( 'en' );
		$this->assertSame( 'Before activation', get_field( 'site_title', self::PAGE ) );
		$this->assertFalse( get_option( self::PAGE . '_en_US_site_title' ) );
		$this->assertFalse( get_option( '_' . self::PAGE . '_en_US_site_title' ) );
		$this->language( false );
		update_field( 'field_site_title', 'After edit', self::PAGE );
		$this->assertSame( 'After edit', get_option( self::PAGE . '_site_title' ) );
		$this->language( 'en' );
		$this->assertSame( 'After edit', get_field( 'site_title', self::PAGE ) );
		$this->language( 'fr' );
		$this->assertSame( 'Bonjour', get_field( 'site_title', self::PAGE ) );
	}

	public function test_explicit_context_ignores_disabled_fallback_without_polluting_cached_values() {
		$this->language( false );
		update_field( 'field_site_title', 'Common', self::PAGE );
		$this->language( 'en' );
		update_field( 'field_site_title', 'English', self::PAGE );
		update_field( 'field_site_description', 'Local only', self::PAGE );
		add_filter( 'bea.aofp.get_default', '__return_false' );
		$this->assertSame( 'English', get_field( 'site_title', self::PAGE ) );
		bea_aofp_switch_to_untranslated();
		try {
			$this->assertSame( 'Common', get_field( 'site_title', self::PAGE ) );
			$this->assertNull( get_field( 'site_description', self::PAGE ) );
			$this->assertSame( 'en', pll_current_language() );
		} finally {
			bea_aofp_restore_current_lang();
		}
		$this->assertSame( 'English', get_field( 'site_title', self::PAGE ) );
		bea_aofp_restore_current_lang();
		$this->assertSame( 'Local only', get_field( 'site_description', self::PAGE ) );
	}

	public function test_repeater_fallback_preserves_order_and_relationships_without_appending_shared_rows() {
		$first  = self::factory()->post->create();
		$second = self::factory()->post->create();
		$this->language( false );
		update_field(
			'field_links_repeater',
			[
				[
					'field_link_label' => 'A',
					'field_link_related_post' => [ $first ],
				],
				[
					'field_link_label' => 'B',
					'field_link_related_post' => [ $second ],
				],
			],
			self::PAGE
		);
		$this->language( 'en' );
		$rows = get_field( 'links', self::PAGE );
		$this->assertSame( [ 'A', 'B' ], array_column( $rows, 'label' ) );
		$this->assertSame( $first, $rows[0]['related_post'][0]->ID );
		$this->assertSame( $second, $rows[1]['related_post'][0]->ID );
		foreach ( [
			'A' => $first,
			'B' => $second,
		] as $label => $id ) {
			$this->assertTrue( have_rows( 'links', self::PAGE ) );
			the_row();
			$this->assertSame( $label, get_sub_field( 'label' ) );
			$this->assertSame( $id, get_sub_field( 'related_post' )[0]->ID );
		}
		$this->assertFalse( have_rows( 'links', self::PAGE ) );

		$this->save_link( 'C', $second );
		acf_get_store( 'values' )->reset();
		$this->assert_link( 'C', $second );
	}

	public function test_partial_repeater_does_not_inherit_subfields_by_row_position() {
		$shared = self::factory()->post->create();
		$local  = self::factory()->post->create();
		$this->language( false );
		$this->save_link( 'A', $shared, 'https://example.org/shared' );
		$this->language( 'en' );
		$this->save_link( 'C', $local, '' );
		$this->assertSame( '', get_option( self::PAGE . '_en_US_links_0_url' ) );
		acf_get_store( 'values' )->reset();
		$this->assert_link( 'C', $local );
		$this->assertSame( '', get_field( 'links', self::PAGE )[0]['url'], 'F4: row C must not inherit the URL of unrelated shared row A.' );
	}

	public function test_exclusion_is_bidirectional_and_does_not_affect_other_pages() {
		add_filter( 'bea.aofp.excluded_post_ids', static fn() => [ self::PAGE ] );
		update_field( 'field_site_title', 'Paris', self::PAGE );
		update_field( 'field_site_title', 'Accueil', 'options' );
		$this->language( 'en' );
		$this->assertSame( 'Paris', get_field( 'site_title', self::PAGE ) );
		update_field( 'field_site_title', 'London', self::PAGE );
		update_field( 'field_site_title', 'Home', 'options' );
		$this->language( 'fr' );
		$this->assertSame( 'London', get_field( 'site_title', self::PAGE ) );
		$this->assertSame( 'Accueil', get_field( 'site_title', 'option' ) );
	}

	public function test_writes_are_isolated_across_languages_and_pages() {
		foreach ( [ self::PAGE, 'options' ] as $page ) {
			foreach ( [
				'fr' => 'fr_FR',
				'en' => 'en_US',
			] as $slug => $locale ) {
				$this->language( $slug );
				update_field( 'field_site_title', "$page-$slug", $page );
				$this->assertSame( "$page-$slug", get_option( "{$page}_{$locale}_site_title" ) );
				$this->assertSame( 'field_site_title', get_option( "_{$page}_{$locale}_site_title" ) );
				$this->assertFalse( get_option( "{$page}_site_title" ) );
			}
		}

		foreach ( [ 'fr', 'en' ] as $slug ) {
			$this->language( $slug );
			$this->assertSame( self::PAGE . "-$slug", get_field( 'site_title', self::PAGE ) );
			$this->assertSame( "options-$slug", get_field( 'site_title', 'option' ) );
			$this->assertSame( "options-$slug", get_field( 'site_title', 'options' ) );
			ob_start();
			the_field( 'site_title', self::PAGE );
			$this->assertSame( self::PAGE . "-$slug", ob_get_clean() );
		}
	}

	public function test_shared_update_changes_only_inherited_fields() {
		$this->language( false );
		update_field( 'field_site_title', 'Welcome', self::PAGE );
		$this->language( 'fr' );
		update_field( 'field_site_title', 'French title', self::PAGE );
		$this->language( 'en' );
		update_field( 'field_site_description', 'News', self::PAGE );
		$this->assertSame( 'Welcome', get_field( 'site_title', self::PAGE ) );
		$this->assertSame( 'News', get_field( 'site_description', self::PAGE ) );
		$this->language( false );
		update_field( 'field_site_title', 'New', self::PAGE );
		$this->language( 'en' );
		$this->assertSame( 'New', get_field( 'site_title', self::PAGE ) );
		$this->assertSame( 'News', get_field( 'site_description', self::PAGE ) );
		$this->language( 'fr' );
		$this->assertSame( 'French title', get_field( 'site_title', self::PAGE ) );
	}

	public function test_global_opt_out_preserves_translations_on_both_pages() {
		$pages = [ self::PAGE, 'options' ];
		$this->language( false );
		foreach ( $pages as $id ) {
			update_field( 'field_site_title', "Shared-$id", $id );
		}
		$this->language( 'en' );
		foreach ( $pages as $id ) {
			update_field( 'field_site_description', "Local-$id", $id );
			$this->assertSame( "Shared-$id", get_field( 'site_title', $id ) );
		}
		add_filter( 'bea.aofp.get_default', '__return_false' );
		acf_get_store( 'values' )->reset();
		foreach ( $pages as $id ) {
			$this->assertSame( '', get_field( 'site_title', $id ) );
			$this->assertSame( "Local-$id", get_field( 'site_description', $id ) );
		}
	}

	public function test_shared_reference_formats_an_untranslated_relationship() {
		acf_add_local_field(
			[
				'key'           => 'field_probe_relation',
				'name'          => 'probe_relation',
				'type'          => 'relationship',
				'return_format' => 'object',
			]
		);
		$id = self::factory()->post->create();
		$this->language( false );
		update_field( 'field_probe_relation', [ $id ], self::PAGE );
		$this->language( 'en' );
		$this->assertFalse( get_option( '_' . self::PAGE . '_en_US_probe_relation' ) );
		$this->assertSame( 'field_probe_relation', acf_get_reference( 'probe_relation', self::PAGE . '_en_US' ) );
		$posts = get_field( 'probe_relation', self::PAGE );
		$this->assertCount( 1, $posts );
		$this->assertInstanceOf( \WP_Post::class, $posts[0] );
		$this->assertSame( $id, $posts[0]->ID );
	}

	public function test_existing_locale_keys_keep_their_field_reference() {
		$id = self::PAGE . '_fr_FR';
		update_field( 'field_site_title', 'Original', self::PAGE );
		acf_get_store( 'values' )->reset();
		$this->assertSame( $id, acf_get_valid_post_id( $id ) );
		$this->assertSame( 'Original', get_field( 'site_title', $id ) );
		$this->assertSame( 'field_site_title', acf_get_reference( 'site_title', $id ) );
		$this->assertFalse( get_option( $id . '_fr_FR_site_title' ) );
	}

	public function test_deleted_translation_reverts_to_shared_value_only_on_front() {
		$this->language( false );
		update_field( 'field_site_title', 'Shared', self::PAGE );
		$this->language( 'fr' );
		update_field( 'field_site_title', 'French title', self::PAGE );
		$this->language( 'en' );
		update_field( 'field_site_title', 'Local', self::PAGE );
		$this->assertTrue( delete_field( 'site_title', self::PAGE ) );
		$this->assertSame( 'Shared', get_field( 'site_title', self::PAGE ) );

		set_current_screen( 'toplevel_page_theme-general-settings' );
		acf_get_store( 'values' )->reset();
		$this->assertSame( '', get_field( 'site_title', self::PAGE ) );
		set_current_screen( 'front' );
		$this->language( 'fr' );
		$this->assertSame( 'French title', get_field( 'site_title', self::PAGE ) );
	}

	public function test_missing_boolean_and_explicit_false_are_distinct() {
		$this->language( false );
		update_field( 'field_enable_feature', 1, self::PAGE );
		$this->language( 'fr' );
		$this->assertTrue( get_field( 'enable_feature', self::PAGE ) );
		update_field( 'field_enable_feature', 0, self::PAGE );
		acf_get_store( 'values' )->reset();
		$this->assertFalse( get_field( 'enable_feature', self::PAGE ) );
		$this->language( 'en' );
		$this->assertTrue( get_field( 'enable_feature', self::PAGE ) );
		$this->language( false );
		$this->assertTrue( delete_field( 'enable_feature', self::PAGE ) );
		$this->language( 'en' );
		$this->assertFalse( get_field( 'field_enable_feature', self::PAGE ) );
	}

	public function test_empty_text_falls_back_but_zero_is_preserved() {
		$this->language( false );
		update_field( 'field_site_title', 'Shared', self::PAGE );
		$this->language( 'fr' );
		foreach ( [
			''  => 'Shared',
			'0' => '0',
		] as $text => $expected ) {
			update_field( 'field_site_title', (string) $text, self::PAGE );
			acf_get_store( 'values' )->reset();
			$this->assertSame( $expected, get_field( 'site_title', self::PAGE ) );
		}
	}

	public function test_fallback_filter_is_scoped_to_the_unsuffixed_page() {
		$this->language( false );
		update_field( 'field_site_title', 'Shared', self::PAGE );
		update_field( 'field_site_title', 'Other', 'options' );
		$this->language( 'fr' );
		add_filter(
			'bea.aofp.get_default',
			static function ( $enabled, $page ) {
				return self::PAGE !== $page && $enabled;
			},
			10,
			2
		);
		$this->assertSame( '', get_field( 'site_title', self::PAGE ) );
		$this->assertSame( 'Other', get_field( 'site_title', 'options' ) );
	}

	public function test_excluded_page_stays_shared() {
		add_filter( 'bea.aofp.excluded_post_ids', static fn() => [ self::PAGE ] );
		update_field( 'field_site_title', 'Shared', self::PAGE );
		$this->language( 'en' );
		$this->assertSame( 'Shared', get_field( 'site_title', self::PAGE ) );
		$this->assertFalse( get_option( self::PAGE . '_fr_FR_site_title' ) );
	}

	public function test_excluded_post_id_containing_options_uses_one_storage_key() {
		$page = 'custom_options_page_post_id';
		acf_add_options_page(
			[
				'page_title' => 'Shared page',
				'menu_slug'  => 'shared-page',
				'post_id'    => $page,
			]
		);
		add_filter( 'bea.aofp.excluded_post_ids', static fn() => [ $page ] );
		$this->language( false );
		$this->assertFalse( \BEA\ACF_Options_For_Polylang\Helpers::is_option_page( $page ) );
		$this->language( 'fr' );
		update_field( 'field_site_title', 'Shared', $page );
		$this->assertSame( 'Shared', get_option( $page . '_site_title' ) );
		$this->assertFalse( get_option( $page . '_fr_FR_site_title' ) );
		$this->language( 'en' );
		$this->assertSame( 'Shared', get_field( 'site_title', $page ) );
	}

	public function test_slug_filter_changes_storage_and_fallback() {
		add_filter( 'bea.aofp.lang_attribute', static fn() => 'slug' );
		$this->language( false );
		update_field( 'field_site_title', 'Shared', self::PAGE );
		$this->assertSame( 'Shared', get_option( self::PAGE . '_site_title' ) );
		$this->language( 'fr' );
		update_field( 'field_site_title', 'French', self::PAGE );
		$this->assertSame( 'French', get_option( self::PAGE . '_fr_site_title' ) );
		$this->language( 'en' );
		$this->assertSame( 'Shared', get_field( 'site_title', self::PAGE ) );
		update_field( 'field_site_title', 'English', self::PAGE );
		$this->assertSame( 'English', get_option( self::PAGE . '_en_site_title' ) );
		$this->assertFalse( get_option( self::PAGE . '_en_US_site_title' ) );
		foreach ( [
			'fr' => 'French',
			'en' => 'English',
		] as $lang => $expected ) {
			$this->language( $lang );
			$this->assertSame( $expected, get_field( 'site_title', self::PAGE ) );
		}
	}

	public function test_repeater_relationship_and_nested_context_restore() {
		$default = self::factory()->post->create();
		$local   = self::factory()->post->create();
		$this->language( false );
		$this->save_link( 'Shared', $default );
		$this->language( 'en' );
		$this->assert_link( 'Shared', $default );
		$this->save_link( 'English', $local );
		acf_get_store( 'values' )->reset();
		$this->assert_link( 'English', $local );

		bea_aofp_switch_to_untranslated();
		try {
			$this->assert_link( 'Shared', $default );
			bea_aofp_switch_to_untranslated();
			try {
				$this->assert_link( 'Shared', $default );
			} finally {
				bea_aofp_restore_current_lang();
			}
			$this->assert_link( 'Shared', $default );
		} finally {
			bea_aofp_restore_current_lang();
		}
		$this->assert_link( 'English', $local );
		bea_aofp_restore_current_lang();
		$this->assert_link( 'English', $local );
	}

	private function save_link( $label, $post_id, $url = '' ) {
		$row = [
			'field_link_label'        => $label,
			'field_link_url'          => $url,
			'field_link_related_post' => [ $post_id ],
		];
		update_field( 'field_links_repeater', [ $row ], self::PAGE );
	}

	private function assert_link( $label, $post_id ) {
		$this->assertTrue( have_rows( 'links', self::PAGE ) );
		the_row();
		$this->assertSame( $label, get_sub_field( 'label' ) );
		$this->assertSame( $post_id, get_sub_field( 'related_post' )[0]->ID );
		$this->assertFalse( have_rows( 'links', self::PAGE ) );
	}

	public function test_registered_name_attribute_uses_a_single_suffix_and_keeps_the_reference() {
		add_filter( 'bea.aofp.lang_attribute', static fn() => 'name' );
		update_field( 'field_site_title', 'Bonjour', self::PAGE );
		$id = self::PAGE . '_Français';
		$this->assertSame( 'Bonjour', get_option( $id . '_site_title' ) );
		$this->assertSame( 'field_site_title', get_option( '_' . $id . '_site_title' ) );
		$this->assertSame( $id, acf_get_valid_post_id( $id ) );
		$this->assertSame( 'Bonjour', get_field( 'site_title', $id ) );
	}

	public function test_other_wordpress_objects_do_not_inherit_options() {
		$this->language( false );
		update_field( 'field_site_title', 'Common', 'options' );
		$objects = [
			self::factory()->post->create_and_get(),
			self::factory()->user->create_and_get(),
			self::factory()->term->create_and_get(),
			self::factory()->comment->create_and_get(),
		];
		$this->language( 'fr' );
		foreach ( $objects as $object ) {
			update_field( 'field_site_title', get_class( $object ), $object );
		}
		$this->language( 'en' );
		foreach ( $objects as $object ) {
			$this->assertSame( get_class( $object ), get_field( 'site_title', $object ) );
		}
	}

	public function test_numeric_zero_is_a_local_value() {
		acf_add_local_field(
			[
				'key'  => 'field_probe_number',
				'name' => 'probe_number',
				'type' => 'number',
			]
		);
		$this->language( false );
		update_field( 'field_probe_number', 7, self::PAGE );
		$this->language( 'en' );
		$this->assertSame( 7, get_field( 'probe_number', self::PAGE ) );
		update_field( 'field_probe_number', 0, self::PAGE );
		acf_get_store( 'values' )->reset();
		$this->assertSame( 0, get_field( 'probe_number', self::PAGE ) );
	}

	public function test_cleared_title_tracks_later_shared_edits() {
		$this->language( false );
		update_field( 'field_site_title', 'Shared', self::PAGE );
		$this->language( 'en' );
		update_field( 'field_site_title', 'Local', self::PAGE );
		update_field( 'field_site_title', '', self::PAGE );
		acf_get_store( 'values' )->reset();
		$this->assertSame( 'Shared', get_field( 'site_title', self::PAGE ) );
		$this->language( false );
		update_field( 'field_site_title', 'Updated', self::PAGE );
		$this->language( 'en' );
		$this->assertSame( 'Updated', get_field( 'site_title', self::PAGE ) );
		$this->assertSame( '', get_option( self::PAGE . '_en_US_site_title' ) );
	}

	public function test_legacy_empty_gallery_inherits_ordered_images_and_keeps_local_false() {
		$this->language( false );
		update_field( 'field_gallery', [ 15, 12 ], self::PAGE );
		update_field( 'field_enable_feature', 1, self::PAGE );
		$this->language( 'en' );
		update_field( 'field_gallery', [], self::PAGE );
		update_field( 'field_enable_feature', 0, self::PAGE );
		acf_get_store( 'values' )->reset();
		$this->assertSame( [ 15, 12 ], array_map( 'intval', get_field( 'gallery', self::PAGE, false ) ) );
		$this->assertFalse( get_field( 'enable_feature', self::PAGE ) );
	}

	public function test_regular_post_is_not_localized() {
		$post_id = self::factory()->post->create();
		update_field( 'field_site_title', 'Post', $post_id );
		$this->language( 'en' );
		$this->assertSame( 'Post', get_field( 'site_title', $post_id ) );
		$this->assertSame( 'Post', get_post_meta( $post_id, 'site_title', true ) );
	}

	public function test_slug_repeater_inherits_whole_rows_but_not_missing_local_subfields() {
		add_filter( 'bea.aofp.lang_attribute', static fn() => 'slug' );
		$this->language( false );
		$shared = [
			'field_link_label' => 'Shared',
			'field_link_url'   => 'https://example.org/shared',
		];
		update_field( 'field_links_repeater', [ $shared ], 'options' );

		$this->language( 'en' );
		$this->assertSame( 'https://example.org/shared', get_field( 'links', 'options' )[0]['url'] );

		update_field( 'field_links_repeater', [ [ 'field_link_label' => 'Local' ] ], 'options' );
		$this->assertFalse( get_option( 'options_en_links_0_url' ) );
		acf_get_store( 'values' )->reset();
		$this->assertTrue( have_rows( 'links', 'options' ) );
		the_row();
		$this->assertSame( 'Local', get_sub_field( 'label' ) );
		$this->assertSame( '', get_sub_field( 'url' ) );
		$this->assertFalse( have_rows( 'links', 'options' ) );

		update_field( 'field_links_repeater', [], 'options' );
		acf_get_store( 'values' )->reset();
		$this->assertSame( 'https://example.org/shared', get_field( 'links', 'options' )[0]['url'] );
	}
}
