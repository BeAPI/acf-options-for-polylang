## ADDED Requirements

### Requirement: L1 — Dependencies
The plugin SHALL notify administrators of missing or unsupported dependencies and suspend localization.

#### Scenario: Incomplete installation
- **WHEN** ACF is missing or older than 5.6.0, or Polylang is missing at startup
- **THEN** the administrator sees which dependency needs attention and the plugin leaves stored options unchanged.

### Requirement: L2 — Editing by language
The plugin SHALL identify the scope of each save and keep values separate by page ID, field and language, including the primary language.

#### Scenario: Switching languages in the WordPress toolbar
- **WHEN** an editor saves “Shared” under All languages, “FR title” in French (the primary language) and “Hello” in English for the same title, then reopens each screen
- **THEN** each screen shows its own value, names the language or warns about the shared scope, and points to the language switcher.

#### Scenario: Two distinct pages
- **WHEN** the French title is “Shop” on `options` and “Contact” on the registered page `theme-general-settings`
- **THEN** `get_field()` returns “Shop” for both `option` and `options`, and `the_field()` displays “Contact” for the second page using the same field name.

#### Scenario: Updating a shared value
- **WHEN** the shared title changes to “New” after an editor saves “Hello” in English
- **THEN** the English site keeps “Hello” and a language without a translation displays “New”.

### Requirement: L3 — Scope
The plugin SHALL recognize registered ACF options pages and legacy IDs containing `option`, with explicit exclusions taking precedence.

#### Scenario: Exclusion by ID
- **WHEN** `bea.aofp.excluded_post_ids` includes `custom_options_page_post_id` and an editor enters “Paris” on that page in French
- **THEN** English reads “Paris”, an English edit appears in French, no translation notice appears and other pages remain localized.

#### Scenario: WordPress objects
- **WHEN** a post supplied as ID 123 or as an object, a term, a user or a comment has a field with the same name as an option
- **THEN** ACF keeps the object’s own value in every language, even when the shared option has a value.

#### Scenario: Post IDs on PHP 7.4
- **WHEN** English is active with locale `en_US` and the site registers the options page `theme-general-settings`
- **THEN** the page ID becomes `theme-general-settings_en_US` and the post retains integer ID 123 whether supplied as an integer or an object.

#### Scenario: Page registered with a numeric ID
- **WHEN** ACF registers a page with integer `post_id` 987654 and the page check receives the string `"987654"`
- **THEN** the check recognizes the registered page while an integer post ID remains outside the scope of localization.

#### Scenario: Legacy ID containing the option substring
- **WHEN** ACF uses `adoption_records` as a storage ID without registering a page
- **THEN** the legacy check recognizes the ID because it contains `option`. Adding the ID to `bea.aofp.excluded_post_ids` disables that match.

### Requirement: L4 — Language identifiers
The plugin SHALL use the Polylang locale by default, apply the `BEA_ACF_OPTIONS_FOR_POLYLANG_LANG_ATTRIBUTE` constant if configured and give the `bea.aofp.lang_attribute` filter final precedence.

#### Scenario: Existing keys
- **WHEN** a French option saved with the default settings is read using an ID that already ends in `_fr_FR`
- **THEN** the value and its ACF field reference use the same ID with a single suffix.

#### Scenario: Filter precedence
- **WHEN** the constant is `locale` and the filter returns `slug` on a new installation
- **THEN** French reads and writes use `_fr`, English uses `_en` and All languages uses no suffix.

#### Scenario: Constant alone
- **WHEN** the constant selects `name`, no filter overrides it and the Polylang display name is `French`
- **THEN** the custom page uses `_French` for both reads and writes.

### Requirement: L5 — Data continuity on activation
The plugin SHALL reuse a compatible unsuffixed ACF value as the shared value without creating a local copy.

#### Scenario: First visit
- **WHEN** the title “Before” was stored under the same ACF key before activation and an editor opens All languages and then English without saving
- **THEN** All languages shows “Before”, the English site inherits it and no English translation is created.

#### Scenario: Deactivation after an edit
- **WHEN** the shared title changes from “Before” to “After”, the English title becomes “Hello” and the plugin is deactivated
- **THEN** ACF reads “After” from the original key and the separate translation “Hello” remains in storage.

### Requirement: L6 — Language selection for REST reads
The plugin SHALL read options in the language context Polylang resolves for the REST request, respecting fallback rules and exclusions. Requests use a language slug in `lang`. The plugin adds no routes or fields and does not filter posts.

#### Scenario: Slug and storage suffix
- **WHEN** a route reads a title through `get_field()` with `?lang=en` on a site supporting French and English
- **THEN** both `options` and the custom page use the English translation under `_en_US` by default or `_en` when configured to use slugs.

#### Scenario: Missing translation
- **WHEN** the English description is missing and its shared value is “Shared”
- **THEN** the read returns “Shared” with fallback enabled and the native ACF result when the filter disables fallback.

#### Scenario: No language resolved
- **WHEN** after an English request, a new request without `lang` or with `lang=` leaves Polylang without a current language
- **THEN** the read uses unsuffixed shared values even when French is the primary language.

#### Scenario: Unknown slug accepted by the route
- **WHEN** the route allows Polylang to resolve `lang=zz` to French as the primary language
- **THEN** the read uses the French translation even when the shared value differs, without using `zz` as a suffix.

#### Scenario: Parameter rejected by the route
- **WHEN** the Polylang Pro posts route rejects `lang=zz` with HTTP 400 and `rest_invalid_param`
- **THEN** the plugin preserves the error and returns no substitute option data.

#### Scenario: Request language and post language
- **WHEN** a site-defined REST field on the posts collection reads an option with `lang=en` and Polylang selects English
- **THEN** every returned post receives the same English option, even when the collection includes French posts.
