## ADDED Requirements

### Requirement: C1 — Explicit shared reads
The plugin SHALL allow shared reads independently of automatic fallback without changing the site language.

#### Scenario: Cached reads in one request
- **WHEN** the English title “Hello” has already been read, fallback is disabled and the theme wraps another title read in `bea_aofp_switch_to_untranslated()` and `bea_aofp_restore_current_lang()`
- **THEN** the wrapped read returns “Shared”, the next read returns “Hello” without a manual cache reset and Polylang stays in English.

#### Scenario: Missing shared value
- **WHEN** only the English translation exists, the field has no default and the theme opens the shared context
- **THEN** the shared read returns an empty value.

### Requirement: C2 — Nested contexts
The plugin SHALL restore one level per call, including for subfields and relationships.

#### Scenario: Two consecutive switches
- **WHEN** a repeater on `theme-general-settings` contains A → 12 in All languages and B → 15 in English, and the theme opens two shared contexts and restores them one at a time
- **THEN** complete reads after each operation return A → 12, A → 12, A → 12 and finally B → 15, including the label and related object.

#### Scenario: Extra restore
- **WHEN** the theme calls restore in English without a preceding switch
- **THEN** the read still returns B → 15 without an error.
