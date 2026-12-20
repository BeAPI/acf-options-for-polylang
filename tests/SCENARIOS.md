# OpenSpec scenario coverage

**All 64 scenarios passed.** The F5 checks cover the editor, saved values and public reads. The legacy clearing checks still run separately.

The matrix follows the 64 scenarios in the [approved proposal](../openspec/changes/define-option-behavior/proposal.md). Each ID combines a requirement and the scenario position within it. Follow the scenario link for its acceptance criteria and the evidence links for the assertions. Several tests can support one scenario and one test can cover several scenarios.

| Capability | Scenarios | Passed | Failed |
| --- | ---: | ---: | ---: |
| Localized options | 20 | 20 | 0 |
| Fallback | 30 | 30 | 0 |
| Untranslated context | 4 | 4 | 0 |
| GraphQL | 10 | 10 | 0 |
| **Total** | **64** | **64** | **0** |

## Regression checks for F5

Run `npm run test:unit -- --filter Test_Inheritance` and `npm run test:e2e -- --grep F5` after starting wp-env. The WordPress tests submit the controls through ACF's save hooks. The browser tests use the options page and read the results through new frontend and anonymous GraphQL requests.

## Regression check for F4.2

On `master` at `61f7ea3`, an English row C with its own label and related post inherited the URL of shared row A at the same position. Both regression tests reproduce this on the test-only commit `5a9ff86`. One stores an empty URL using a locale suffix. The other omits the URL using a slug suffix.

After the fix, both URLs stay empty. The slug test also verifies that a missing or empty repeater still inherits the entire shared list. Run `npm run test:functional -- --filter repeater` after starting wp-env to check both cases. Run `npm run test:unit -- --filter test_group_inside_repeater` to check a group nested in a row with automatic fallback and an explicit local override.

## Verification scope

See [TESTING.md](../TESTING.md) for the commands. The local run used WordPress 7.2, PHP 8.6, ACF Pro 6.8.13.1 and Polylang Free 3.9.3. The REST and AJAX suite also ran on Polylang Pro 3.8.10. Three numeric ID checks ran separately on PHP 7.4.33. Bootstrap checks reproduce pre-existing storage and load or omit the plugin in isolated WP-CLI processes. They do not install historical releases. The GraphQL removal check exercises the retired query against current data.


## Localized options

