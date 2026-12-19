<?php
namespace BEA\ACF_Options_For_Polylang;

/**
 * Batch reads of ACF values and hidden field references on WordPress 6.4+.
 * Only access patterns are tracked here. WordPress owns all values and misses,
 * including invalidation when options are added, updated or deleted.
 */
class Option_Cache {
	// Each field contributes two option names to the SQL IN clause.
	private const BATCH_SIZE = 64;

	/** @var array First field name, then pending batches per site, storage ID and group. */
	private $groups = [];

	/**
	 * Wait for a second distinct field before loading siblings. ACF calls this
	 * hook again with the unsuffixed ID when the fallback actually runs.
	 */
	public function prime_group( $value, $post_id, $field ) {
		if ( null !== $value || ! is_string( $post_id ) || empty( $field['parent'] ) || empty( $field['name'] ) || is_admin() ) {
			return $value;
		}

		// Nested names such as links_0_label do not match the group's raw field names.
		$name = $field['name'];
		if ( isset( $field['_name'] ) && $field['_name'] !== $name ) {
			return $value;
		}

		$parent = $field['parent'];
		$group  = &$this->groups[ get_current_blog_id() ][ $post_id ][ $parent ];
		if ( null === $group ) {
			$group = $name;
			return $value;
		}
		if ( $group === $name ) {
			return $value;
		}

		if ( ! is_array( $group ) ) {
			// Mark before consulting field definitions to avoid re-entrant loads.
			$group = [];
			if ( ! Helpers::is_option_page( $post_id ) ) {
				return $value;
			}

			// Large groups only fetch the batches actually touched by the template.
			foreach ( array_chunk( $this->sibling_names( $parent ), self::BATCH_SIZE ) as $batch ) {
				foreach ( $batch as $key ) {
					$group[ $key ] = $batch;
				}
			}
		}

		if ( isset( $group[ $name ] ) ) {
			$batch = $group[ $name ];
			foreach ( $batch as $key ) {
				unset( $group[ $key ] );
			}
			$this->prime( $post_id, $batch );
		}
		return $value;
	}

	/** Read raw definitions without firing acf/load_field on unrelated fields. */
	private function sibling_names( $parent ): array {
		if ( is_numeric( $parent ) && function_exists( 'acf_get_raw_fields' ) ) {
			$fields = acf_get_raw_fields( (int) $parent );
		} elseif ( function_exists( 'acf_get_local_fields' ) ) {
			$fields = acf_get_local_fields( $parent );
		} else {
			return [];
		}

		return array_unique( array_filter( array_column( $fields, 'name' ) ) );
	}

	/** Prime direct subfields before ACF expands a stored row count into rows. */
	public function prime_rows( $value, $post_id, $field ) {
		if ( ! is_string( $post_id ) || ! is_numeric( $value ) || $value < 1 || empty( $field['sub_fields'] )
			|| is_admin() || ! Helpers::is_option_page( $post_id ) ) {
			return $value;
		}

		$batch = [];
		$rows  = (int) $value;
		$keys  = array_unique( array_filter( array_column( $field['sub_fields'], 'name' ) ) );
		for ( $i = 0; $i < $rows; ++$i ) {
			foreach ( $keys as $key ) {
				$batch[] = "{$field['name']}_{$i}_{$key}";
				if ( self::BATCH_SIZE === count( $batch ) ) {
					$this->prime( $post_id, $batch );
					$batch = [];
				}
			}
		}
		if ( $batch ) {
			$this->prime( $post_id, $batch );
		}
		return $value;
	}

	private function prime( $post_id, array $names ): void {
		$options = [];
		foreach ( $names as $name ) {
			$options[] = $post_id . '_' . $name;
			$options[] = '_' . $post_id . '_' . $name;
		}
		wp_prime_option_caches( $options );
	}
}
