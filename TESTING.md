# Testing ACF Options for Polylang

## Reproduce the integration matrix

Install Docker with Compose v2, Node.js 22.19+, npm, PHP and Composer.
The wp-env Docker runtime supplies WordPress, WP-CLI and MariaDB. Composer
installs the project PHPUnit binary and polyfills.

```bash
npm run test:setup
npx playwright install chromium
export WP_ENV_PHP_VERSION=8.6 WP_ENV_CORE=WordPress/WordPress#7.2
npm run test:up
npm run test:unit
npm run test:functional
npm run test:bootstrap
npm run test:graphql
npm run test:e2e
npm run benchmark -- 60
npm run test:down
```

- The defaults match the example. For another combination, export the two
  variables in the same shell before starting. CI verifies the versions and
  both languages in each job. Keep the variables set through shutdown.
- wp-env keeps data across restarts. On a running environment, use
  `npx wp-env clean tests` followed by `npm run wp-env:start` to erase the
  test database and reactivate the plugin. This discards test site data.
- Playwright uses the tests site at `http://localhost:8889` (admin/password).
  Set `CHROMIUM_PATH` to use an installed Chromium. Failure traces and
  screenshots go to `tests/_output/playwright/`.
- The plugin directory is mounted live. ACF Pro 6.8.13.1 is pinned to a
  mirror commit, alongside Polylang 3.9.3 and WPGraphQL 2.32.0.
- PHPUnit uses separate `wptests_` tables. The functional tests exercise
  public ACF reads, writes, deletes, raw values and references, language
  changes, slug suffixes, excluded pages, empty vs. zero/false, admin vs.
  frontend fallback, nested contexts, repeater relationships and post metadata.
  The cache suite checks SQL counts, lazy loading, creation and deletion after
  a cached miss, database and local groups, slug changes and repeater rows.
- Playwright checks editor language switching, independent repeater rows, classic
  clearing, anonymous WPGraphQL requests, REST and admin AJAX. It uses separate
  anonymous HTTP clients for the REST checks.

## Behavior covered by the tests

The [OpenSpec coverage matrix](tests/SCENARIOS.md) links each of the 64
scenarios to its automated checks. It explains how to run the
regression checks for partial repeater translations (F4.2).

| OpenSpec | Automated checks |
| --- | --- |
| L1–L5 | Dependency notice, editor messages, page and object isolation, aliases, locale, slug and name suffixes, pre-existing options and reference keys. |
| L6 | Real GET requests on a test-only route and on the WordPress posts collection. |
| F1–F4 | Missing, deleted, empty and explicit false or zero values, strict reads, AJAX, ordered rows, gallery IDs and related posts. |
| F5 | Read-only text and choice labels, the All languages link for unsupported types, cancellation, warning visibility without JavaScript, reset on save and choices on repeaters, groups, grouped clones and flexible content. |
| C1–C2 | Shared reads with warm caches and fallback disabled, nested restoration and an extra restore. |
| G1–G2 | `test:graphql` inspects both schemas via WP-CLI and checks resolver errors and language restoration. Playwright checks anonymous queries, required arguments and public fallback. |

`npm run test:bootstrap` starts separate WP-CLI processes on the tests site.
It uses `--skip-plugins` to check missing dependencies, load the plugin over
existing ACF data with the name constant, then read the updated common value
with native ACF. It does not change the active plugin list.

Run `npm run test:unit -- --filter Test_Inheritance` for the editor save hooks
and `npm run test:e2e -- --grep F5` for the editor, public site and GraphQL.
Keep the historical clearing tests separate. Clearing an automatic field still
restores fallback. Clearing a customized field keeps it empty.

## REST and AJAX on the disposable tests site

The `tests/mu-plugins/rest-options.php` mapping and `AOFP_REST_TESTS` flag are
limited to the tests site. Startup runs `wp aofp seed-rest` there to create two
published fixture posts and dedicated option keys. This command can be repeated.
It never uses the editable titles from the browser scenarios. The GET callback
reads ACF without setting the Polylang language. Do not deploy the fixture.

