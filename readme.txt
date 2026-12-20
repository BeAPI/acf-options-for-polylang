=== ACF Options for Polylang ===
Contributors: momo360modena, BeAPI, maximeculea, NicolasKulka
Donate link: https://www.paypal.me/BeAPI
Tags: acf, polylang, options page, multilingual, translation
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 2.1.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Translate ACF options pages with Polylang. Save shared settings once and override individual fields for each language.

== Description ==

Give each language its own footer text, contact details or site notices. ACF Options for Polylang uses the language switcher in the WordPress toolbar to let you edit the same ACF options page in each language.

For example, save “Contact us” under **All languages** and “Contactez-nous” under **French**. French visitors see “Contactez-nous”. Other languages use “Contact us” until you add their translations.

* Keep existing ACF options as shared values.
* Translate only the fields that need to change.
* Leave a translation intentionally blank or restore the shared value.
* Preview shared values while editing a translation.
* Keep using your theme's existing ACF calls.

You need [Advanced Custom Fields PRO](https://www.advancedcustomfields.com/pro/) 5.6.0 or later with an options page and [Polylang](https://wordpress.org/plugins/polylang/) with languages configured. You enter translations yourself.

See the [illustrated usage guide](https://github.com/BeAPI/acf-options-for-polylang/blob/master/docs/usage.md) or ask a question in the [support forum](https://wordpress.org/support/plugin/acf-options-for-polylang/).

== Installation ==

1. Install and activate ACF PRO and either Polylang or Polylang Pro. Add your languages in Polylang.
2. Check that your site has an ACF options page with a field group assigned to it.
3. In **Plugins → Add New Plugin**, search for **ACF Options for Polylang**, then install and activate it.
4. Choose **All languages** in the toolbar. Open your options page and save a shared value.
5. Switch to a language, save a translation and check the result on the front end.

== Frequently Asked Questions ==

= Where is the options page? =

This plugin works with existing ACF options pages. The menu name and location depend on your site. If you cannot find the page, ask your administrator to check the page setup and your permissions.

= Is All languages the same as my default language? =

No. Shared values apply across languages. Your default language can have its own translation just like any other language.

= What happens to my existing settings? =

Existing ACF options remain available under **All languages**. Deactivating the plugin makes ACF read the shared values again. Your translations remain in the database.

= Why is a field blank in the editor but filled on the site? =

In **Automatic** mode, an empty text field uses the shared text on the site. A saved zero or false value counts as a translation.

= How do I leave a translation empty or restore the shared value? =

Choose **Keep this language’s value, even if empty**, clear the field and save. To restore inheritance, choose **Remove translation and follow All languages** and save. This deletes the local translation. For repeaters the choice applies to the whole list.

= How do I check the shared value while editing? =

Expand **Preview from All languages** for simple fields. For images, galleries and other complex fields, follow **View the shared value in All languages**. It opens the same settings page in a new tab. Your original form keeps its language and unsaved edits.

= Do I need to change my theme? =

No. Keep using ACF calls such as `get_field( 'footer_disclaimer', 'options' )`. For a custom options page, use its original `post_id` without a language suffix.

= Can I keep one page shared or disable fallback? =

Yes. Use `bea.aofp.excluded_post_ids` to share a page across languages or `bea.aofp.get_default` to disable fallback. The [developer guide](https://github.com/BeAPI/acf-options-for-polylang/blob/master/docs/integration.md) covers these filters, Composer installation and reading shared values explicitly.

= How do I query translations with WPGraphQL? =

The plugin registers no GraphQL fields automatically. Follow the [WPGraphQL example](https://github.com/BeAPI/acf-options-for-polylang/blob/master/docs/integration.md#translated-options-with-wpgraphql) to expose only fields that visitors may read.

= How can I report a bug or contribute? =

See the [contribution guide](https://github.com/BeAPI/acf-options-for-polylang/blob/master/.github/CONTRIBUTING.md) for issue reports, testing and pull requests.

== Screenshots ==

1. Choose a language in the WordPress toolbar before editing an ACF options page.

== Changelog ==

= 2.1.0 =
* Choose how individual fields inherit shared values. Keep intentionally empty translations or restore shared values.
* Preview shared values in the editor and open complex fields in a separate tab.
* Keep the original editing language when another tab switches to All languages.
* Reduce database queries for field groups and repeaters on WordPress 6.4 and later.
* Fix fallback when ACF supplies a default value and prevent translated repeater rows from inheriting unrelated subfields.
* Respect excluded options pages and custom storage IDs. Fix numeric post ID handling on PHP 7.4.
* Update translations, documentation and tests for WordPress 7.2 and PHP 8.6.

= 2.0.0 =
* Requires WordPress 6.0 or later and PHP 7.4 or later.
* Choose a Polylang attribute such as the language slug for option keys. The locale remains the default.
* Read shared values explicitly with `bea_aofp_switch_to_untranslated()` and `bea_aofp_restore_current_lang()`.
* Control fallback by field with `bea.aofp.get_default_enable`.

= 1.1.12 =
* Fixed unexpected plugin deactivation when visiting a site on a multisite network.

See the [full changelog](https://github.com/BeAPI/acf-options-for-polylang/blob/master/CHANGELOG.md) for earlier releases.

== Upgrade Notice ==

= 2.1.0 =
Existing translations stay in place. No migration is required. Empty subfields in translated repeater rows now stay empty.

= 2.0.0 =
Check that your site runs WordPress 6.0 or later and PHP 7.4 or later before updating. Keep the default locale suffix to reuse existing translations.
