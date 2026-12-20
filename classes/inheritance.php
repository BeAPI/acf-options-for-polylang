<?php

namespace BEA\ACF_Options_For_Polylang;

/**
 * Only explicit customizations need extra state. Native ACF values and
 * references stay where older versions of the plugin expect them.
 */
class Inheritance {
	/** Follow the clone instance rather than the original field's parent. */
	private static function parents( $field ) {
		if ( empty( $field['_clone'] ) && ( empty( $field['_name'] ) || $field['_name'] === $field['name'] ) ) {
			return;
		}

		$seen = [];
		$parent = $field['_clone'] ?? ( $field['parent'] ?? false );
		while ( $parent && ! isset( $seen[ $parent ] ) ) {
			$seen[ $parent ] = true;
			$field = acf_get_field( $parent );
			if ( ! $field ) {
				break;
			}
			yield $field;
			$parent = $field['_clone'] ?? ( $field['parent'] ?? false );
		}
	}

	/** ACF only marks direct children. A group can sit between a row and its inputs. */
	public static function in_repeater( $field ) {
		if ( ! empty( $field['parent_repeater'] ) ) {
			return true;
		}
		foreach ( self::parents( $field ) as $parent ) {
			if ( ! empty( $parent['parent_repeater'] ) || 'repeater' === $parent['type'] ) {
				return true;
			}
		}
		return false;
	}

	/** Legacy fallback treats false and zero as real values, except for an empty repeater. */
	public static function has_value( $value, $field ) {
		if ( is_array( $value ) ) {
			return (bool) array_filter( $value, static fn( $item ) => '' !== $item );
		}
		return null !== $value && '' !== $value && 'repeater' !== $field['type'];
	}

	/**
	 * Whether a value is stored in database for the given post id and field.
	 *
	 * Reads the raw metadata, before ACF applies the field `default_value`.
	 *
	 * @param string|int $post_id ACF post id, e.g. `options_fr_FR`.
	 * @param array      $field   ACF field array.
	 *
	 * @return bool
	 * @since 2.0.0
	 */
	public static function stored( $post_id, $field ): bool {
		if ( empty( $field['name'] ) ) {
			return true;
		}

		// ACF 6.4+.
		if ( function_exists( 'acf_get_metadata_by_field' ) ) {
			return null !== acf_get_metadata_by_field( $post_id, $field );
		}

		if ( function_exists( 'acf_get_metadata' ) ) {
			return null !== acf_get_metadata( $post_id, $field['name'] );
		}

		// Unknown ACF API: keep the historical behaviour.
		return true;
	}

	private static function option( $post_id ) {
		return 'bea_aofp_custom_' . md5( $post_id );
	}

	public static function customized( $post_id, $field ) {
		$keys = get_option( self::option( $post_id ), [] );
		if ( ! $keys ) {
			return false;
		}

		// ACF loads children before their container. Apply the saved choice to both.
		if ( isset( $keys[ $field['_clone'] ?? $field['key'] ] ) ) {
			return true;
		}
		foreach ( self::parents( $field ) as $parent ) {
			if ( isset( $keys[ $parent['key'] ] ) ) {
				return true;
			}
		}
		return false;
	}

	public static function set_customized( $post_id, $field, $custom ) {
		$option = self::option( $post_id );
		$keys = get_option( $option, [] );
		if ( $custom ) {
			$keys[ $field['key'] ] = true;
		} elseif ( isset( $keys[ $field['key'] ] ) ) {
			unset( $keys[ $field['key'] ] );
		} else {
			return;
		}

		if ( $keys ) {
			update_option( $option, $keys, false );
		} else {
			delete_option( $option );
		}
		acf_flush_value_cache( $post_id, $field['name'] );
	}

	/** Also honor integrations that call delete_field() directly. */
	public static function deleted( $post_id, $name, $field ) {
		if ( is_string( $post_id ) && ! empty( $field['key'] ) && empty( $field['parent_repeater'] ) && Helpers::is_option_page( $post_id ) ) {
			self::set_customized( $post_id, $field, false );
		}
	}
}