Run `npm run test:e2e -- rest.spec.js` for REST and AJAX only. CI uses Polylang
Free. For an independent local installation with Pro, enable the same tests-only
flag, load both setup-polylang.php and rest-options.php as MU plugins, activate
ACF Pro, Polylang Pro and this plugin, then run `wp aofp seed-rest`. Point the
suite at that installation, for example with
`WP_ENV_TESTS_PORT=18149 AOFP_POLYLANG_PRO=1 npm run test:e2e -- rest.spec.js`.
The flag selects the expected posts response only. It does not install Pro.

Both editions resolve option values in the request language. On the posts
collection Free returns both fixture posts and Pro filters by language. For an
unknown slug the permissive test route resolves to French on both installations.
The Pro posts route instead returns HTTP 400 with `rest_invalid_param`.

## Check the WordPress.org package

Run `bash tests/check-dist.sh` on Linux with rsync, Git and unzip.
The script checks the files selected by the deployment action's `.distignore`
and the ZIP produced by `git archive HEAD` against the plugin's runtime files,
translations, license and readme. Commit changes to `.gitattributes` before
checking the archive. The check runs on pull requests without contacting SVN.

## Performance benchmark

Run `npm run benchmark -- 60 cache` to reproduce the [F5 cache comparison](tests/benchmark/F5.md).
Both requests run the plugin with a custom choice for the first English field
on each page. The baseline removes only the two option preloading callbacks
before the measured reads. The query counter includes F5 choices.

Run `npm run benchmark:redis -- 60` for the [cold and warm Redis comparison](tests/benchmark/REDIS.md).
Start wp-env without Xdebug and leave the test site's `object-cache.php` slot
free. The host needs Docker Compose, curl, unzip and shasum. Set
`WP_ENV_TESTS_PORT` when using a nonstandard port. The script starts a
temporary Redis on the test container's loopback interface and checks the
Redis Object Cache archive before linking the drop-in. It stops Redis and
removes its temporary files on exit. Each run replaces the local benchmark
outputs, so copy them before starting another run.

For historical context, compare [before and after batching](tests/benchmark/BATCHING.md) or review
the [original reference run](tests/benchmark/RESULTS.md) on PHP 8.6.1 and WordPress 7.2.

Run `npm run benchmark -- 60` after the correctness checks on an idle machine.
The optional argument sets measured pairs per scenario (default 50). The first
run seeds 2,500 posts with 12 ACF fields each and 100 custom option pages. Each
page contains 48 text or textarea fields plus a repeater of ten links with a
label, URL and post relationship. All shared and French values are present.
English has the repeater and half of the scalar values. The seeder checks for
42,600 option rows and 60,000 post metadata rows including ACF references.
Repeated runs reuse the data. Reset the test database as described above to start over.

Each pair loads the same English homepage twice through Apache on loopback.
In the default comparison (`plugin`), only the target plugin is removed from the active list for the baseline request.
The test-only MU plugin suppresses the demo preview on measured requests.
It checks the current language, effective storage ID, scalar content and related
posts. No plugin activation state is changed in the database. Page IDs rotate
and the order alternates. Five warm-up pairs per scenario are discarded.

| Scenario | Work per request |
| --- | --- |
| control | No measured field reads |
| post | 12 ordinary post fields |
| translated | 24 localized fields |
| missing | 24 fields requiring fallback |
| mixed | 48 fields and the repeater with 10 related posts |
| repeat | Five reads of the same 24 localized fields within one request |

`tests/_output/benchmark.jsonl` contains the environment, data counts and
nearest-rank p50/p95. `http_ms` measures full HTML responses, `fields_ms` the
timed ACF block, and `queries` its SQL count. `delta` is the distribution of
paired on-minus-off differences. The difference between two separate medians
can be different. `tests/_output/samples.json` contains individual measurements.
Resource measurements require PHP 8.2+ in the Linux wp-env container. Check
that the report header shows `xdebug: false` before comparing timings.

