# ACF Options for Polylang

Translate ACF options pages with Polylang. Save shared settings once under **All languages**, then override individual fields for each language.

| I want to… | Start here |
| --- | --- |
| Edit site settings | [Install the plugin](docs/usage.md#installation) · [Translate a field](docs/usage.md#translate-a-field) · [Troubleshoot](docs/usage.md#troubleshooting) |
| Integrate a theme or plugin | [Read fields in PHP](docs/integration.md#read-fields) · [Configure fallback](docs/integration.md#configure-fallback) · [Use WPGraphQL](docs/integration.md#translated-options-with-wpgraphql) |
| Contribute | [Report a bug or submit a change](.github/CONTRIBUTING.md) · [Run the tests](TESTING.md) · [Check scenario coverage](tests/SCENARIOS.md) |

## Quick start

Requires WordPress 6.0+, PHP 7.4+, ACF PRO 5.6.0+ with an options page, and Polylang with languages configured.

1. Install and activate [ACF Options for Polylang](https://wordpress.org/plugins/acf-options-for-polylang/).
2. Select **All languages** in the WordPress toolbar and save a shared value on your options page.
3. Switch to a language, save a translation and check both versions on your site.

In 2.1.0, use **Automatic** for the usual fallback, keep a translation intentionally empty or remove it to follow **All languages**. [Compare the three modes](docs/usage.md#choose-how-a-field-inherits).

Existing ACF templates keep working. For example, `get_field( 'footer_disclaimer', 'options' )` reads the value for the current language.

[Support](https://wordpress.org/support/plugin/acf-options-for-polylang/) · [Changelog](CHANGELOG.md) · [GPLv2 or later](LICENSE.md) · Maintained by [Be API](https://beapi.fr/)
