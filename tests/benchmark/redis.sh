#!/usr/bin/env bash
# Host-side wrapper. Only the test container can reach this temporary Redis.
set -euo pipefail
compose="$(wp-env install-path)/docker-compose.yml"
site=$(docker compose -f "$compose" ps -q tests-wordpress)
[[ -n $site ]] || { echo "Start wp-env first." >&2; exit 1; }
mkdir -p tests/_output
work=tests/_output/redis-benchmark
mkdir "$work"
cleanup() {
    if [[ -n ${server:-} ]]; then docker stop "$server" >/dev/null; fi
    rm -rf -- "$work"
}
trap cleanup EXIT
curl -fsSL https://downloads.wordpress.org/plugin/redis-cache.2.5.4.zip -o "$work/plugin.zip"
echo "d6b7315a3fd3d573ce6b33d4f41322fb7c9b3ff07117673049c62e73f86c34fd  $work/plugin.zip" | shasum -a 256 -c -
unzip -q "$work/plugin.zip" -d "$work"
chmod 755 "$work"
server=$(docker run --rm -d --network "container:$site" redis:7.4-alpine@sha256:7f7d30b7fdd09467bac58198a1f166dd69789d348d4fe859cccb20e0cf287fbe \
    redis-server --bind 127.0.0.1 --port 6391 --save '' --appendonly no)
for attempt in {1..20}; do
    if [[ $(docker exec "$server" redis-cli -p 6391 ping) == PONG ]]; then break; fi
    sleep 0.25
done
[[ $(docker exec "$server" redis-cli -p 6391 ping) == PONG ]]
docker exec -w /var/www/html/wp-content/plugins/acf-options-for-polylang \
    -e AOFP_REDIS=1 -e AOFP_PORT="${WP_ENV_TESTS_PORT:-8889}" \
    "$site" bash tests/benchmark/run.sh "${1:-60}" cache