- `cpu_ms` is the sum of user and system CPU time for the Apache PHP worker
  during the field reads. `getrusage()` supplies the two components in
  `cpu_user_ms` and `cpu_system_ms`. Database CPU and time waiting for SQL
  are outside this metric.
- `peak_bytes` is the increase above the starting PHP heap usage at the
  highest point during those reads. The fixture resets PHP's peak counter
  just before timing so WordPress startup cannot mask a smaller peak.
- `net_bytes` is the change in PHP heap usage at the end of the block, with
  field results still in scope. Both memory metrics use PHP allocations
  and exclude unused allocator capacity, process RSS and database memory.

All modes use sequential requests and a warm database. Only the Redis
mode uses a persistent object cache. It does not estimate concurrent capacity or production response times.

## Test Coverage Summary

The Codecov report covers PHP in `classes/` exercised by the unit and functional
suites in one single-site PHPUnit run. The separate multisite check, browser
tests and HTTP benchmarks do not contribute to this report. See the
[option cache scenarios](openspec/changes/verify-option-cache/specs/option-cache/spec.md)
for the expected behavior and SQL budgets.

**Runtime language switch:** Two tests explicitly cover a change of language at runtime so that option values can differ per language (e.g. FR vs EN): `test_set_current_site_lang_changes_with_runtime_language_switch` and `test_set_options_id_lang_returns_different_id_per_runtime_language`.

### Test Matrix: Non-Regression Details

