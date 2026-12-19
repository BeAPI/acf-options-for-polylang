<?php
namespace BEA\ACF_Options_For_Polylang\Tests;

class Test_Functions extends \WP_UnitTestCase {
	public function test_switch_and_restore_via_public_api() {
		$previous = PLL()->curlang;
		try {
			PLL()->curlang = PLL()->model->get_language( 'fr' );
			$page          = 'theme-general-settings';
			acf_get_store( 'values' )->reset();
			update_option( $page . '_site_title', 'Common' );
			update_option( $page . '_fr_FR_site_title', 'Bonjour' );
			update_option( '_' . $page . '_site_title', 'field_site_title' );
			update_option( '_' . $page . '_fr_FR_site_title', 'field_site_title' );
			$this->assertSame( 'Bonjour', get_field( 'site_title', $page ) );
			bea_aofp_switch_to_untranslated();
			try {
				$this->assertSame( 'Common', get_field( 'site_title', $page ) );
				$this->assertSame( 'fr', pll_current_language() );
			} finally {
				bea_aofp_restore_current_lang();
			}
			$this->assertSame( 'Bonjour', get_field( 'site_title', $page ) );
		} finally {
			PLL()->curlang = $previous;
			acf_get_store( 'values' )->reset();
		}
	}
}
