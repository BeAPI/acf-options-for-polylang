<?php
namespace BEA\ACF_Options_For_Polylang\Tests;

/** Count only the queries that touch the fixture's option keys, including misses. */
class OptionCacheTest extends \WP_UnitTestCase {
	private $language;
	private $queries = [];

	public function set_up() {
		parent::set_up();
		$this->language = PLL()->curlang;
		PLL()->curlang  = PLL()->model->get_language( 'en' );
		set_current_screen( 'front' );
		acf_get_store( 'values' )->reset();
	}

	public function tear_down() {
		PLL()->curlang = $this->language;
		acf_get_store( 'values' )->reset();
		set_current_screen( 'front' );
		parent::tear_down();
	}

	private function register_page( $page ) {
		acf_add_options_page(
			[
				'page_title' => $page,
				'menu_slug'  => $page,
				'post_id'    => $page,
			]
		);
	}

	private function seed( $id ) {
		foreach ( [ 'site_title', 'site_description', 'contact_email' ] as $name ) {
			update_option( "{$id}_{$name}", "$name-$id", false );
			update_option( "_{$id}_{$name}", "field_$name", false );
		}
	}

	private function start_recording( $page ) {
		wp_cache_flush_runtime();
		acf_get_store( 'values' )->reset();
		add_filter(
			'query',
			function ( $sql ) use ( $page ) {
				if ( 0 === strpos( $sql, 'SELECT' ) && false !== strpos( $sql, $page . '_' ) ) {
					$this->queries[] = $sql;
				}
				return $sql;
			}
		);
	}

	public function test_group_is_lazy_and_does_not_read_the_shared_values_for_translations() {
		$page = 'batch-local';
		$this->register_page( $page );
		$this->seed( $page . '_en_US' );
		$this->seed( $page );
		$this->start_recording( $page );

		$this->assertSame( 'site_title-batch-local_en_US', get_field( 'site_title', $page ) );
		$this->assertSame( 'site_title-batch-local_en_US', get_field( 'site_title', $page ) );
		$this->assertCount( 2, $this->queries );
		$this->assertFalse( wp_cache_get( $page . '_en_US_contact_email', 'options' ) );

		$this->assertSame( 'site_description-batch-local_en_US', get_field( 'site_description', $page ) );
		$this->assertSame( 'field_contact_email', wp_cache_get( '_' . $page . '_en_US_contact_email', 'options' ) );
		$this->assertFalse( wp_cache_get( $page . '_contact_email', 'options' ) );
		$this->assertSame( 'contact_email-batch-local_en_US', get_field( 'contact_email', $page ) );
		$this->assertCount( 4, $this->queries );
	}

	public function test_fallback_batches_misses_and_observes_writes_and_deletes() {
		$page = 'batch-shared';
		$this->register_page( $page );
		$this->seed( $page );
		$this->start_recording( $page );

		foreach ( [ 'site_title', 'site_description', 'contact_email' ] as $name ) {
			$this->assertSame( "$name-$page", get_field( $name, $page ) );
		}
		$this->assertLessThanOrEqual( 8, count( $this->queries ) );
		$this->assertSame( 'field_contact_email', wp_cache_get( '_' . $page . '_contact_email', 'options' ) );

		update_field( 'field_contact_email', 'new@example.org', $page );
		$this->assertSame( 'new@example.org', get_field( 'contact_email', $page ) );
		delete_field( 'contact_email', $page );
		$this->assertSame( 'contact_email-batch-shared', get_field( 'contact_email', $page ) );

		add_filter( 'bea.aofp.get_default', '__return_false' );
		acf_get_store( 'values' )->reset();
		$this->assertEmpty( get_field( 'contact_email', $page ) );
	}