| Class | Test method | What it tests | Non-regression verified |
|-------|-------------|---------------|-------------------------|
| **Admin** (8) | `test_admin_instance_exists` | Admin singleton instantiation | Admin class is correctly bootstrapped and accessible. |
| | `test_filter_is_registered` | Hook `acf/options_page/submitbox_before_major_actions` | Submitbox notice is hooked and will display on ACF options pages. |
| | `test_submitbox_before_major_actions_with_current_language` | Output of submitbox with untranslated context | Warning "Be careful" and "untranslated options" are shown when no current language. |
| | `test_submitbox_before_major_actions_without_current_language` | Submitbox produces output | Submitbox always outputs HTML (no fatal/empty output). |
| | `test_submitbox_before_major_actions_contains_html` | HTML structure of submitbox | Valid `<p class="misc-pub-section">` markup for styling and a11y. |
| | `test_submitbox_before_major_actions_is_callable` | Callability of the callback | Method can be invoked by WordPress without error. |
| | `test_submitbox_before_major_actions_with_invalid_page` | Submitbox with non-option page context | No output is produced when the page is not an ACF options page. |
| | `test_submitbox_before_major_actions_with_active_language_name` | Submitbox with active Polylang language | Output includes current language name from Polylang. |
| **Functions** (3) | `test_bea_aofp_switch_to_untranslated_function_exists` | `bea_aofp_switch_to_untranslated()` existence | Public API function is defined and callable. |
| | `test_bea_aofp_restore_current_lang_function_exists` | `bea_aofp_restore_current_lang()` existence | Public API function is defined and callable. |
| | `test_switch_and_restore_via_public_api` | Full switch/restore cycle via public API | Public API correctly delegates to Main class; `set_options_id_lang` appends then removes locale suffix. |
| **Helpers** (19) | `test_original_option_id_with_string` | `original_option_id('options_fr_FR')` | Localized option ID is normalized to `options`. |
| | `test_original_option_id_converts_option_to_options` | `original_option_id('option')` | Legacy "option" slug is normalized to "options". |
| | `test_original_option_id_with_post_object` | `original_option_id($post)` | Post objects return `0` (numeric IDs are not valid localized option identifiers). |
| | `test_original_option_id_with_user_object` | `original_option_id($user)` | User objects are converted to `user_{ID}`. |
| | `test_original_option_id_with_term_object` | `original_option_id($term)` | Term objects are converted to `term_{term_id}`. |
| | `test_is_option_page_with_options` | `is_option_page('options')` | Generic "options" is recognized as an option page. |
| | `test_is_option_page_with_localized_options` | `is_option_page('options_fr_FR')` | Localized option IDs are recognized as option pages. |
| | `test_is_option_page_with_regular_post_id` | `is_option_page($post_id)` with real post | Regular post IDs are not treated as option pages. |
| | `test_is_option_page_with_excluded_post_id` | `is_option_page()` with filter `bea.aofp.excluded_post_ids` | Excluded post IDs are not treated as option pages; filter works. |
| | `test_get_option_page_ids_returns_array` | `get_option_page_ids()` return type | ACF option page IDs are returned as an array (no fatal, correct API). |
| | `test_already_localized_with_localized_post_id` | `already_localized('options_fr_FR')` | Locale suffix pattern (e.g. `fr_FR`) is detected. |
| | `test_already_localized_with_non_localized_post_id` | `already_localized('options')` | Plain "options" is not considered localized. |
| | `test_already_localized_with_different_locale_formats` | Various locale patterns (en_US, de_DE, pt_BR, etc.) | Regex for locale detection works for common formats; no false positives on IDs without locale. |
| | `test_already_localized_with_non_string_value` | `already_localized()` with integer/non-string input | Non-string values return false without errors. |
| | `test_get_lang_attribute_returns_locale_by_default` | `get_lang_attribute()` default return | Returns `'locale'` when no constant or filter overrides. |
| | `test_get_lang_attribute_respects_filter` | `get_lang_attribute()` with `bea.aofp.lang_attribute` filter | Filter can change the attribute to `'slug'` or other values. |
| | `test_get_lang_attribute_fallback_on_invalid_filter_value` | `get_lang_attribute()` with invalid filter return | Falls back to `'locale'` when filter returns a non-string value. |
| | `test_locales_regex_fragment_returns_regex_with_configured_languages` | `locales_regex_fragment()` content | Returns a regex fragment containing configured Polylang language locales. |
| | `test_locales_regex_fragment_is_cached` | `locales_regex_fragment()` caching | Second call returns the same cached value. |
| **Main** (28) | `test_main_instance_exists` | Main singleton instantiation | Main class is correctly bootstrapped. |
| | `test_filters_are_registered` | Hooks: `acf/validate_post_id`, `acf/settings/current_language`, `acf/load_value`, `acf/load_reference` | Core ACF integration filters are registered. |
| | `test_set_current_site_lang` | `set_current_site_lang()` return type | Current language is returned as a string (Polylang integration). |
| | `test_set_current_site_lang_changes_with_runtime_language_switch` | `set_current_site_lang()` after language switch | Changing language at runtime returns the correct locale (fr_FR / en_US). |
| | `test_set_options_id_lang_returns_different_id_per_runtime_language` | `set_options_id_lang()` for custom option page when switching FR/EN | Same option page yields different storage keys per language. |
| | `test_set_current_site_lang_rest_api` | `set_current_site_lang()` in REST context | In REST API, WordPress locale is used instead of Polylang. |
| | `test_get_default_reference_with_existing_reference` | `get_default_reference()` when reference already set | Existing reference is preserved (no overwrite). |
| | `test_get_default_reference_with_localized_post_id` | `get_default_reference()` with localized option ID | Returns string or null; no fatal when no default exists. |
| | `test_set_options_id_lang_with_non_option_page` | `set_options_id_lang()` with non-option post ID | Non-option IDs are left unchanged. |
| | `test_set_options_id_lang_with_already_localized` | `set_options_id_lang()` with already localized ID | Already localized option IDs are not double-processed. |
| | `test_get_default_value_in_admin` | `get_default_value()` in admin screen | In admin, value is not replaced by default (avoid overwriting user input). |
| | `test_get_default_value_with_non_empty_value` | `get_default_value()` with non-empty value | Non-empty value is preserved. |
| | `test_get_default_value_with_filter_disabled` | `get_default_value()` with filter `bea.aofp.get_default` false | Filter allows disabling default value fallback; empty value stays empty. |
| | `test_maybe_load_untranslated_value_returns_value_when_not_in_untranslated_context` | `maybe_load_untranslated_value()` outside untranslated context | Value is returned as-is when not in untranslated context. |
| | `test_maybe_load_untranslated_value_returns_value_when_post_id_not_localized` | `maybe_load_untranslated_value()` with non-localized post ID | Value is returned as-is for non-localized post IDs. |
| | `test_maybe_load_untranslated_value_returns_value_when_not_option_key` | `maybe_load_untranslated_value()` with non-option key | Value is returned as-is when post_id is not an option page. |
| | `test_maybe_load_untranslated_value_loads_unsuffixed_value_in_untranslated_context` | `maybe_load_untranslated_value()` in untranslated context | Loads the unsuffixed (default) option value when in untranslated context. |
| | `test_switch_to_untranslated_and_restore` | `switch_to_untranslated()` + `restore_current_lang()` cycle | Language suffix is removed then restored correctly. |
| | `test_switch_to_untranslated_nesting` | Nested `switch_to_untranslated()` calls | Nested switches work correctly; each restore pops one level. |
| | `test_restore_current_lang_without_switch_is_noop` | `restore_current_lang()` without prior switch | No-op when called without a preceding switch; no errors. |
| | `test_get_default_value_falls_back_to_default_when_empty` | `get_default_value()` with empty value on front-end | Falls back to default (unsuffixed) value when current language value is empty. |
| | `test_get_default_value_falls_back_when_localized_value_is_field_default` | `get_default_value()` with a true_false default 0 and nothing stored for the language | Falls back to the default (unsuffixed) value even when ACF already applied the field `default_value`. |
| | `test_get_default_value_keeps_stored_localized_falsy_value` | `get_default_value()` with `0` stored for the language | A value explicitly saved for the language, even falsy, is kept. |
| | `test_get_default_value_keeps_value_for_numeric_post_id` | `get_default_value()` with a numeric post id and nothing stored | The stored-value check only applies to localized option ids; a post field value is not replaced by `acf_get_value( 0 )`. |
| | `test_get_default_value_with_empty_array` | `get_default_value()` with empty array value | Empty arrays are treated as empty and trigger default fallback. |
| | `test_get_default_value_with_null_value` | `get_default_value()` with null value | Null values trigger default fallback. |
| | `test_get_default_value_with_repeater_type` | `get_default_value()` with repeater field type | Repeater fields are excluded from default value fallback. |
| | `test_get_default_value_with_bea_aofp_get_default_enable_filter` | `get_default_value()` with `bea.aofp.get_default` true + stored default | When filter is enabled and a default value exists in DB, it is returned. |
| **Requirements** (6) | `test_requirements_instance_exists` | Requirements singleton instantiation | Requirements class is bootstrapped. |
| | `test_check_requirements_with_dependencies_available` | `check_requirements()` when ACF + Polylang present | Plugin loads when dependencies are met. |
| | `test_display_error_triggers_error` | `display_error()` behavior | `trigger_error()` is called and `admin_notices` is hooked; missing deps show notice. |
| | `test_display_error_adds_admin_notice_action` | `display_error()` hooks | `admin_notices` action is registered. |
| | `test_display_error_adds_admin_init_action` | `display_error()` hooks | `admin_init` action is registered (for deactivation flow). |
| | `test_acf_version_meets_minimum_requirement` | ACF version check | ACF version constant is defined and meets minimum requirement. |

