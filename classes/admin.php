<?php

namespace BEA\ACF_Options_For_Polylang;

class Admin {
	/**
	 * Use the trait
	 */
	use Singleton;

	/**
	 * Register hooks
	 */
	protected function init() {
		add_action( 'admin_init', [ $this, 'pin_editor_language' ], 20 );
		add_action( 'acf/render_field', [ $this, 'render_choice' ], 20 );
		add_action( 'acf/save_post', [ $this, 'save_choices' ], 5 );
		add_action( 'acf/input/admin_enqueue_scripts', [ $this, 'enqueue' ] );
		add_action(
			'acf/options_page/submitbox_before_major_actions',
			[
				$this,
				'submitbox_before_major_actions',
			],
			10
		);
	}

	/**
	 * Displays context-sensitive help to the user
	 *
	 * @param array $page ACF options page data (e.g. post_id, menu_slug).
	 */
	public function submitbox_before_major_actions( $page ) {
		// If Polylang isn't active for this page, don't display the message
		if ( ! is_array( $page ) || ! isset( $page['post_id'] ) || ! Helpers::is_option_page( $page['post_id'] ) ) {
			return;
		}

		$current_lang = function_exists( 'pll_current_language' ) ? \pll_current_language( 'name' ) : false;
		if ( false !== $current_lang ) {
			/* translators: %s: current language name */
			$output = sprintf( __( 'You are changing the options for language %s', 'bea-acf-options-for-polylang' ), $current_lang );
		} else {
			$output = __( '<strong>Be careful</strong>, you are going to modify the untranslated options, they will probably be used as defaults if the translation is not completed.', 'bea-acf-options-for-polylang' );
		}

		$switcher_hint = __( 'Use the language switcher in the admin bar to change the language.', 'bea-acf-options-for-polylang' );
		$output       = $output . ' <br /><br />' . $switcher_hint;

		echo '<p class="misc-pub-section">' . $output . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/** ACF posts to the current URL. Another tab can change Polylang's user preference. */
	public function pin_editor_language() {
		if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || wp_doing_ajax() || ! empty( $_GET['lang'] ) ) {
			return;
		}
		if ( ! function_exists( 'pll_current_language' ) || ! $this->localized_page() ) {
			return;
		}

		$slug = pll_current_language( 'slug' );
		if ( $slug && wp_safe_redirect( add_query_arg( 'lang', $slug ) ) ) {
			exit;
		}
	}

	public function enqueue() {
		if ( $this->localized_page() ) {
			// ACF sends this slug with prepareForAjax() even when storage uses locales.
			if ( function_exists( 'acf_localize_data' ) && function_exists( 'pll_current_language' ) ) {
				acf_localize_data( [ 'language' => pll_current_language( 'slug' ) ] );
			}
			wp_enqueue_style( 'bea-aofp-choices', BEA_ACF_OPTIONS_FOR_POLYLANG_URL . 'assets/choices.css', [], BEA_ACF_OPTIONS_FOR_POLYLANG_VERSION );
			wp_enqueue_script( 'bea-aofp-choices', BEA_ACF_OPTIONS_FOR_POLYLANG_URL . 'assets/choices.js', [], BEA_ACF_OPTIONS_FOR_POLYLANG_VERSION, true );
		}
	}

	/** Resolve the page from ACF's admin route, never from a submitted option ID. */
	private function localized_page() {
		global $plugin_page;
		if ( ! $plugin_page || ! function_exists( 'acf_get_options_page' ) ) {
			return false;
		}
		$page = acf_get_options_page( $plugin_page );
		if ( ! $page || ! current_user_can( $page['capability'] ) || ! Helpers::is_option_page( $page['post_id'] ) ) {
			return false;
		}
		$post_id = acf_get_valid_post_id( $page['post_id'] );
		$base = Helpers::original_option_id( $post_id );
		return $base !== $post_id && apply_filters( 'bea.aofp.get_default', true, $base ) ? $post_id : false;
	}

	private function action( $post_id, $key ) {
		global $plugin_page;
		return "bea_aofp/$plugin_page/$post_id/$key";
	}

	/** A missing label must never expose an internal choice key. */
	private function choice_label( $choices, $value ) {
		foreach ( $choices as $key => $label ) {
			if ( is_array( $label ) ) {
				$nested = $this->choice_label( $label, $value );
				if ( null !== $nested ) {
					return $nested;
				}
			} elseif ( (string) $key === (string) $value && is_scalar( $label ) ) {
				return (string) $label;
			}
		}
		return null;
	}

	/** Null means no inline preview. An empty string means there is no shared content. */
	private function preview( $post_id, $field ) {
		$type = $field['type'];
		if ( ! in_array( $type, [ 'text', 'textarea', 'number', 'email', 'url', 'true_false', 'select', 'radio' ], true ) ) {
			return null;
		}

		$value = acf_get_value( Helpers::original_option_id( $post_id ), $field );
		if ( null === $value || '' === $value || [] === $value ) {
			return '';
		}
		if ( 'true_false' === $type ) {
			return $value ? __( 'Yes', 'bea-acf-options-for-polylang' ) : __( 'No', 'bea-acf-options-for-polylang' );
		}
		if ( 'select' === $type || 'radio' === $type ) {
			$labels = [];
			foreach ( (array) $value as $item ) {
				$label = is_scalar( $item ) ? $this->choice_label( $field['choices'] ?? [], $item ) : null;
				if ( null === $label ) {
					return null;
				}
				$labels[] = $label;
			}
			return implode( ', ', $labels );
		}
		return is_scalar( $value ) ? (string) $value : null;
	}

