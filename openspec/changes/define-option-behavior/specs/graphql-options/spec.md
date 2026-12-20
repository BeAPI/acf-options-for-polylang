## ADDED Requirements

### Requirement: G1 — No automatic GraphQL fields
The plugin SHALL leave the WPGraphQL schema unchanged. The site controls publication. The optional example SHALL restrict anonymous reads to explicitly listed fields and exclude passwords and other secrets.

#### Scenario: Plugin and WPGraphQL alone
- **WHEN** a site activates WPGraphQL and the plugin with an ACF group named `themeSettings` and no site-specific integration
- **THEN** the plugin creates neither `themeSettings` nor `publicSiteTitle`, even if the group has a GraphQL name.

#### Scenario: Example enabled on the test site
- **WHEN** the site loads `tests/mu-plugins/public-options.php` with its original field list
- **THEN** the example adds only `publicSiteTitle` and `publicSiteDescription` as String fields and `publicFeatureEnabled` as a Boolean field on RootQuery. It publishes no groups, email addresses or passwords.

#### Scenario: Removal of automatic integration
- **WHEN** a site that used the automatic group from PR #103 upgrades to a version without that integration and no other provider registers the group
- **THEN** a query for `themeSettings` fails schema validation and ACF can still read the translations.

### Requirement: G2 — Resolution in the optional example
The site example SHALL require a Polylang slug, read only the requested field from `theme-general-settings` under public read rules F1 through F3 and restore the previous language after each read.

#### Scenario: Independent aliases
- **WHEN** one query reads `publicSiteTitle` with `language` set to `FR`, then `en`, then `fr`, with “FR title” in French, no English translation and “Welcome” shared
- **THEN** the responses are “FR title”, “Welcome” and “FR title”, and the original language is restored.

#### Scenario: Missing or null language
- **WHEN** a query omits `language` or passes null
- **THEN** GraphQL validation rejects the query because the argument has type `String!`.

#### Scenario: Unknown slug
- **WHEN** a query supplies an unknown slug while a shared value is available
- **THEN** the field returns null without reading the shared value or changing the current language.

#### Scenario: Read failure
- **WHEN** ACF throws an exception after the language switch
- **THEN** the resolver restores the previous language, including the case where no language was selected.

#### Scenario: Strict types
- **WHEN** the title is the text `"0"`, the feature is false and ACF unexpectedly returns an array for the description
- **THEN** the fields return `"0"`, `false` and `null` respectively.

#### Scenario: Clearing a field under existing behavior
- **WHEN** the English description is cleared without an F5 choice and the shared value is “Welcome”
- **THEN** `publicSiteDescription(language: "en")` and the English site both return “Welcome”.

#### Scenario: Intentionally empty text under the proposed F2 behavior
- **WHEN** the English description is cleared after selecting “Keep this language’s value, even if empty” and the shared value is “Welcome”
- **THEN** `publicSiteDescription(language: "en")` returns an empty string, matching the English site, while a language without a translation receives “Welcome”.
