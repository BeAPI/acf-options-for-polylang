#!/usr/bin/env bash
# Check the same rsync filter as 10up/action-wordpress-plugin-deploy without touching SVN.
set -euo pipefail
cd "$(dirname "$0")/.."
export LC_ALL=C
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

git ls-files -- autoload.php bea-acf-options-for-polylang.php functions.php assets/ classes/ languages/ license.txt readme.txt | sort > "$work/expected"
rsync -rc --exclude-from=.distignore ./ "$work/trunk/"
(cd "$work/trunk" && find . -type f | sed 's|^\./||' | sort) > "$work/wordpress"
diff -u "$work/expected" "$work/wordpress"

git archive --format=zip HEAD > "$work/plugin.zip"
unzip -Z1 "$work/plugin.zip" | grep -v '/$' | sort > "$work/archive"
diff -u "$work/expected" "$work/archive"
