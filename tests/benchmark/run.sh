#!/usr/bin/env bash
set -euo pipefail
cd /plugin/tests/benchmark
fixture=/var/www/html/wp-content/mu-plugins/aofp-benchmark.php
test -s /tmp/installed && test ! -e "$fixture" || exit 1
cp fixture.php "$fixture"
trap 'unlink "$fixture"' EXIT
chmod 644 "$fixture"
php -d memory_limit=512M seed.php 100 2500
php measure.php "${1:-50}"
