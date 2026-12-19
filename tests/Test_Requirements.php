<?php
/**
 * Class Test_Requirements
 *
 * @package BEA\ACF_Options_For_Polylang
 */

namespace BEA\ACF_Options_For_Polylang\Tests;

use BEA\ACF_Options_For_Polylang\Requirements;

/**
 * Test case for the Requirements class.
 */
class Test_Requirements extends \WP_UnitTestCase {

	/**
	 * Instance of Requirements class.
	 *
	 * @var Requirements
	 */
	private $requirements;

	/**
	 * Set up the test.
	 */
	public function set_up() {
		parent::set_up();

		$this->requirements = Requirements::get_instance();
	}

	/**
	 * Tear down the test.
	 */
	public function tear_down() {
		parent::tear_down();
	}

	/**
	 * Test that the Requirements class is instantiated correctly.
	 */
	public function test_requirements_instance_exists() {
		$this->assertInstanceOf( Requirements::class, $this->requirements );
	}

	/**
	 * Test check_requirements returns true when ACF and Polylang are available.
	 *
	 * The test environment always loads ACF and Polylang, so this validates the happy path.
	 */
	public function test_check_requirements_with_dependencies_available() {
		$result = $this->requirements->check_requirements();
		$this->assertTrue( $result );
	}

	public function test_outdated_acf_reports_the_specific_problem_and_cancels_activation() {
		// Isolate the callbacks registered by this check from unrelated admin hooks.
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'admin_init' );
		$version = acf()->version;
		$errors  = [];
		set_error_handler(
			static function ( $level, $message ) use ( &$errors ) {
				$errors[] = [ $level, $message ];
				return true;
			},
			E_USER_NOTICE
		);
		try {
			acf()->version = '5.5.9';
			$this->assertFalse( $this->requirements->check_requirements() );
		} finally {
			acf()->version = $version;
			restore_error_handler();
		}

		$message = 'Advanced Custom Fields should be on version 5.6.0 or above.';
		$this->assertSame( [ [ E_USER_NOTICE, $message ] ], $errors );
		ob_start();
		do_action( 'admin_notices' );
		$this->assertStringContainsString( $message, ob_get_clean() );

		$_GET['activate'] = 'true';
		do_action( 'admin_init' );
		$this->assertArrayNotHasKey( 'activate', $_GET );
	}

	/**
	 * Test that ACF version in the test environment meets the minimum requirement (5.6.0).
	 */
	public function test_acf_version_meets_minimum_requirement() {
		$this->assertTrue( version_compare( acf()->version, '5.6.0', '>=' ), 'ACF version should be 5.6.0 or above.' );
	}
}
