#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
export WP_VERSION=${WP_VERSION:-7.2}
[[ $WP_VERSION =~ ^[0-9]+\.[0-9]+(\.[0-9]+)?$ ]] || exit 2
export WP_TEST_VERSION=$WP_VERSION
[[ $WP_VERSION == *.*.* ]] || WP_TEST_VERSION=$WP_VERSION.0
stack() { docker compose -p aofp-tests -f compose.yml "$@"; }
site() { stack exec -T site "$@"; }

download() {
    if [[ ! -s $1 ]]; then
        curl -fsSL --retry 3 "$2" -o "$1.part"
        mv "$1.part" "$1"
    fi
}
dependencies() (
    mkdir -p ../_output/cache
    cd ../_output/cache
    download "wp-$WP_VERSION.tar.gz" "https://downloads.wordpress.org/release/wordpress-$WP_VERSION.tar.gz"
    download "suite-$WP_TEST_VERSION.zip" "https://github.com/wp-phpunit/wp-phpunit/archive/refs/tags/$WP_TEST_VERSION.zip"
    download poly.zip https://github.com/Yoast/PHPUnit-Polyfills/archive/refs/tags/2.0.5.zip
    download wp https://github.com/wp-cli/wp-cli/releases/download/v3.0.1/wp-cli-3.0.1.phar
    download phpunit https://phar.phpunit.de/phpunit-9.6.39.phar
    download polylang.zip https://downloads.wordpress.org/plugin/polylang.3.9.3.zip
    download graphql.zip https://downloads.wordpress.org/plugin/wp-graphql.2.32.0.zip
    acf=3664a5fafb79f84f4239ee92805b1330a52a401d
    download "acf-$acf.zip" "https://github.com/pronamic/advanced-custom-fields-pro/archive/$acf.zip"
    # Verify both executable PHARs before mounting them into the container.
    echo '9fa301a5a49818abc77f5a0c70656978487cefc53150c1abc3ac2562d733a161  wp
4c744cafd21b1a1f85f2a05e764fadba001a7e0758e2369fff71748988aa2187  phpunit' | shasum -a 256 -c -
    for file in "suite-$WP_TEST_VERSION" poly polylang graphql "acf-$acf"; do
        unzip -qo "$file.zip"
    done
)
case "${1:-}" in
    up)
        dependencies
        stack down
        stack up -d
        for i in {1..90}; do
            if site test -s /tmp/installed 2>/dev/null && curl -fsS -o /dev/null http://127.0.0.1:8891/wp-login.php; then
                site cat /tmp/installed
                exit 0
            fi
            stack ps --status running --services | grep -qx site || break
            sleep 1
        done
        stack logs site
        exit 1 ;;
    down) stack down ;;
    unit|functional)
        site php /deps/phpunit -c /plugin/phpunit.xml.dist --do-not-cache-result --testsuite "$1" --fail-on-skipped ;;
    benchmark)
        shift
        pairs=${1:-50}
        if [[ ! $pairs =~ ^[1-9][0-9]{0,2}$ && $pairs != 1000 ]]; then
            echo "Expected 1 to 1000 pairs per scenario." >&2
            exit 2
        fi
        site bash /plugin/tests/benchmark/run.sh "$pairs" | tee ../_output/benchmark.jsonl.part
        site cat /tmp/aofp-results.json > ../_output/samples.json.part
        mv ../_output/benchmark.jsonl.part ../_output/benchmark.jsonl
        mv ../_output/samples.json.part ../_output/samples.json ;;
    *) echo "Usage: $0 up|down|unit|functional|benchmark" >&2; exit 2 ;;
esac
