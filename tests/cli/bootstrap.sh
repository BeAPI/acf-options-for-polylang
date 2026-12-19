#!/usr/bin/env bash
set -euo pipefail

probe=wp-content/plugins/acf-options-for-polylang/tests/cli/bootstrap.php
for mode in missing missing-acf missing-polylang; do
    wp-env run tests-cli wp eval-file "$probe" "$mode" --skip-plugins
done
wp-env run tests-cli wp eval-file "$probe" before --skip-plugins=acf-options-for-polylang
wp-env run tests-cli wp eval-file "$probe" after --skip-plugins=acf-options-for-polylang
