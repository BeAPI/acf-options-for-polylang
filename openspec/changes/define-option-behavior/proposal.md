## Why

A passing test may accept an incorrect value or enforce an outdated rule. The four capabilities below form the approved basis for the plugin’s behavior. Their 15 requirements and 63 scenarios describe the intended behavior. Details inferred from code remain subject to review. The baseline is `master` at `f7bed6f`, including PRs #108, #109 and #110.

## What Changes

| Capability | Expected behavior | Review status |
| --- | --- | --- |
| [L — Localized options](specs/localized-options/spec.md) | Every language, including the primary language, has its own entries. Excluded pages remain shared. | Approved, including [L6 HTTP verification](rest-verification.md) |
| [F — Fallback](specs/option-fallback/spec.md) | Legacy empty values inherit when fallback is enabled. “Keep this language’s value, even if empty” allows intentionally empty values. | Approved per field or entire repeater |
| [C — Shared context](specs/untranslated-context/spec.md) | A theme can temporarily read shared values and return to the original language, including after nested switches. | Approved |
| [G — WPGraphQL](specs/graphql-options/spec.md) | The plugin publishes no fields. Sites may explicitly list public fields and must exclude secrets. | Visibility and parity with public reads approved |

F5 describes an optional editor control. “Remove translation and follow All languages” shows a read-only preview for supported fields and a link to the shared settings for other types. Switching back to this mode deletes the translation only when the editor saves. “Keep this language’s value, even if empty” lets the editor preserve an intentionally empty value.

**Backward compatibility.** With unchanged settings and data, upgrades preserve existing output and storage keys. F5 is optional. Existing forms and ACF calls retain their behavior without an explicit choice. The automatic GraphQL fields have already been removed from master. Sites that used PR #103 need to update their queries.

## Capabilities

### New Capabilities

- `localized-options` covers scope, editing and identifiers.
- `option-fallback` defines public reads and inheritance.
- `untranslated-context` covers nested shared reads.
- `graphql-options` defines visibility and language selection in the optional WPGraphQL example.

### Modified Capabilities

The repository had no previous OpenSpec specifications.

## Impact

See the [design and test review](design.md), [task list](tasks.md) and [testing guide](../../../TESTING.md). Distribution archives exclude OpenSpec files. The changes affect documentation, tests and test configuration only. Production behavior remains unchanged.