## Local development

### Accessing the Sites

When running, you can access:

- **Development site:** http://localhost:8888
- **Test site:** http://localhost:8889

Default credentials:
- Username: `admin`
- Password: `password`

## Available Commands

### npm Scripts

| Script | Description |
|--------|-------------|
| `npm run wp-env:start` | Start WordPress environment |
| `npm run wp-env:stop` | Stop WordPress environment |
| `npm run wp-env:clean` | Clean environment |
| `npm run test:unit` | Run the wp-env unit suite |
| `npm run test:unit:watch` | Run tests with detailed output |
| `npm run test:setup` | Install npm and Composer dependencies |
| `npm run test:up` | Start wp-env and update sources |
| `npm run test:functional` | Run the functional suite |
| `npm run test:cache:multisite` | Exercise site switching using the WordPress multisite test bootstrap |
| `npm run test:coverage` | Run both single-site PHPUnit suites with Xdebug and write coverage.xml |
| `npm run test:e2e` | Run Playwright, including anonymous GraphQL requests |
| `npm run benchmark` | Seed the test site and measure six scenarios |
| `npm run benchmark:redis` | Compare cold and warm Redis reads with and without preloading |
| `npm run test:down` | Stop wp-env without deleting data |

### PHPUnit commands

```bash
npm run test:unit -- --filter test_instance_exists
WP_ENV_PHP_VERSION=8.3 npm run wp-env:start -- --xdebug=coverage
WP_ENV_PHP_VERSION=8.3 npm run test:coverage
```

