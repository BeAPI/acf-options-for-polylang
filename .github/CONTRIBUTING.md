# Contributing to ACF Options for Polylang

[Overview](../README.md) · [Usage](../docs/usage.md) · [Integration](../docs/integration.md) · [Testing](../TESTING.md)

For help configuring your site, use the [WordPress.org support forum](https://wordpress.org/support/plugin/acf-options-for-polylang/).

## Report a bug or suggest a feature

[Search existing issues](https://github.com/BeAPI/acf-options-for-polylang/issues) before [opening an issue](https://github.com/BeAPI/acf-options-for-polylang/issues/new).

- For bugs, include the WordPress, PHP, ACF, Polylang and plugin versions. Describe the field type, selected language, shared value, steps to reproduce, expected result and actual result. Use sample data.
- For features, describe the task you want to complete and give an example.

## Submit a change

1. Fork the repository and create a topic branch from `master`.
2. For code changes, follow the [local setup and test commands](../TESTING.md#reproduce-the-integration-matrix). Check the [scenario matrix](../tests/SCENARIOS.md) for existing coverage and add a regression test for bug fixes.
3. Follow the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/). Document new hooks and update the relevant guide. For packaging changes, [check the WordPress.org archive](../TESTING.md#check-the-wordpressorg-package).
4. Push your branch and [open a pull request](https://github.com/BeAPI/acf-options-for-polylang/compare) against `master`. Link the issue, summarize the change and list the checks you ran.

## License

By contributing code, you grant its use under the [GPLv2 or later](../LICENSE.md).
