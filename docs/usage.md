# Using ACF Options for Polylang

[Overview](../README.md) · [Developer guide](integration.md) · [Support forum](https://wordpress.org/support/plugin/acf-options-for-polylang/)

## Installation

1. On WordPress 6.0+ with PHP 7.4+, activate [ACF PRO](https://www.advancedcustomfields.com/pro/) 5.6.0+ and either [Polylang](https://wordpress.org/plugins/polylang/) or Polylang Pro. Add your languages in Polylang.
2. Check that you have an ACF options page with fields. Your theme or site administrator may already have set one up.
3. Go to **Plugins → Add New Plugin**, search for **ACF Options for Polylang**, then install and activate it.

Existing options stay available under **All languages**. This shared setting is separate from your site's default language. You can give the default language its own translation too.

## Translate a field

1. Choose **All languages** in the WordPress toolbar. Open your options page, enter a shared footer message and save.
2. Switch to French in the toolbar. Check the language shown near the save button before editing.
3. Enter a French message and save. Visit the French and English versions of your site.

![Polylang language selection on an ACF options page](../.wordpress-org/screenshot-1.jpg)

For example, if you only translate the message into French, visitors see the following values.

| What you save | French site | English site |
| --- | --- | --- |
| **All languages** → Contact us | Contact us | Contact us |
| **French** → Contactez-nous | Contactez-nous | Contact us |
| **All languages** → Get in touch | Contactez-nous | Get in touch |

In **Automatic** mode, to use the shared message again, clear the French text and save. The French editor can show a blank field while visitors see “Get in touch”. A saved zero or an unchecked true/false field counts as a value.

## Choose how a field inherits

When fallback is enabled, choose a mode next to the translated field and save the page.

| Choice | What visitors see |
| --- | --- |
| **Automatic** | The translation when available. Empty text uses the shared text. |
| **Keep this language’s value, even if empty** | The local value, including an empty field or an empty list. |
| **Remove translation and follow All languages** | The shared value and its future updates. Saving removes the translation and returns the field to Automatic. |

One choice covers the entire repeater. If you translate just one row, visitors see that row alone. Blank subfields stay blank. To show no rows in one language, keep the local value and remove every row before saving.

## Review the shared value

Text, textarea, number, email and URL fields show a read-only preview. Toggles show **Yes** or **No**. Select and radio fields show the labels of the selected choices.

For other fields, including images, galleries, repeaters and passwords, choose **View the shared value in All languages**. This opens the same settings page in a new tab. Your unsaved translation stays in the original tab. Saving there still updates the language you started editing, even if you opened the editor without a language in the URL. The link also appears if a stored choice no longer has a label.

Opening the link does not change inheritance.

## Troubleshooting

- **No options page?** Check that an ACF options page exists, that fields are assigned to it and that your account can edit it.
- **The wrong language changed?** Check the toolbar selection and reopen the page. A developer can also [keep a page shared](integration.md#keep-a-page-shared) across all languages.
- **An empty translation shows no text on the site?** Check the value under **All languages** and ask whether your site [disables fallback](integration.md#configure-fallback).
- **What happens if I deactivate the plugin?** ACF reads the shared settings again. The translations remain stored for reactivation.