### Composer Scripts

```bash
# Check coding standards
composer cs

# Fix coding standards automatically
composer cbf
```

## Writing New Tests

### Test Structure

Tests are located in the `tests/` directory:

```
tests/
├── benchmark/                 # HTTP comparison and dataset
├── e2e/                       # Playwright tests
├── functional/                # Public ACF APIs and persistence
├── check-dist.sh              # Distribution checks
├── bootstrap.php              # PHPUnit bootstrap (defines PLL_ADMIN for Polylang init)
├── mu-plugins/
│   └── setup-polylang.php     # Creates FR/EN languages, registers ACF options page & fields
├── Test_Admin.php             # Tests for Admin class (8 tests)
├── Test_Functions.php         # Tests for public API functions (3 tests)
├── Test_Helpers.php           # Tests for Helpers class (19 tests)
├── Test_Main.php              # Tests for Main class (28 tests)
└── Test_Requirements.php      # Tests for Requirements class (6 tests)
```

### Basic Test Template

Create a new file in `tests/` with the prefix `Test_` and register it in the unit suite in `phpunit.xml.dist`. Functional tests in `tests/functional/` ending in `Test.php` are discovered automatically.

```php
<?php
/**
 * Class Test_My_Feature
 *
 * @package BEA\ACF_Options_For_Polylang
 */

namespace BEA\ACF_Options_For_Polylang\Tests;

use BEA\ACF_Options_For_Polylang\My_Feature;

/**
 * Test case for the My_Feature class.
 */
class Test_My_Feature extends \WP_UnitTestCase {

	/**
	 * Instance of the class being tested.
	 *
	 * @var My_Feature
	 */
	private $instance;

	/**
	 * Set up the test.
	 */
	public function set_up() {
		parent::set_up();
		
		// Initialize dependencies
		$this->instance = My_Feature::get_instance();
	}

	/**
	 * Tear down the test.
	 */
	public function tear_down() {
		parent::tear_down();
		
		// Clean up
	}

	/**
	 * Test that the instance is created correctly.
	 */
	public function test_instance_exists() {
		$this->assertInstanceOf( My_Feature::class, $this->instance );
	}

	/**
	 * Test a specific functionality.
	 */
	public function test_my_functionality() {
		// Arrange
		$input = 'test_value';
		$expected = 'expected_result';
		
		// Act
		$result = $this->instance->my_method( $input );
		
		// Assert
		$this->assertEquals( $expected, $result );
	}
}
```

### Test Naming Conventions

- File names: `test-{feature}.php` (e.g., `test-helpers.php`)
- Class names: `Test_{Feature}` (e.g., `Test_Helpers`)
- Method names: `test_{what_is_tested}` (e.g., `test_returns_string`)
- Be descriptive: `test_get_option_with_empty_value_returns_false`

