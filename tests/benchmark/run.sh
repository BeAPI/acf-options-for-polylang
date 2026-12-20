#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
pairs=${1:-50}
comparison=${2:-plugin}
[[ $comparison == plugin || $comparison == cache ]] || exit 2
[[ $pairs =~ ^[1-9][0-9]{0,2}$ || $pairs == 1000 ]] || { echo "Expected 1 to 1000 pairs per scenario." >&2; exit 2; }
[[ ${WORDPRESS_DB_NAME:-} == tests-wordpress && ${WORDPRESS_DB_HOST:-} == tests-mysql ]] || exit 1
fixture=/var/www/html/wp-content/mu-plugins/aofp-benchmark.php
mkdir -p ../_output
ln -s "$PWD/fixture.php" "$fixture"
trap 'unlink "$fixture"' EXIT
{
    php -d memory_limit=512M seed.php 100 2500 "$comparison"
    php measure.php "$pairs" "$comparison"
} | tee ../_output/benchmark.jsonl.part
mv ../_output/benchmark.jsonl.part ../_output/benchmark.jsonl
mv ../_output/samples.json.part ../_output/samples.json
