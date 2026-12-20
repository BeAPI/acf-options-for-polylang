## ADDED Requirements

### Requirement: F1 — Read precedence
For each public field the plugin SHALL use the applicable translation first, then the shared value, then native ACF behavior. It SHALL read inherited values without saving local copies.

#### Scenario: Primary and shared languages are distinct
- **WHEN** French is the primary language and has “FR title”, the shared title is “Welcome” and English has only the subtitle “News”
- **THEN** the English page shows “Welcome” and “News”. A change to the shared title appears on the next English request.

#### Scenario: Deleting a translation
- **WHEN** an integration deletes the English title “Hello” via `delete_field()` while the French title is “FR title” and the shared title is “Welcome”
- **THEN** English displays “Welcome” again and French retains “FR title”.

#### Scenario: Field default
- **WHEN** an ACF boolean defaults to false, is true in All languages and is missing in English
- **THEN** English receives true. After deletion of the shared value, a fresh read returns false.

#### Scenario: Missing field reference
- **WHEN** only the shared reference `field_links` exists for an untranslated relationship to post 42 configured to return objects
- **THEN** reading the field by name returns the object for post 42 in the configured ACF format.

### Requirement: F2 — Empty values and explicit choices
The plugin SHALL preserve existing fallback rules until an editor saves an explicit choice for the field and language. Only a saved “Keep this language’s value, even if empty” choice under F5 preserves an intentionally empty value.

#### Scenario: Upgrade without intervention
- **WHEN** before an upgrade the empty English title and gallery inherit shared values while the boolean false and the text `"0"` are local
- **THEN** the upgrade preserves all four results without rewriting options or automatically recording explicit choices.

#### Scenario: Clearing a field under existing behavior
- **WHEN** fallback is enabled and an editor clears an English title or an integration calls `update_field()` with an empty string, without an explicit F5 choice
- **THEN** the English site displays the shared title and follows subsequent changes to it.

#### Scenario: Scope of an explicit choice
- **WHEN** only the English title is set to “Keep this language’s value, even if empty” with empty text
- **THEN** the empty French title and English description continue to inherit shared values in the absence of an explicit choice.

#### Scenario: Intentional clearing
- **WHEN** an editor selects “Keep this language’s value, even if empty” for the English title and gallery, clears both and saves, then the shared values change to “Home” and images 12 and 15
- **THEN** English retains an empty title and gallery while a language without local entries inherits the new values.

#### Scenario: Saving untouched fields
- **WHEN** an editor changes only the English phone number in the F5 form and saves a previously untranslated title and an untouched toggle alongside it
- **THEN** the title and toggle keep inheriting shared values even if the form submitted an empty string and zero.

#### Scenario: Explicit false and zero
- **WHEN** English stores false, the number 0 and the text `"0"` against the shared values true, 7 and “Home”
- **THEN** the English site returns false, 0 and `"0"` respectively.

#### Scenario: Untouched toggle with a boolean default
- **WHEN** a true/false field defaults to boolean false, the shared value is on and saving another field submits `"0"` for the untouched English toggle in Automatic mode
- **THEN** English keeps inheriting the shared value without a local value or reference. An explicitly saved local false stays off, including after switching back to Automatic.

### Requirement: F3 — Editing and filters
The plugin SHALL disable automatic fallback in the standard translation form and allow sites to disable public fallback.

#### Scenario: Field awaiting translation
- **WHEN** an editor opens the English title with no translation or ACF default and a shared value of “Home”
- **THEN** the input is empty even though the public site shows “Home”.

#### Scenario: Global opt-out
- **WHEN** `bea.aofp.get_default` returns false globally and two pages have only shared titles with no ACF defaults
- **THEN** neither shared title appears in English and existing translations remain available.

#### Scenario: Page-specific opt-out
- **WHEN** `bea.aofp.get_default` returns false only for the unsuffixed ID `theme-general-settings` on a fresh English read
- **THEN** only that page loses fallback. The `options` page retains its shared title.

#### Scenario: ACF AJAX read
- **WHEN** an ACF AJAX request reads a missing English title whose shared value is “Home”
- **THEN** it receives “Home” by default. If `bea.aofp.get_default_enable` returns false for that field, a new request no longer receives the shared title.

### Requirement: F4 — Repeaters
For an explicitly customized repeater the plugin SHALL use a single set of rows without implicitly merging rows by position.