### Common Assertions

```php
// Boolean checks
$this->assertTrue( $condition );
$this->assertFalse( $condition );

// Equality
$this->assertEquals( $expected, $actual );
$this->assertSame( $expected, $actual );  // Strict comparison
$this->assertNotEquals( $expected, $actual );

// Type checks
$this->assertIsString( $value );
$this->assertIsArray( $value );
$this->assertIsInt( $value );
$this->assertIsBool( $value );
$this->assertIsNumeric( $value );

// Instance checks
$this->assertInstanceOf( MyClass::class, $object );

// String operations
$this->assertStringContainsString( 'needle', $haystack );
$this->assertStringStartsWith( 'prefix', $string );
$this->assertStringEndsWith( 'suffix', $string );

// Array operations
$this->assertContains( $needle, $array );
$this->assertArrayHasKey( 'key', $array );
$this->assertCount( 3, $array );

// Existence checks
$this->assertEmpty( $value );
$this->assertNotEmpty( $value );
$this->assertNull( $value );
$this->assertNotNull( $value );
```

### Using WordPress Test Factories

WordPress provides factories to create test data:

```php
// Create a post
$post_id = $this->factory->post->create([
	'post_title' => 'Test Post',
	'post_type' => 'page',
	'post_status' => 'publish',
]);

// Create a user
$user_id = $this->factory->user->create([
	'user_login' => 'testuser',
	'role' => 'editor',
	'user_email' => 'test@example.com',
]);

// Create a term
$term_id = $this->factory->term->create([
	'name' => 'Test Category',
	'taxonomy' => 'category',
	'slug' => 'test-category',
]);

// Create a comment
$comment_id = $this->factory->comment->create([
	'comment_post_ID' => $post_id,
	'comment_content' => 'Test comment',
]);
```

### Testing WordPress Hooks

```php
// Check if a filter is registered
public function test_filter_is_registered() {
	$this->assertNotFalse(
		has_filter( 'my_filter', [ $this->instance, 'my_method' ] )
	);
}

// Check if an action is registered
public function test_action_is_registered() {
	$this->assertGreaterThan(
		0,
		has_action( 'init', [ $this->instance, 'init_method' ] )
	);
}

// Test filter output
public function test_filter_modifies_value() {
	$original = 'test';
	$filtered = apply_filters( 'my_filter', $original );
	
	$this->assertNotEquals( $original, $filtered );
	$this->assertEquals( 'expected_value', $filtered );
}
```

### Testing HTML Output

```php
public function test_outputs_html() {
	ob_start();
	my_output_function();
	$output = ob_get_clean();
	
	$this->assertStringContainsString( '<div class="my-class">', $output );
	$this->assertStringContainsString( 'expected text', $output );
}
```

### Testing Admin Context

```php
public function test_admin_functionality() {
	// Set admin context
	set_current_screen( 'edit-post' );
	
	// Your test code
	$result = $this->instance->admin_method();
	
	// Assertions
	$this->assertTrue( $result );
	
	// Reset
	set_current_screen( 'front' );
}
```

### Test Environment Bootstrap

The test bootstrap (`tests/bootstrap.php`) defines `PLL_ADMIN = true` before WordPress loads. This forces Polylang to fully initialize, making `PLL()`, `pll_current_language()`, and all Polylang API functions available during tests. ACF and Polylang are always present in the wp-env test environment.

### Switching Polylang Language in Tests

Use the `set_polylang_language()` helper to switch languages at runtime:

```php
private function set_polylang_language( string $slug ): void {
	$languages = \PLL()->model->get_languages_list();
	foreach ( $languages as $lang ) {
		if ( $slug === $lang->slug ) {
			\PLL()->curlang = $lang;
			switch_to_locale( $lang->locale );
			return;
		}
	}
	$this->fail( "Polylang language '{$slug}' not found." );
}
```

### Skipping Tests

If a test requires conditions not available:

