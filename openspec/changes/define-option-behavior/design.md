## Context

This review uses `master` at `f7bed6f`. User documentation defines the public behavior. The implementation provides evidence for undocumented cases. Existing tests alone cannot settle product decisions.

| Capability | Repository sources | Findings and limits |
| --- | --- | --- |
| L | README sections on behavior, exclusions and suffixes, the FAQ in `readme.txt`, and `classes/requirements.php`, `classes/admin.php` and `classes/helpers.php` | The FAQ says existing values become unavailable. The code reads compatible unsuffixed keys without migration. L3 also preserves the legacy behavior of `Helpers::is_option_page` for IDs containing `option`. |
| F | README section on default values, CHANGELOG entries on `default_value` and AJAX, `Main::get_default_value` and `Main::get_default_reference` | Empty text and some stored lists trigger fallback. F2 preserves this behavior until an explicit choice is saved. An ACF reference identifies the field but cannot establish whether an editor entered a local value. |
| C | README section on untranslated reads, `functions.php` and `classes/main.php` | The API documents reads. Writes during a context switch are outside the contract. |
| G | README section on WPGraphQL, `readme.txt`, plugin initialization and `tests/mu-plugins/public-options.php` | PR #110 removed automatic registration. Sites choose public fields and must exclude secrets. The plugin cannot enforce third-party field lists. |

## Changes on master

- **#108** fixes confusion between post IDs and options pages on PHP 7.4. At the baseline, `tests/Test_Main.php:195` checks that integers stay intact and `tests/Test_Helpers.php:138` checks detection of a registered numeric string. The second test covers detection only.
- **#109** replaces the dedicated Compose setup with wp-env. See [TESTING.md](../../../TESTING.md) for PHPUnit and Playwright instructions. Read behavior is unchanged.
- **#110** uses `.wp-env.json` to load the GraphQL example only on the tests site. Check G1 on the development site without the example as well. G2 covers only the example. Its resolver delegates to ACF, so it honors the F2 choice.
- These changes preserve fallback, shared reads and the current editor form. F5 adds the controls described below.

## Goals / Non-Goals

Define what editors and readers observe. SQL queries, hook counts and caching strategies are implementation details. The contract adds no REST endpoints and promises no automatic migration when the language attribute changes.

## Decisions

The shared value belongs to the same field on the unsuffixed page ID. The primary language keeps its own translation. When a translation is missing and fallback is disabled, ACF retains its native behavior, including any field default.

| English field state | Shared value | English read | After the shared value changes to B |
| --- | --- | --- | --- |
| Missing | A | A | B |
| Legacy empty value or ordinary clearing | A | A | B |
| Intentionally empty after customization | A | Empty string | Empty string |
| Translated | A | Hello | Hello |

## Risks / Trade-offs

ACF can return the same result for a missing field and a cleared field. The editor’s choice must be captured at save time. The plugin stores customized field keys separately from the native ACF options. Sites that used PR #103 should inventory previous queries and potentially exposed values and rotate any exposed credentials.

## Test review at f7bed6f

Line numbers and findings refer to the suite before the corrections. See [TESTING.md](../../../TESTING.md) for current checks.

| Location | Finding | Behavior to verify |
| --- | --- | --- |
| `tests/Test_Main.php:165–176` | Any string or null could pass without finding the field reference. | F1. Prepare a shared relationship and check the object for post 42. |
| `tests/Test_Main.php:442–461` | The test passed the unsuffixed `options` ID directly, bypassing the French translation. | F1 and F2. Compare missing and empty entries on a localized page. |
| `tests/Test_Main.php:548–602` | Depending on the test, any different array, null, a string or an empty result could pass. | F2 and F4. Verify IDs and ordering against populated shared data. |
| `tests/Test_Helpers.php:36–46` | The same call accepted two incompatible results. | L4. Set the language explicitly and assert one exact key. |
| `tests/functional/OptionsTest.php:79` and `tests/e2e/options.spec.js:60,110` | These tests protect legacy fallback after clearing. Keep that coverage. | Add separate cases for explicit customization on the site and in GraphQL. |
| `tests/e2e/options.spec.js:102–159` | The suite checked rejection of `themeSettings`, aliases, unknown slugs and false values. Explicit aliases alone cannot prove language restoration. | Check the schema without the example, missing arguments, unexpected types and restoration after exceptions. |

Retain the functional checks for false versus missing values, deletion via `delete_field()` and nested restoration. This focused review did not measure the suite’s pass rate.

## Backward compatibility

A stored empty string cannot establish the editor’s intent. Preserve existing output until the first explicit choice is saved for that field, page and language. Do not migrate data automatically. Preserve stored false and zero values.

## Editing translations with F5

- **Automatic** shows which value is currently in use, either “All languages” or “this translation”. Clearing translated text restores fallback. An untouched empty input or default toggle does not create a missing translation.
- **Keep this language’s value, even if empty** lets an editor intentionally clear a field. For a repeater, the choice applies to the entire list.
- **Remove translation and follow All languages** lets editors review the shared value separately. Saving deletes the translation and its ACF reference, clears customization and returns the field to automatic inheritance. Leaving without saving changes nothing.

Inline previews are limited to text, textarea, number, email, URL, true/false, select and radio fields. Boolean values display as Yes or No. Select and radio fields display their labels, including grouped choices. Missing labels and unsupported types use a link to the same options page in All languages. The link opens in a new tab so the original form stays open. Unsupported types skip the shared ACF read for the preview. Polylang remembers the admin language per user across tabs. ACF submits the form to the current URL. On the initial GET of a localized page with inheritance controls and no language parameter, make the resolved language slug explicit in the URL before showing the form. Preserve the existing query parameters. Pass the slug to ACF for AJAX independently of the storage suffix. Leave explicit language URLs, shared pages and POST requests untouched.

A local choice covers the child fields loaded by a group, grouped clone or flexible content layout. A prefixed clone and its source have independent choices. Automatic mode keeps the existing rules, including the prohibition on matching repeater rows by position.

ACF submits an unchecked toggle as `"0"`. A boolean false default and a numeric zero default have the same meaning for an untouched toggle. An existing local false remains a translation. The deletion warning starts hidden in the HTML and appears only when the editor selects removal.

The controls appear on localized options pages with fallback enabled. Every choice is tied to the page, language and field. A non-autoloaded WordPress option stores only customized field keys for each localized storage ID. Removing the last customization removes the option. There is no migration. ACF's `delete_field()` also clears customization. Switching the language attribute continues to select a separate set of storage keys.

## REST language selection (L6)

The [Polylang Pro documentation](https://polylang.pro/documentation/support/developers/rest-api/) defines `lang` for posts and terms. L6 covers option reads in the context Polylang resolves for each request. The route controls filtering of the posts collection. The [HTTP checks on both editions](rest-verification.md) confirmed this behavior. The wp-env configuration uses Polylang Free.

At the baseline, `tests/Test_Main.php:136` defined `REST_API` itself and invoked an internal method. During actual HTTP reads WordPress defined `REST_REQUEST` and left `REST_API` undefined. In `classes/main.php`, `Main::set_current_site_lang()` follows Polylang when available and `REST_API` is undefined. Otherwise it returns the WordPress locale. It does not parse `lang` directly. Substituting the constant could force the WordPress locale and override the requested language.