| ID | Scenario | Result | Test evidence | What the check establishes |
| --- | --- | --- | --- | --- |
| L1.1 | [Incomplete installation](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-incomplete-installation) | Pass | [Bootstrap L15](cli/bootstrap.php#L15), [Requirements L57](Test_Requirements.php#L57) | Missing dependencies separately and together, old ACF, admin notices and preserved probe data. |
| L2.1 | [Switching languages in the WordPress toolbar](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-switching-languages-in-the-wordpress-toolbar) | Pass | [Playwright L41](e2e/options.spec.js#L41) | Save and reopen all three scopes, including toolbar selection and the scope notice. |
| L2.2 | [Two distinct pages](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-two-distinct-pages) | Pass | [ACF L138](functional/OptionsTest.php#L138) | Read both standard aliases and capture custom-page output from `the_field()`. |
| L2.3 | [Updating a shared value](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-updating-a-shared-value) | Pass | [Playwright L41](e2e/options.spec.js#L41), [ACF L163](functional/OptionsTest.php#L163) | Shared edits reach untranslated fields and leave saved titles intact. |
| L3.1 | [Exclusion by ID](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-exclusion-by-id) | Pass | [ACF L125](functional/OptionsTest.php#L125), [Admin L58](Test_Admin.php#L58) | Edit in both directions, keep the other page localized and suppress the notice. |
| L3.2 | [WordPress objects](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-wordpress-objects) | Pass | [ACF L402](functional/OptionsTest.php#L402), [ACF L465](functional/OptionsTest.php#L465) | Post IDs and objects, terms, users and comments keep their own metadata. |
| L3.3 | [Post IDs on PHP 7.4](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-post-ids-on-php-74) | Pass | [Main L163](Test_Main.php#L163) | PHP 7.4.33 preserves integer post IDs while suffixing the custom page. |
| L3.4 | [Page registered with a numeric ID](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-page-registered-with-a-numeric-id) | Pass | [Helpers L122](Test_Helpers.php#L122) | A numeric string matches a registered integer page ID. |
| L3.5 | [Legacy ID containing the option substring](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-legacy-id-containing-the-option-substring) | Pass | [Helpers L137](Test_Helpers.php#L137) | Legacy substring matching yields to exclusions. |
| L4.1 | [Existing keys](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-existing-keys) | Pass | [ACF L221](functional/OptionsTest.php#L221) | Reuse the locale suffix and resolve the existing field reference. |
| L4.2 | [Filter precedence](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-filter-precedence) | Pass | [ACF L324](functional/OptionsTest.php#L324) | Both slug keys round-trip independently while the shared key stays unsuffixed. |
| L4.3 | [Constant alone](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-constant-alone) | Pass | [Bootstrap L102](cli/bootstrap.php#L102), [Bootstrap L124](cli/bootstrap.php#L124) | The name constant controls reads and writes without a filter. |
| L5.1 | [First visit](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-first-visit) | Pass | [Bootstrap L71](cli/bootstrap.php#L71), [ACF L32](functional/OptionsTest.php#L32) | Reuse existing unsuffixed data without creating a local value or reference. |
| L5.2 | [Deactivation after an edit](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-deactivation-after-an-edit) | Pass | [Bootstrap L62](cli/bootstrap.php#L62), [Bootstrap L120](cli/bootstrap.php#L120) | Native ACF in a separate process reads the shared edit and the translation survives. |
| L6.1 | [Slug and storage suffix](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-slug-and-storage-suffix) | Pass | [HTTP L15](e2e/rest.spec.js#L15), [HTTP L28](e2e/rest.spec.js#L28) | Read standard and custom pages under both locale and slug suffixes. |
| L6.2 | [Missing translation](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-missing-translation) | Pass | [HTTP L28](e2e/rest.spec.js#L28) | Compare missing descriptions with fallback enabled and disabled. |
| L6.3 | [No language resolved](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-no-language-resolved) | Pass | [HTTP L15](e2e/rest.spec.js#L15) | Omitted and empty language parameters return shared values after English reads. |
| L6.4 | [Unknown slug accepted by the route](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-unknown-slug-accepted-by-the-route) | Pass | [HTTP L24](e2e/rest.spec.js#L24) | The permissive route resolves an unknown slug to French. |
| L6.5 | [Parameter rejected by the route](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-parameter-rejected-by-the-route) | Pass | [HTTP L35](e2e/rest.spec.js#L35) | Pro rejects the invalid posts parameter with HTTP 400 and `rest_invalid_param`. |
| L6.6 | [Request language and post language](../openspec/changes/define-option-behavior/specs/localized-options/spec.md#scenario-request-language-and-post-language) | Pass | [HTTP L35](e2e/rest.spec.js#L35) | Free returns both posts with one request language. Pro filters the collection. |

## Fallback

| ID | Scenario | Result | Test evidence | What the check establishes |
| --- | --- | --- | --- | --- |
| F1.1 | [Primary and shared languages are distinct](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-primary-and-shared-languages-are-distinct) | Pass | [ACF L163](functional/OptionsTest.php#L163) | Shared title, distinct primary title and local description remain independent. |
| F1.2 | [Deleting a translation](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-deleting-a-translation) | Pass | [ACF L231](functional/OptionsTest.php#L231) | Deleting the English title restores public fallback and preserves French. |
| F1.3 | [Field default](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-field-default) | Pass | [ACF L249](functional/OptionsTest.php#L249) | The shared boolean overrides the field default until the shared value is deleted. |
| F1.4 | [Missing field reference](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-missing-field-reference) | Pass | [ACF L200](functional/OptionsTest.php#L200) | The shared reference resolves an object by name without a local reference. |
| F2.1 | [Upgrade without intervention](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-upgrade-without-intervention) | Pass | [Bootstrap L75](cli/bootstrap.php#L75), [ACF L453](functional/OptionsTest.php#L453) | Read legacy text, gallery, false and zero and compare stored values and references. |
| F2.2 | [Clearing a field under existing behavior](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-clearing-a-field-under-existing-behavior) | Pass | [ACF L438](functional/OptionsTest.php#L438), [Playwright L69](e2e/options.spec.js#L69) | Clearing through ACF or the editor retains live inheritance. |
| F2.3 | [Scope of an explicit choice](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-scope-of-an-explicit-choice) | Pass | [Inheritance L63](Test_Inheritance.php#L63) | An empty English title affects neither the description nor the other page or language. |
| F2.4 | [Intentional clearing](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-intentional-clearing) | Pass | [Inheritance L63](Test_Inheritance.php#L63) | English stays empty after the shared title and gallery change. French inherits both. |
| F2.5 | [Saving untouched fields](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-saving-untouched-fields) | Pass | [Inheritance L105](Test_Inheritance.php#L105) | Only the phone is saved. The title and toggle still inherit after submission of empty text and zero. |
| F2.6 | [Explicit false and zero](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-explicit-false-and-zero) | Pass | [ACF L421](functional/OptionsTest.php#L421), [ACF L265](functional/OptionsTest.php#L265), [ACF L249](functional/OptionsTest.php#L249) | Numeric zero, text zero and false override nonempty shared values. |
| F2.7 | [Untouched toggle with a boolean default](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-untouched-toggle-with-a-boolean-default) | Pass | [Inheritance L286](Test_Inheritance.php#L286) | An untouched toggle with a boolean false default inherits true. Explicit false survives a return to Automatic. |
| F3.1 | [Field awaiting translation](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-field-awaiting-translation) | Pass | [ACF L231](functional/OptionsTest.php#L231), [Playwright L69](e2e/options.spec.js#L69) | The editor stays empty while the public page inherits the title. |
| F3.2 | [Global opt-out](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-global-opt-out) | Pass | [ACF L181](functional/OptionsTest.php#L181) | Disable fallback on two pages while preserving local descriptions. |
| F3.3 | [Page-specific opt-out](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-page-specific-opt-out) | Pass | [ACF L279](functional/OptionsTest.php#L279) | Only the unsuffixed target page loses fallback. |
| F3.4 | [ACF AJAX read](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-acf-ajax-read) | Pass | [HTTP L54](e2e/rest.spec.js#L54) | Separate admin AJAX requests check the fallback switch. |
| F4.1 | [No local rows](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-no-local-rows) | Pass | [ACF L73](functional/OptionsTest.php#L73) | Verify both rows in order and the related post IDs through the ACF loop. |
| F4.2 | [Partial translation](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-partial-translation) | Pass | [ACF L112](functional/OptionsTest.php#L112), [ACF L473](functional/OptionsTest.php#L473), [Main L494](Test_Main.php#L494), [Inheritance L229](Test_Inheritance.php#L229) | Empty URLs and notes inside nested groups stay local even when the shared row has content. |
| F4.3 | [Intentionally removing all rows](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-intentionally-removing-all-rows) | Pass | [Playwright L259](e2e/options.spec.js#L259) | Clear the final local row, reload, then return to the two shared rows. |
| F5.1 | [Returning after an explicit empty value](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-returning-after-an-explicit-empty-value) | Pass | [Playwright L190](e2e/options.spec.js#L190), [Inheritance L63](Test_Inheritance.php#L63) | Returning one field removes its value and reference. Other translations survive and later shared edits appear. |
| F5.2 | [Visible state](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-visible-state) | Pass | [Playwright L190](e2e/options.spec.js#L190) | Reopen the editor and distinguish an inherited title from an intentionally empty description. |
| F5.3 | [Empty value without a previous translation](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-empty-value-without-a-previous-translation) | Pass | [Playwright L190](e2e/options.spec.js#L190) | Save an intentional empty value for a previously untranslated title. The shared title survives. |
| F5.4 | [Canceling a return to the shared value](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-canceling-a-return-to-the-shared-value) | Pass | [Playwright L190](e2e/options.spec.js#L190) | Check the deletion warning, reload without saving and verify the translation survives. |
| F5.5 | [Fallback unavailable](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-fallback-unavailable) | Pass | [Inheritance L217](Test_Inheritance.php#L217), [Inheritance L163](Test_Inheritance.php#L163), [Playwright L190](e2e/options.spec.js#L190) | All languages and pages without fallback keep editable inputs without a choice. |
| F5.6 | [Shared value preview](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-shared-value-preview) | Pass | [Playwright L190](e2e/options.spec.js#L190), [Playwright L259](e2e/options.spec.js#L259), [Inheritance L132](Test_Inheritance.php#L132), [Inheritance L430](Test_Inheritance.php#L430) | Preview escaped text and booleans. Keep shared rows and gallery IDs out of the editor preview. Returning to shared values makes no local copy. |
| F5.7 | [No shared content](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-no-shared-content) | Pass | [Inheritance L132](Test_Inheritance.php#L132) | Show “No value in All languages” and the option to keep a local value. |
| F5.8 | [Local choice on a container](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-local-choice-on-a-container) | Pass | [Inheritance L347](Test_Inheritance.php#L347) | Compare automatic fallback, intentional clearing and restoration for groups, nested groups, grouped clones and flexible content. The prefixed clone stays independent of its source. |
| F5.9 | [Deletion warning before initialization](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-deletion-warning-before-initialization) | Pass | [Inheritance L327](Test_Inheritance.php#L327), [Playwright L308](e2e/options.spec.js#L308), [Playwright L329](e2e/options.spec.js#L329) | Verify hidden initial HTML, changes in both directions, a blocked script and an early removal choice while the script loads. |
| F5.10 | [Display labels for choices](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-display-labels-for-choices) | Pass | [Inheritance L455](Test_Inheritance.php#L455) | Render radio and select labels in order, including grouped and zero keys. Hide unrecognized keys. |
| F5.11 | [Open shared settings without losing edits](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-open-shared-settings-without-losing-edits) | Pass | [Playwright L352](e2e/options.spec.js#L352), [Inheritance L483](Test_Inheritance.php#L483), [Inheritance L519](Test_Inheritance.php#L519), [Inheritance L200](Test_Inheritance.php#L200) | Open the same page in a new tab, keep unsaved text, preserve submenu parameters and skip shared reads for unsupported types. |
| F5.12 | [Preserve the original language across tabs](../openspec/changes/define-option-behavior/specs/option-fallback/spec.md#scenario-preserve-the-original-language-across-tabs) | Pass | [Playwright L373](e2e/options.spec.js#L373), [Inheritance L531](Test_Inheritance.php#L531) | Open an implicit English editor and a shared tab. Verify the AJAX language on the server, save the translation and its choice, reload both values and retain unrelated query parameters. |

## Untranslated context

| ID | Scenario | Result | Test evidence | What the check establishes |
| --- | --- | --- | --- | --- |
| C1.1 | [Cached reads in one request](../openspec/changes/define-option-behavior/specs/untranslated-context/spec.md#scenario-cached-reads-in-one-request) | Pass | [ACF L52](functional/OptionsTest.php#L52) | Cached reads with automatic fallback disabled restore the local title. |
| C1.2 | [Missing shared value](../openspec/changes/define-option-behavior/specs/untranslated-context/spec.md#scenario-missing-shared-value) | Pass | [ACF L52](functional/OptionsTest.php#L52) | A local-only description stays unavailable in the shared context. |
| C2.1 | [Two consecutive switches](../openspec/changes/define-option-behavior/specs/untranslated-context/spec.md#scenario-two-consecutive-switches) | Pass | [ACF L346](functional/OptionsTest.php#L346) | Check the label and related post after each switch and restore. |
| C2.2 | [Extra restore](../openspec/changes/define-option-behavior/specs/untranslated-context/spec.md#scenario-extra-restore) | Pass | [ACF L346](functional/OptionsTest.php#L346) | An extra restore leaves the local row and relationship intact. |

## GraphQL

| ID | Scenario | Result | Test evidence | What the check establishes |
| --- | --- | --- | --- | --- |
| G1.1 | [Plugin and WPGraphQL alone](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-plugin-and-wpgraphql-alone) | Pass | [Schema L9](cli/graphql.php#L9) | No group or example fields on the development site. |
| G1.2 | [Example enabled on the test site](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-example-enabled-on-the-test-site) | Pass | [Schema L13](cli/graphql.php#L13), [Schema L31](cli/graphql.php#L31) | Check the public field names, types and disallowed fields on the test site. |
| G1.3 | [Removal of automatic integration](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-removal-of-automatic-integration) | Pass | [Playwright L111](e2e/options.spec.js#L111) | The old group query fails validation while the localized ACF title survives. |
| G2.1 | [Independent aliases](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-independent-aliases) | Pass | [Playwright L124](e2e/options.spec.js#L124), [Schema L56](cli/graphql.php#L56) | Check repeated aliases, shared fallback and restoration of the initial language. |
| G2.2 | [Missing or null language](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-missing-or-null-language) | Pass | [Playwright L177](e2e/options.spec.js#L177) | Both omitted and null arguments produce validation errors. |
| G2.3 | [Unknown slug](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-unknown-slug) | Pass | [Schema L38](cli/graphql.php#L38), [Playwright L124](e2e/options.spec.js#L124) | Reject unknown slugs without reading ACF or switching language. |
| G2.4 | [Read failure](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-read-failure) | Pass | [Schema L56](cli/graphql.php#L56) | Restore the unset language after a forced exception during an ACF read. |
| G2.5 | [Strict types](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-strict-types) | Pass | [Playwright L156](e2e/options.spec.js#L156), [Schema L56](cli/graphql.php#L56) | Keep false and text zero, return null for an unexpected array. |
| G2.6 | [Clearing a field under existing behavior](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-clearing-a-field-under-existing-behavior) | Pass | [Playwright L124](e2e/options.spec.js#L124) | GraphQL and the public site use the same shared description after clearing. |
| G2.7 | [Intentionally empty text under the proposed F2 behavior](../openspec/changes/define-option-behavior/specs/graphql-options/spec.md#scenario-intentionally-empty-text-under-the-proposed-f2-behavior) | Pass | [Playwright L190](e2e/options.spec.js#L190) | The site and GraphQL both return empty English text. French still inherits the shared description. |
