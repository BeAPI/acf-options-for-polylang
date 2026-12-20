# Integrating ACF Options for Polylang

[Overview](../README.md) · [Installation and usage](usage.md) · [Contributing](../.github/CONTRIBUTING.md)

For Composer projects configured with [WPackagist](https://wpackagist.org/), run `composer require wpackagist-plugin/acf-options-for-polylang`. Activate the plugin after configuring ACF PRO and Polylang.

## Read fields

Use the ACF field name and the options page's storage ID (`post_id`). The standard aliases are `option` and `options`. A custom page can have a different storage ID from its menu slug. Omit language suffixes in all calls.

```php
// Standard options page, plain text field.
echo esc_html( get_field( 'footer_disclaimer', 'options' ) );

// Custom page registered with 'post_id' => 'theme-general-settings'.
$title = get_field( 'site_title', 'theme-general-settings' );
```

The same IDs work with `the_field()` and `have_rows()`. Give pages distinct storage IDs if they need separate values or fallback rules.

## Configure fallback

On the front end, missing translations and empty text normally fall back to **All languages**. Stored `false`, `0` and `"0"` take precedence. The options editor shows the local field so editors can see what they translated.

Register filters in a site plugin or theme before the first ACF read. ACF can cache values for the rest of the request.

To disable fallback everywhere, use this filter.

```php
add_filter( 'bea.aofp.get_default', '__return_false' );
```

To disable it only for one storage ID, use this alternative. The second argument is the original ID without a language suffix.

```php
add_filter( 'bea.aofp.get_default', static function ( $enabled, $post_id ) {
	return 'theme-general-settings' === $post_id ? false : $enabled;
}, 10, 2 );
```

For field-level control, `bea.aofp.get_default_enable` runs first. It receives the enabled flag, the potentially localized ID and the ACF field array. Preserve the incoming flag for other fields so the normal admin and AJAX rules still apply.

### Upgrading from 2.0.0 to 2.1.0

When no translation is stored, a shared value takes precedence over an ACF field default. In Automatic mode an empty repeater inherits the shared list as a whole. Once translated rows exist, empty subfields stay empty even if a shared row has a value at the same position.

Explicitly keeping a local value disables fallback for that field, including an empty repeater. Existing values retain their original storage keys. No migration is required.

## Keep a page shared

Exclude a storage ID to make all languages read and write the same values. This affects every page using that ID.

```php
add_filter( 'bea.aofp.excluded_post_ids', static function ( $ids ) {
	$ids[] = 'theme-general-settings';
	return $ids;
} );
```

## Read shared values explicitly

Use the untranslated context to read **All languages** even when a translation exists. It applies to nested repeater and relationship reads too. Pair each switch with a restore, including nested calls.

```php
bea_aofp_switch_to_untranslated();
try {
	$shared_title = get_field( 'site_title', 'theme-general-settings' );
} finally {
	bea_aofp_restore_current_lang();
}

$localized_title = get_field( 'site_title', 'theme-general-settings' );
```

## Choose a storage suffix

By default, the plugin uses the Polylang locale, for example `options_fr_FR`. To use the slug (`options_fr`), set this constant in `wp-config.php` before plugins load.

```php
define( 'BEA_ACF_OPTIONS_FOR_POLYLANG_LANG_ATTRIBUTE', 'slug' );
```

The filter takes precedence over the constant. Choose a unique, stable attribute supported by both `pll_current_language()` and `pll_languages_list()`.

```php
add_filter( 'bea.aofp.lang_attribute', static function () {
	return 'slug';
} );
```

Changing the attribute changes which keys ACF reads and writes. Existing translations stay under their original keys. Plan a migration before switching on a live site.

## REST and AJAX

Read fields after Polylang resolves the request language. A request can use the slug `fr` even when storage uses `fr_FR`. If no language resolves, reads use shared values. Handling of unknown slugs depends on the route and Polylang edition. See the [REST and AJAX tests](../TESTING.md#rest-and-ajax-on-the-disposable-tests-site).

## Translated options with WPGraphQL

ACF Options for Polylang registers no GraphQL fields. The automatic integration in [PR #103](https://github.com/BeAPI/acf-options-for-polylang/pull/103) could expose options to anonymous visitors, including password fields, even when the group had no GraphQL opt-in. It also derived schema names from ACF groups, which could collide with existing fields, and read every supported field in a group for a single selection.

If you used that development version, migrate queries such as `themeSettings(language: "fr") { siteTitle }` to explicitly registered fields. Review which values were accessible and rotate any exposed credentials. Removing the integration leaves stored translations unchanged.

### Add a public field

1. Activate WPGraphQL alongside ACF Pro, Polylang and this plugin.
2. Copy the [tested site plugin](../tests/mu-plugins/public-options.php) into `wp-content/mu-plugins/public-options.php` on your site. Review the field list **before deploying**. For a title alone, keep only `'publicSiteTitle' => [ 'site_title', 'String' ]` in `$fields`.
3. Replace `site_title` with your ACF field name and `theme-general-settings` with the options page’s unsuffixed `post_id` (usually `options`). Use a unique GraphQL name and match the type to the formatted ACF value. The example supports strings and booleans.

The example calls `register_graphql_field()` on `graphql_register_types` for each entry. Anyone who can query the endpoint can read these values, including the shared fallback. Keep secrets out of the list. For restricted data, check the appropriate capability with `current_user_can()` inside the resolver before reading the option.

### Query two translations

Save a title in French and English, then run this query in GraphiQL using your Polylang slugs.

```graphql
query TranslatedTitles {
  fr: publicSiteTitle(language: "fr")
  en: publicSiteTitle(language: "en")
}
```

With “Bienvenue” and “Welcome” saved, the response is `{"data":{"fr":"Bienvenue","en":"Welcome"}}`.

The required `language` argument accepts a slug regardless of case. Unknown slugs return `null`. For a known language the resolver temporarily sets `PLL()->curlang`, calls `get_field()` and restores the previous language in `finally`, even if the read fails. This uses Polylang internals, so retest after upgrades. The usual “All languages” fallback applies when a translation is missing. Explicit `false` and `"0"` values survive.
