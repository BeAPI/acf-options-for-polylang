# L6 — HTTP verification on master at f7bed6f

Two local installations used separate tables with WordPress 7.2, PHP 8.6.0, MariaDB 11.4 and ACF Pro 6.8.2. Polylang Free 3.9.3 and Polylang Pro 3.8.10 each passed 14 HTTP checks. These results apply to the tested versions. This initial verification used a locally cached ACF Pro release. The repository’s wp-env matrix targets 6.8.13.1.

## Reproducing the initial checks

1. Activate one edition of Polylang per installation alongside ACF Pro, this plugin and the test setup in `tests/mu-plugins/setup-polylang.php`. Set French as the primary language and add English.
2. On both `options` and `theme-general-settings`, populate `site_title` and its ACF references with distinct values for each suffix. Use Common without a suffix, FR and EN for locales, and FRslug and ENslug for slugs. For the description on the custom page, set only the shared value Shared.
3. On disposable installations only, register a GET route at `/probe/v1/read` that accepts any `lang` and a REST field named `probe` on posts using the same callback. Read `pll_current_language()`, `acf_get_setting('current_language')`, `acf_get_valid_post_id('theme-general-settings')` and the three values via `get_field()`. Leave language selection to Polylang.
4. Send a fresh anonymous HTTP request for each variation of `/?rest_route=/probe/v1/read&lang=en`. For the two slug tests, return `slug` from `bea.aofp.lang_attribute`. For the strict read, return false from `bea.aofp.get_default`.
5. Keep the original post without a language and publish one French and one English post. Query `/?rest_route=/wp/v2/posts&_fields=id,title,probe,lang` with the four variations below.

## Test route

Both editions returned HTTP 200 for every row and the same title for both page IDs.

| Parameter and setting | Current language | Title | Description |
| --- | --- | --- | --- |
| Omitted | None | Common | Shared |
| lang=fr | fr | FR | Shared |
| lang=en | en | EN | Shared |
| lang=zz | fr | FR | Shared |
| lang= | None | Common | Shared |
| lang=en, fallback disabled | en | EN | Empty string |
| lang=fr, slug suffix | fr | FRslug | Shared |
| lang=en, slug suffix | en | ENslug | Shared |
| lang=EN | en | EN | Shared |
| Omitted after EN | None | Common | Shared |

## Posts collection

| Parameter | Free 3.9.3 | Pro 3.8.10 |
| --- | --- | --- |
| Omitted | 3 posts, option Common | 3 posts, option Common |
| lang=fr | 3 posts, option FR | 1 French post, option FR |
| lang=en | 3 posts, option EN | 1 English post, option EN |
| lang=zz | 3 posts, option FR | HTTP 400, `rest_invalid_param` |

The [Polylang Pro documentation](https://polylang.pro/documentation/support/developers/rest-api/) describes filtering posts and terms. Reading options in the request language also worked with the tested Free edition. These observations cover anonymous GET requests only. Writes, authentication and nested internal requests were outside the scope of this check.

See [TESTING.md](../../../TESTING.md) for the automated suite, which uses dedicated test keys and a separate route.
