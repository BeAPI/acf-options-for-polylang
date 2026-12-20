<?php
namespace BEA\ACF_Options_For_Polylang\Tests;

use BEA\ACF_Options_For_Polylang\Admin;

class Test_Inheritance extends \WP_UnitTestCase {
	private const PAGE = 'theme-general-settings';
	private $previous;
	private $admin;

	public function set_up() {
		parent::set_up();
		global $plugin_page;
		$this->previous = [ PLL()->curlang, $plugin_page, $_POST, get_current_user_id() ]; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Preserve test state.
		$plugin_page = self::PAGE;
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'editor' ] ) );
		Admin::destroy();
		$this->admin = Admin::get_instance();
		$this->language( 'en' );
	}

	public function tear_down() {
		global $plugin_page;
		list( PLL()->curlang, $plugin_page, $_POST, $user ) = $this->previous;
		wp_set_current_user( $user );
		set_current_screen( 'front' );
		acf_get_store( 'values' )->reset();
		parent::tear_down();
	}

	private function language( $slug ) {
		PLL()->curlang = $slug ? PLL()->model->get_language( $slug ) : false;
		set_current_screen( 'front' );
		acf_get_store( 'values' )->reset();
	}

	private function control( $key ) {
		set_current_screen( 'toplevel_page_' . self::PAGE );
		$field = acf_get_field( $key );
		$field['value'] = acf_get_value( acf_get_valid_post_id( self::PAGE ), $field );
		ob_start();
		$this->admin->render_choice( acf_prepare_field( $field ) );
		return ob_get_clean();
	}

	private function form( $choices, $values ) {
		$_POST = [
			'aofp' => $choices,
			'acf' => $values,
		];
		foreach ( $choices as $key => $choice ) {
			$html = $this->control( $key );
			$this->assertSame( 1, preg_match( '/name="aofp_nonce\[' . $key . '\]" value="([^"]+)"/', $html, $match ), $html );
			$_POST['aofp_nonce'][ $key ] = $match[1];
		}
	}

	private function save() {
		acf_save_post( acf_get_valid_post_id( self::PAGE ) );
		$this->language( 'en' );
	}

	public function test_custom_empty_text_and_gallery_survive_shared_updates() {
		$this->language( false );
		update_field( 'field_site_title', 'Welcome', self::PAGE );
		update_field( 'field_site_description', 'Shared copy', self::PAGE );
		update_field( 'field_gallery', [ 19 ], self::PAGE );
		update_field( 'field_site_title', 'Other page', 'options' );
		$this->language( 'en' );
		update_field( 'field_gallery', [ 22 ], self::PAGE );
		$this->form(
			[
				'field_site_title' => 'custom',
				'field_gallery' => 'custom',
			],
			[
				'field_site_title' => '',
				'field_gallery' => '',
			]
		);
		$this->save();
		$this->language( false );
		update_field( 'field_site_title', 'Home', self::PAGE );
		update_field( 'field_gallery', [ 12, 15 ], self::PAGE );
		$this->language( 'en' );
		$this->assertSame( '', get_field( 'site_title', self::PAGE ) );
		$this->assertEmpty( get_field( 'gallery', self::PAGE, false ) );
		$this->assertSame( 'Shared copy', get_field( 'site_description', self::PAGE ) );
		$this->assertSame( 'Other page', get_field( 'site_title', 'options' ) );
		$this->language( 'fr' );
		update_field( 'field_site_title', '', self::PAGE );
		$this->assertSame( 'Home', get_field( 'site_title', self::PAGE ) );
		$this->assertSame( [ 12, 15 ], array_map( 'intval', get_field( 'gallery', self::PAGE, false ) ) );
		$this->language( 'en' );
		$this->form( [ 'field_site_title' => 'shared' ], [ 'field_site_title' => 'ignored' ] );
		$this->save();
		$this->assertFalse( get_option( self::PAGE . '_en_US_site_title' ) );
		$this->assertFalse( get_option( '_' . self::PAGE . '_en_US_site_title' ) );
		$this->assertSame( 'Home', get_field( 'site_title', self::PAGE ) );
		$this->assertEmpty( get_field( 'gallery', self::PAGE, false ) );
		delete_field( 'field_gallery', self::PAGE );
		$this->assertSame( [ 12, 15 ], array_map( 'intval', get_field( 'gallery', self::PAGE, false ) ) );
	}

	public function test_untouched_inputs_do_not_store_defaults() {
		acf_add_local_field(
			[
				'key' => 'field_f5_phone',
				'name' => 'phone',
				'type' => 'text',
				'parent' => 'group_theme_settings',
			]
		);
		$this->language( false );
		update_field( 'field_site_title', 'Welcome', self::PAGE );
		update_field( 'field_enable_feature', 1, self::PAGE );
		$this->language( 'en' );
		$values = [
			'field_site_title' => '',
			'field_enable_feature' => '0',
			'field_f5_phone' => '555',
		];
		$this->form( array_fill_keys( array_keys( $values ), 'auto' ), $values );
		$this->save();
		$this->assertSame( '555', get_field( 'phone', self::PAGE ) );
		$this->assertFalse( get_option( self::PAGE . '_en_US_site_title' ) );
		$this->assertFalse( get_option( self::PAGE . '_en_US_enable_feature' ) );
		$this->assertTrue( get_field( 'enable_feature', self::PAGE ) );
		$this->assertSame( 'Welcome', get_field( 'site_title', self::PAGE ) );
	}

	public function test_preview_skips_shared_rows_and_reports_absence_for_text() {
		$this->language( false );
		update_field(
			'field_links_repeater',
			[
				[
					'field_link_label' => '<b>First</b>',
					'field_link_url' => 'https://example.org/a',
				],
				[
					'field_link_label' => 'Second',
					'field_link_url' => 'https://example.org/b',
				],
			],
			self::PAGE
		);
		update_field( 'field_enable_feature', 1, self::PAGE );
		update_field( 'field_gallery', [ 12, 15 ], self::PAGE );
		$this->language( 'en' );
		$this->admin->enqueue();
		$this->assertTrue( wp_script_is( 'bea-aofp-choices' ) );
		$html = $this->control( 'field_links_repeater' );
		$this->assertStringNotContainsString( 'First', $html );
		$this->assertStringNotContainsString( 'https://example.org/b', $html );
		$this->assertStringNotContainsString( '12, 15', $this->control( 'field_gallery' ) );
		$this->assertStringContainsString( 'Yes', $this->control( 'field_enable_feature' ) );
		$missing = $this->control( 'field_site_title' );
		$this->assertStringContainsString( 'No value in All languages', $missing );
		$this->assertStringContainsString( 'Keep this language’s value, even if empty', $missing );
	}

	public function test_choices_require_a_localized_page_with_enabled_fallback_and_permission() {
		$this->language( false );
		$this->assertSame( '', $this->control( 'field_site_title' ) );
		$this->language( 'en' );
		add_filter( 'bea.aofp.get_default', '__return_false' );
		$this->assertSame( '', $this->control( 'field_site_title' ) );
		remove_filter( 'bea.aofp.get_default', '__return_false' );
		add_filter( 'bea.aofp.get_default_enable', '__return_false' );
		$this->assertSame( '', $this->control( 'field_site_title' ) );
		remove_filter( 'bea.aofp.get_default_enable', '__return_false' );
		wp_set_current_user( 0 );
		$this->assertSame( '', $this->control( 'field_site_title' ) );
	}

	public function test_choice_cannot_be_replayed_for_another_language() {
		$this->form( [ 'field_site_title' => 'shared' ], [ 'field_site_title' => 'Hello' ] );
		$this->language( 'fr' );
		update_field( 'field_site_title', 'Bonjour', self::PAGE );
		$this->admin->save_choices( self::PAGE . '_fr_FR' );
		$this->assertSame( 'Bonjour', get_option( self::PAGE . '_fr_FR_site_title' ) );
		$this->assertSame( 'Hello', $_POST['acf']['field_site_title'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Inspect simulated input.
	}

	public function test_slug_storage_and_automatic_mode_after_customization() {
		add_filter( 'bea.aofp.lang_attribute', static fn() => 'slug' );
		$this->language( false );
		update_field( 'field_site_title', 'Shared', self::PAGE );
		$this->language( 'en' );
		$this->form( [ 'field_site_title' => 'custom' ], [ 'field_site_title' => '' ] );
		$this->save();
		$this->assertSame( '', get_option( self::PAGE . '_en_site_title' ) );
		$this->assertSame( '', get_field( 'site_title', self::PAGE ) );
		$this->form( [ 'field_site_title' => 'auto' ], [ 'field_site_title' => '' ] );
		$this->save();
		$this->assertSame( 'Shared', get_field( 'site_title', self::PAGE ) );
	}

	public function test_password_is_never_previewed() {
		acf_add_local_field(
			[
				'key' => 'field_f5_password',
				'name' => 'f5_password',
				'type' => 'password',
				'parent' => 'group_theme_settings',
			]
		);
		$this->language( false );
		update_field( 'field_f5_password', 'sensitive', self::PAGE );
		$this->language( 'en' );
		$html = $this->control( 'field_f5_password' );
		$this->assertStringNotContainsString( 'Protected value', $html );
		$this->assertStringNotContainsString( 'sensitive', $html );
	}

	public function test_disabled_page_renders_local_input_without_choice() {
		set_current_screen( 'toplevel_page_' . self::PAGE );
		update_field( 'field_site_title', 'Local', self::PAGE );
		add_filter( 'bea.aofp.get_default', static fn( $enabled, $page ) => self::PAGE !== $page, 10, 2 );
		ob_start();
		acf_render_fields( [ acf_get_field( 'field_site_title' ) ], acf_get_valid_post_id( self::PAGE ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'value="Local"', $html );
		$this->assertStringNotContainsString( 'aofp-choice', $html );
		$this->assertStringNotContainsString( 'readonly', $html );
	}

	public function test_group_inside_repeater_never_inherits_by_row_position() {
		acf_add_local_field_group(
			[
				'key' => 'group_nested_links',
				'title' => 'Nested links',
				'fields' => [
					[
						'key' => 'field_nested_links',
						'name' => 'nested_links',
						'type' => 'repeater',
						'sub_fields' => [
							[
								'key' => 'field_link_details',
								'name' => 'details',
								'type' => 'group',
								'sub_fields' => [
									[
										'key' => 'field_details_label',
										'name' => 'label',
										'type' => 'text',
									],
									[
										'key' => 'field_details_note',
										'name' => 'note',
										'type' => 'text',
									],
								],
							],
						],
					],
				],
			]
		);
		$this->language( false );
		$details = [
			'field_details_label' => 'A',
			'field_details_note' => 'Global',
		];
		update_field( 'field_nested_links', [ [ 'field_link_details' => $details ] ], self::PAGE );
		$this->language( 'en' );
		$this->assertSame( 'Global', get_field( 'nested_links', self::PAGE )[0]['details']['note'] );

		$details = [
			'field_details_label' => 'C',
			'field_details_note' => '',
		];
		$rows = [ [ 'field_link_details' => $details ] ];
		foreach ( [ 'auto', 'custom' ] as $mode ) {
			$this->form( [ 'field_nested_links' => $mode ], [ 'field_nested_links' => $rows ] );
			$this->save();
			$this->assertSame( '', get_option( self::PAGE . '_en_US_nested_links_0_details_note' ) );
			$row = get_field( 'nested_links', self::PAGE )[0];
			$this->assertSame( 'C', $row['details']['label'] );
			$this->assertSame( '', $row['details']['note'], $mode );
		}
	}

	public function test_boolean_false_default_does_not_create_an_automatic_translation() {
		$key = 'field_default_off';
		acf_add_local_field(
			[
				'key' => $key,
				'name' => 'default_off',
				'type' => 'true_false',
				'default_value' => false,
				'parent' => 'group_theme_settings',
			]
		);
		$this->assertFalse( acf_get_field( $key )['default_value'] );
		$this->language( false );
		update_field( $key, 1, self::PAGE );
		$this->language( 'en' );
		$values = [
			$key => '0',
			'field_site_title' => 'Changed',
		];
		$this->form(
			[
				$key => 'auto',
				'field_site_title' => 'auto',
			],
			$values
		);
		$this->save();
		$this->assertSame( 'Changed', get_field( 'site_title', self::PAGE ) );
		$this->assertFalse( get_option( self::PAGE . '_en_US_default_off' ) );
		$this->assertFalse( get_option( '_' . self::PAGE . '_en_US_default_off' ) );
		$this->assertTrue( get_field( $key, self::PAGE ) );

		$this->form( [ $key => 'custom' ], [ $key => '0' ] );
		$this->save();
		$this->assertFalse( get_field( $key, self::PAGE ) );
		$this->form( [ $key => 'auto' ], [ $key => '0' ] );
		$this->save();
		$this->assertSame( '0', get_option( self::PAGE . '_en_US_default_off' ) );
		$this->assertFalse( get_field( $key, self::PAGE ) );
	}

	public function test_warning_is_hidden_in_the_initial_html() {
		foreach ( [ 'auto', 'custom' ] as $mode ) {
			$this->form( [ 'field_site_title' => $mode ], [ 'field_site_title' => 'Local' ] );
			$this->save();
			$html = $this->control( 'field_site_title' );
			$this->assertMatchesRegularExpression( '/<p\b[^>]*class="aofp-warning"[^>]*\bhidden\b[^>]*>/', $html );
			$this->assertStringContainsString( 'Saving deletes this translation.', $html );
		}
	}

	public function container_types() {
		return [
			'group' => [ 'group' ],
			'nested group' => [ 'group', true ],
			'clone' => [ 'clone' ],
			'flexible content' => [ 'flexible_content' ],
		];
	}

	/** @dataProvider container_types */
	public function test_container_choice_applies_to_its_children_only( $type, $nested = false ) {
		$key = 'field_card_' . $type . ( $nested ? '_nested' : '' );
		$note = 'field_note_' . $type . ( $nested ? '_nested' : '' );
		$child = [
			'key' => $note,
			'name' => 'note',
			'type' => 'text',
		];
		$container = [
			'key' => $key,
			'name' => 'card_' . $type . ( $nested ? '_nested' : '' ),
			'type' => $type,
		];
		$fields = [];
		$shared = [ $note => 'Shared note' ];
		$local = [ $note => '' ];
		if ( 'clone' === $type ) {
			$fields[] = $child;
			$container['display'] = 'group';
			$container['prefix_name'] = 1;
			$container['clone'] = [ $note ];
		} elseif ( 'flexible_content' === $type ) {
			$container['layouts'] = [
				[
					'key' => 'layout_card',
					'name' => 'card',
					'label' => 'Card',
					'display' => 'block',
					'sub_fields' => [ $child ],
				],
			];
			$shared = [ [ 'acf_fc_layout' => 'card' ] + $shared ];
			$local = [ [ 'acf_fc_layout' => 'card' ] + $local ];
		} else {
			$container['sub_fields'] = [ $child ];
		}
		if ( $nested ) {
			$container['sub_fields'] = [
				[
					'key' => 'field_inner_card',
					'name' => 'inner_card',
					'type' => 'group',
					'sub_fields' => [ $child ],
				],
			];
			$shared = [ 'field_inner_card' => $shared ];
			$local = [ 'field_inner_card' => $local ];
		}
		$fields[] = $container;
		acf_add_local_field_group(
			[
				'key' => 'group_card_' . $type . ( $nested ? '_nested' : '' ),
				'title' => 'Card',
				'fields' => $fields,
			]
		);
		$this->language( false );
		update_field( $key, $shared, self::PAGE );
		if ( 'clone' === $type ) {
			update_field( $note, 'Original', self::PAGE );
		}
		$this->language( 'en' );
		foreach ( [
			'auto' => 'Shared note',
			'custom' => '',
			'shared' => 'Shared note',
		] as $mode => $expected ) {
			$this->form( [ $key => $mode ], [ $key => $local ] );
			$this->save();
			$value = get_field( $key, self::PAGE, false );
			if ( 'flexible_content' === $type ) {
				$value = $value[0];
			}
			if ( $nested ) {
				$value = $value['field_inner_card'];
			}
			$this->assertSame( $expected, $value[ $note ], $mode );
			if ( 'clone' === $type ) {
				$this->assertSame( 'Original', get_field( $note, self::PAGE ) );
			}
		}
	}

	public function test_simple_previews_escape_text_and_keep_zero_and_false() {
		$this->language( false );
		update_field( 'field_site_title', '<em>Welcome</em>', self::PAGE );
		update_field( 'field_site_description', "Line one\nLine two", self::PAGE );
		update_field( 'field_contact_email', 'demo@example.org', self::PAGE );
		update_field( 'field_enable_feature', 0, self::PAGE );
		$this->language( 'en' );
		$this->assertStringContainsString( '&lt;em&gt;Welcome&lt;/em&gt;', $this->control( 'field_site_title' ) );
		$this->assertStringContainsString( "Line one\nLine two", $this->control( 'field_site_description' ) );
		$this->assertStringContainsString( 'demo@example.org', $this->control( 'field_contact_email' ) );
		$this->assertStringContainsString( '<div>No</div>', $this->control( 'field_enable_feature' ) );
	}

	public function preview_fields() {
		return [
			'zero' => [ 'number', 0, '0' ],
			'url' => [ 'url', 'https://example.org/', 'https://example.org/' ],
			'radio' => [ 'radio', 'internal_1', 'A &amp; B' ],
			'select' => [ 'select', '0', 'Zero' ],
			'multiple' => [ 'select', [ 'internal_2', 'internal_1' ], 'Second, A &amp; B' ],
			'removed choice' => [ 'select', 'internal_deleted', null ],
		];
	}

	/** @dataProvider preview_fields */
	public function test_preview_uses_display_labels( $type, $value, $expected ) {
		$key = 'field_preview_' . $type . ( is_array( $value ) ? '_multiple' : '' );
		acf_add_local_field(
			[
				'key' => $key,
				'name' => substr( $key, 6 ),
				'type' => $type,
				'parent' => 'group_theme_settings',
				'multiple' => is_array( $value ),
				'choices' => [
					0 => 'Zero',
					'internal_1' => 'A & B',
					'More' => [ 'internal_2' => 'Second' ],
				],
			]
		);
		$this->language( false );
		update_field( $key, $value, self::PAGE );
		$this->language( 'en' );
		$html = $this->control( $key );
		$this->assertStringNotContainsString( 'internal_', $html );
		if ( null === $expected ) {
			$this->assertStringContainsString( 'Preview unavailable for this field type.', $html );
		} else {
			$this->assertStringContainsString( '<div>' . $expected . '</div>', $html );
		}
	}

	public function test_unsupported_previews_skip_shared_reads_and_preserve_controls() {
		$reads = [];
		add_filter(
			'acf/pre_load_value',
			static function ( $value, $post_id, $field ) use ( &$reads ) {
				if ( self::PAGE === $post_id ) {
					$reads[] = $field['key'];
					return 'private-content';
				}
				return $value;
			},
			1,
			3
		);
		foreach ( [ 'image', 'gallery', 'file', 'relationship', 'post_object', 'taxonomy', 'user', 'repeater', 'group', 'clone', 'flexible_content', 'password', 'custom_type' ] as $type ) {
			$key = 'field_unavailable_' . $type;
			acf_add_local_field(
				[
					'key' => $key,
					'name' => 'unavailable_' . $type,
					'type' => $type,
					'parent' => 'group_theme_settings',
					'display' => 'group',
				]
			);
			$html = $this->control( $key );
			$this->assertStringContainsString( 'Preview unavailable for this field type.', $html, $type );
			$this->assertStringContainsString( 'target="_blank" rel="noopener noreferrer"', $html );
			$this->assertStringNotContainsString( '<details', $html );
			$this->assertStringNotContainsString( 'private-content', $html );
			$this->assertStringContainsString( 'value="custom"', $html );
			$this->assertStringContainsString( 'value="shared"', $html );
		}
		$this->assertSame( [], $reads );
	}

	public function test_admin_submenu_link_keeps_parent_query_and_uses_all_languages() {
		global $_parent_pages;
		$before = $_parent_pages;
		try {
			$_parent_pages[ self::PAGE ] = 'edit.php?post_type=book';
			$html = $this->control( 'field_gallery' );
			$this->assertStringContainsString( 'edit.php?post_type=book&page=theme-general-settings&lang=all', html_entity_decode( $html ) );
		} finally {
			$_parent_pages = $before;
		}
	}

	public function test_only_implicit_localized_editor_gets_redirect_to_the_resolved_slug() {
		$before = [ $_GET, $_SERVER ];
		$locations = [];
		$capture = static function ( $url ) use ( &$locations ) {
			$locations[] = $url;
			return false;
		};
		add_filter( 'wp_redirect', $capture );
		try {
			$_SERVER['REQUEST_METHOD'] = 'GET';
			$_SERVER['REQUEST_URI'] = '/wp-admin/edit.php?post_type=book&page=' . self::PAGE;
			$_GET = [ 'page' => self::PAGE ];
			$this->admin->pin_editor_language();
			$this->assertSame( [ $_SERVER['REQUEST_URI'] . '&lang=en' ], $locations );

			$_GET['lang'] = 'en';
			$this->admin->pin_editor_language();
			unset( $_GET['lang'] );
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$this->admin->pin_editor_language();
			$_SERVER['REQUEST_METHOD'] = 'GET';
			PLL()->curlang = false;
			$this->admin->pin_editor_language();
			$this->assertCount( 1, $locations );
		} finally {
			remove_filter( 'wp_redirect', $capture );
			list( $_GET, $_SERVER ) = $before;
		}
	}
}