	/** Use WordPress's menu route so subpages keep their parent and query parameters. */
	private function shared_page_url() {
		global $plugin_page;
		$url = menu_page_url( $plugin_page, false );
		if ( ! $url ) {
			$url = add_query_arg( 'page', $plugin_page, admin_url( 'admin.php' ) );
		}
		return add_query_arg( 'lang', 'all', html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ) );
	}

	public function render_choice( $input ) {
		$key = $input['key'];
		if ( ! $key || "acf[$key]" !== $input['name'] || in_array( $input['type'], [ 'tab', 'accordion', 'message' ], true ) ) {
			return;
		}
		$post_id = $this->localized_page();
		if ( ! $post_id ) {
			return;
		}
		$field = acf_get_field( $key );
		if ( ! $field || ! apply_filters( 'bea.aofp.get_default_enable', true, $post_id, $field ) ) {
			return;
		}
		$custom = Inheritance::customized( $post_id, $field );
		$preview = $this->preview( $post_id, $field );
		$inherited = ! Inheritance::stored( $post_id, $field ) || ! Inheritance::has_value( $input['value'], $field );
		$automatic = $inherited ? __( 'Automatic · currently using All languages', 'bea-acf-options-for-polylang' ) : __( 'Automatic · currently using this translation', 'bea-acf-options-for-polylang' );
		?>
		<div class="aofp-choice">
			<?php wp_nonce_field( $this->action( $post_id, $key ), "aofp_nonce[$key]", false ); ?>
			<label>
				<?php esc_html_e( 'Translation', 'bea-acf-options-for-polylang' ); ?>
				<select aria-label="<?php echo esc_attr( $input['label'] . ' — ' . __( 'Translation', 'bea-acf-options-for-polylang' ) ); ?>" name="aofp[<?php echo esc_attr( $key ); ?>]">
					<option value="auto"><?php echo esc_html( $automatic ); ?></option>
					<option value="custom" <?php selected( $custom ); ?>><?php esc_html_e( 'Keep this language’s value, even if empty', 'bea-acf-options-for-polylang' ); ?></option>
					<option value="shared"><?php esc_html_e( 'Remove translation and follow All languages', 'bea-acf-options-for-polylang' ); ?></option>
				</select>
			</label>
			<p class="aofp-warning" hidden><?php esc_html_e( 'Saving deletes this translation. Future changes in All languages will appear here.', 'bea-acf-options-for-polylang' ); ?></p>
			<?php if ( null === $preview ) : ?>
				<p class="aofp-preview-unavailable">
					<?php esc_html_e( 'Preview unavailable for this field type.', 'bea-acf-options-for-polylang' ); ?>
					<a href="<?php echo esc_url( $this->shared_page_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'View the shared value in All languages.', 'bea-acf-options-for-polylang' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'bea-acf-options-for-polylang' ); ?></span>
					</a>
				</p>
			<?php else : ?>
				<details <?php echo $inherited && ! $custom ? 'open' : ''; ?>>
					<summary><?php esc_html_e( 'Preview from All languages', 'bea-acf-options-for-polylang' ); ?></summary>
					<div><?php echo esc_html( '' === $preview ? __( 'No value in All languages', 'bea-acf-options-for-polylang' ) : $preview ); ?></div>
				</details>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Run after ACF validation, before ACF writes the submitted fields at priority 10. */
	public function save_choices( $post_id ) {
		if ( empty( $_POST['aofp'] ) || $post_id !== $this->localized_page() ) {
			return;
		}

		foreach ( $_POST['acf'] ?? [] as $key => $value ) {
			$nonce = $_POST['aofp_nonce'][ $key ] ?? '';
			if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), $this->action( $post_id, $key ) ) ) {
				continue;
			}
			$field = acf_get_field( $key );
			if ( ! $field || ! apply_filters( 'bea.aofp.get_default_enable', true, $post_id, $field ) ) {
				continue;
			}
			$choice = $_POST['aofp'][ $key ] ?? '';
			if ( 'shared' === $choice ) {
				unset( $_POST['acf'][ $key ] );
				acf_delete_value( $post_id, $field );
			} elseif ( 'custom' === $choice ) {
				Inheritance::set_customized( $post_id, $field, true );
			} elseif ( 'auto' === $choice ) {
				Inheritance::set_customized( $post_id, $field, false );
				// ACF submits empty inputs and default toggles even when untouched.
				$default = $field['default_value'] ?? '';
				// ACF submits toggles as '0' or '1', even for boolean field defaults.
				if ( 'true_false' === $field['type'] && is_bool( $default ) ) {
					$default = (int) $default;
				}
				$unchanged = '' === $value || [] === $value || $default === $value
					|| ( is_scalar( $default ) && is_scalar( $value ) && (string) $default === (string) $value );
				if ( $unchanged && ! Inheritance::stored( $post_id, $field ) ) {
					unset( $_POST['acf'][ $key ] );
				}
			}
		}
	}
}