	public function test_shared_repeater_batches_row_values_and_references() {
		$page = 'batch-links';
		$this->register_page( $page );
		PLL()->curlang = false;
		$rows          = [];
		for ( $i = 0; $i < 5; ++$i ) {
			$rows[] = [
				'field_link_label' => "Link $i",
				'field_link_url'   => "https://example.org/$i",
			];
		}
		update_field( 'field_links_repeater', $rows, $page );
		PLL()->curlang = PLL()->model->get_language( 'en' );
		$this->start_recording( $page );
		$links = get_field( 'links', $page );
		$this->assertCount( 5, $links );
		$this->assertSame( 'Link 4', $links[4]['label'] );
		$this->assertSame( 'https://example.org/2', $links[2]['url'] );
		$this->assertLessThanOrEqual( 5, count( $this->queries ) );
	}

	public function test_excluded_page_does_not_prime_siblings() {
		$page = 'batch-excluded';
		$this->register_page( $page );
		add_filter( 'bea.aofp.excluded_post_ids', static fn() => [ $page ] );
		$this->seed( $page );
		$this->start_recording( $page );
		get_field( 'site_title', $page );
		get_field( 'site_description', $page );
		$this->assertFalse( wp_cache_get( $page . '_contact_email', 'options' ) );
		$this->assertSame( 'contact_email-batch-excluded', get_field( 'contact_email', $page ) );
	}

	public function test_database_field_group_uses_sibling_names() {
		$page = 'batch-db';
		$this->register_page( $page );
		$group = acf_update_field_group(
			[
				'key'   => 'group_batch_db',
				'title' => 'Database fields',
			]
		);
		foreach ( [ 'alpha', 'beta', 'gamma' ] as $name ) {
			acf_update_field(
				[
					'parent' => $group['ID'],
					'key'    => "field_db_$name",
					'name'   => "db_$name",
					'label'  => $name,
					'type'   => 'text',
				]
			);
			update_field( "field_db_$name", $name, $page );
		}

		$this->start_recording( $page );
		$this->assertSame( 'alpha', get_field( 'db_alpha', $page ) );
		$this->assertSame( 'beta', get_field( 'db_beta', $page ) );
		$this->assertSame( 'gamma', wp_cache_get( $page . '_en_US_db_gamma', 'options' ) );
		$this->assertSame( 'gamma', get_field( 'db_gamma', $page ) );
	}

	public function test_slug_switches_use_separate_batches() {
		$page = 'batch-slug';
		$this->register_page( $page );
		add_filter( 'bea.aofp.lang_attribute', static fn() => 'slug' );
		$this->seed( $page . '_en' );
		$this->seed( $page . '_fr' );
		$this->start_recording( $page );

		foreach ( [ 'en', 'fr' ] as $lang ) {
			PLL()->curlang = PLL()->model->get_language( $lang );
			get_field( 'site_title', $page );
			get_field( 'site_description', $page );
			$this->assertSame( "contact_email-{$page}_{$lang}", wp_cache_get( "{$page}_{$lang}_contact_email", 'options' ) );
			$this->assertSame( "contact_email-{$page}_{$lang}", get_field( 'contact_email', $page ) );
		}
	}

	public function test_large_group_defers_untouched_batches() {
		$page = 'batch-large';
		$this->register_page( $page );
		$fields = [];
		for ( $i = 0; $i < 68; ++$i ) {
			$fields[] = [
				'key'   => "field_large_$i",
				'name'  => "large_$i",
				'label' => "Large $i",
				'type'  => 'text',
			];
		}
		acf_add_local_field_group(
			[
				'key'    => 'group_batch_large',
				'title'  => 'Large group',
				'fields' => $fields,
			]
		);
		foreach ( [ 0, 1, 2, 64, 67 ] as $i ) {
			update_field( "field_large_$i", "Item $i", $page );
		}
		$this->start_recording( $page );
		get_field( 'large_0', $page );
		get_field( 'large_1', $page );
		$this->assertSame( 'Item 2', wp_cache_get( $page . '_en_US_large_2', 'options' ) );
		$this->assertFalse( wp_cache_get( $page . '_en_US_large_67', 'options' ) );
		$this->assertSame( 'Item 64', get_field( 'large_64', $page ) );
		$this->assertSame( 'Item 67', wp_cache_get( $page . '_en_US_large_67', 'options' ) );
		$this->assertCount( 6, $this->queries );
	}
}