```php
public function test_requires_specific_condition() {
	if ( ! some_condition() ) {
		$this->markTestSkipped( 'Specific condition is required for this test.' );
	}
	
	// Test code
}
```

## Continuous Integration

The integration job in `.github/workflows/tests.yml` runs the suites and the multisite check
against WordPress 7.1.5 and 7.2 on PHP 8.4, 8.5 and 8.6. A separate wp-env
job runs both PHPUnit suites together, validates the combined Clover report and writes statement coverage to the GitHub
Actions summary. The `phpunit-coverage` artifact contains the XML for five days.
The reporting job checks Codecov's public repository list. If the repository
is missing, it reports that in the summary. Once listed, the optional upload
runs automatically with GitHub OIDC on same-repository runs.

Coding standards and package checks run in `quality.yml`. Benchmarks are
manual so shared CI runner load cannot turn timing noise into failures.

## Configuration Files

- **`phpunit.xml.dist`** - PHPUnit configuration
  - Bootstrap file location
  - Test suites definition
  - Code coverage settings
  
- **`.wp-env.json`** - WordPress environment configuration
  - WordPress version (7.2)
  - PHP version (8.6)
  - Plugins to install (ACF Pro, Polylang, WPGraphQL)
  - Port mappings
  
- **`package.json`** - npm scripts and dependencies
  - wp-env scripts
  - Test commands
  
- **`composer.json`** - PHP dependencies
  - PHPUnit 9.6
  - Yoast PHPUnit Polyfills 2.0
  - Mockery 1.6

## Contributing

When adding new features to the plugin:

1. **Write tests first** (TDD approach) or alongside your feature
2. **Ensure all existing tests pass** before submitting PR
3. **Follow naming conventions** for files and methods
4. **Add PHPDoc comments** to all test methods
5. **Use the AAA pattern** (Arrange, Act, Assert)
6. **Keep tests independent** - no side effects between tests
7. **Clean up in tear_down()** - reset any global state

### Checklist for Pull Requests

- [ ] All three suites pass (unit, functional and E2E)
- [ ] New features have test coverage
- [ ] Tests follow naming conventions
- [ ] PHPDoc comments added
- [ ] Coding standards pass (`composer cs`)
- [ ] PHP files are valid (`./vendor/bin/parallel-lint --exclude vendor .`)
- [ ] No unnecessary test files or artifacts committed

## Troubleshooting

### Common Issues

**Tests fail with "Could not find includes/functions.php":**
```bash
# The WordPress test library isn't set up
npm run wp-env:stop
npm install && composer install
npm run wp-env:start
```

**Docker errors:**
```bash
# Make sure Docker Desktop is running
open -a Docker  # macOS

# Then restart
npm run wp-env:stop
npm run wp-env:start
```

**Port conflicts (8888 or 8889 already in use):**
Set `WP_ENV_PORT` and `WP_ENV_TESTS_PORT` in your shell before starting. Use the default test port 8889 for the benchmark.

**Out of memory errors:**
Increase Docker memory allocation in Docker Desktop preferences.

**Slow test execution:**
- Run specific tests: `npm run test:unit -- --filter Test_Main`
- Reduce the number of tests running in parallel

## Additional Resources

- [WordPress Plugin Unit Tests Handbook](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [@wordpress/env Documentation](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-env/)
- [WordPress Test Suite on GitHub](https://github.com/WordPress/wordpress-develop/tree/trunk/tests/phpunit)
- [ACF Documentation](https://www.advancedcustomfields.com/resources/)
- [Polylang Documentation](https://polylang.pro/doc/)

## Support

If you encounter issues with the tests:

1. Check this documentation for troubleshooting steps
2. Verify all prerequisites are installed
3. Check Docker Desktop is running
4. Review test output for specific error messages
5. Check [GitHub Issues](https://github.com/BeAPI/acf-options-for-polylang/issues)

---

**Happy Testing! 🚀**

Quick start: `npm install && composer install && npm run wp-env:start && npm run test:unit`