#### Scenario: No local rows
- **WHEN** the English repeater has never been translated and the shared repeater contains links A and B to posts 12 and 15
- **THEN** `have_rows()` and `get_sub_field()` return A → 12 followed by B → 15.

#### Scenario: Partial translation
- **WHEN** English contains only C → 18 with an empty note and the first shared row has the note “Global”
- **THEN** only C → 18 appears and its note remains empty.

#### Scenario: Intentionally removing all rows
- **WHEN** an editor selects “Keep this language’s value, even if empty” for the repeater, removes the last English row and saves while two shared rows exist
- **THEN** the English repeater remains empty after reloading.

### Requirement: F5 — Returning to shared values
When fallback is enabled the plugin SHALL offer “Remove translation and follow All languages” and “Keep this language’s value, even if empty” for each translatable field. Opening or saving a page without changing this choice SHALL preserve legacy behavior. Each choice applies to the current language and covers the entire repeater where applicable.

#### Scenario: Returning after an explicit empty value
- **WHEN** the English title is intentionally empty, the English subtitle is “News” and the editor selects “Remove translation and follow All languages” for the title and saves
- **THEN** English follows the shared title and future changes to it, the subtitle stays “News” and French remains unchanged.

#### Scenario: Visible state
- **WHEN** the editor reopens a page with an inherited title and an intentionally empty description
- **THEN** the editor can distinguish the two states without visiting the public site.

#### Scenario: Empty value without a previous translation
- **WHEN** the English title inherits “Welcome” and the editor selects “Keep this language’s value, even if empty” and saves without entering text
- **THEN** the English title is intentionally empty and the shared title remains unchanged.

#### Scenario: Canceling a return to the shared value
- **WHEN** the English title is “Hello” and the editor selects “Remove translation and follow All languages”
- **THEN** a warning explains that saving will delete the translation. Leaving without saving preserves “Hello”.

#### Scenario: Fallback unavailable
- **WHEN** the page filter disables fallback or the editor is editing All languages
- **THEN** the field remains directly editable and no inheritance choice appears.

#### Scenario: Shared value preview
- **WHEN** “Remove translation and follow All languages” is selected for a shared title of “Welcome” and a shared repeater containing two links
- **THEN** the editor sees “Welcome” as read-only text. The repeater shows “Preview unavailable for this field type.” and a link to All languages. No row content or IDs appear in the preview area. Saving copies neither the title nor the rows into the translation.

#### Scenario: No shared content
- **WHEN** a field with inline preview support inherits but has neither a shared value nor an ACF default
- **THEN** the preview indicates that the shared value is missing and the editor can still select “Keep this language’s value, even if empty”.

#### Scenario: Local choice on a container
- **WHEN** a group, grouped clone or flexible content field has a shared child note, and the editor saves an empty English note with “Keep this language’s value, even if empty” on the container
- **THEN** the note stays empty. Automatic mode retains its existing fallback rules. Removing the translation restores the shared note. The original field of a prefixed clone remains independent.

#### Scenario: Deletion warning before initialization
- **WHEN** the editor opens a field in Automatic mode or with an explicit local value
- **THEN** the deletion warning is hidden from the first render, even if the script fails to load. With the controls active, selecting removal shows the warning and changing back hides it without saving. If removal was selected before the script loaded, initialization shows the warning and opens the shared preview when available.

#### Scenario: Display labels for choices
- **WHEN** a shared select or radio field stores a choice key, including zero, or a multiple select stores an ordered list of keys
- **THEN** the preview shows the corresponding labels in selection order. If a label cannot be resolved, the editor sees the unavailable message and link instead of any stored keys.

#### Scenario: Open shared settings without losing edits
- **WHEN** the editor has unsaved local edits and follows “View the shared value in All languages.” for an image, gallery, file, relationship, post object, taxonomy, user, repeater, group, clone, flexible content, password or another unsupported field
- **THEN** the same options page opens in All languages in a new tab. The original form keeps its language, edits and inheritance controls. The plugin does not fetch the shared value for an inline preview of these field types.

#### Scenario: Preserve the original language across tabs
- **GIVEN** an editor opens a localized options page without a language parameter and Polylang resolves the language from the editor’s preference
- **WHEN** the editor opens the shared value in All languages and then triggers ACF AJAX requests and saves the original form
- **THEN** the requests and save use the original language. The translated value and inheritance choice survive a reload, the shared value stays unchanged and the original page keeps its other query parameters.
