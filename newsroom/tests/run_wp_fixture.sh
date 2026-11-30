#!/usr/bin/env bash
set -euo pipefail
# Disposable containers, no site credentials or host mounts. Pull images before creating isolated network.
cd "$(dirname "$0")/../.."
suffix="fvn-fixture-$$"
network="$suffix-net"
db="$suffix-db"
wp="$suffix-wp"
capture_dir="$(mktemp -d)"
cleanup() {
  docker rm -f -v "$wp" "$db" >/dev/null 2>&1 || true
  docker network rm "$network" >/dev/null 2>&1 || true
  rm -rf -- "$capture_dir"
}
trap cleanup EXIT
# Build and install the exact package from the reviewed tree, not arbitrary repo files.
release_dir="${FVN_RELEASE_DIR:-$capture_dir/release}"
python3 newsroom/tests/package_release.py --out "$release_dir" --extract-to "$capture_dir/install"
# Runner downloads only allowlisted feed responses. WordPress network remains internal.
python3 newsroom/tests/probe_feeds.py --capture-dir "$capture_dir"
docker pull mariadb:11.4
docker pull wordpress:php8.4-apache
docker network create --internal "$network"
docker run -d --name "$db" --network "$network" --network-alias fvn-db \
  -e MARIADB_DATABASE=fvn_fixture -e MARIADB_USER=fixture \
  -e MARIADB_PASSWORD=fixture-only -e MARIADB_ROOT_PASSWORD=fixture-root \
  mariadb:11.4 >/dev/null
for i in $(seq 1 60); do
  if docker exec "$db" mariadb -ufixture -pfixture-only fvn_fixture -e 'SELECT 1' >/dev/null 2>&1; then break; fi
  sleep 2
done
docker exec "$db" mariadb -ufixture -pfixture-only fvn_fixture -e 'SELECT 1'
docker run -d --name "$wp" --network "$network" \
  -e WORDPRESS_DB_HOST=fvn-db -e WORDPRESS_DB_NAME=fvn_fixture \
  -e WORDPRESS_DB_USER=fixture -e WORDPRESS_DB_PASSWORD=fixture-only \
  -e 'WORDPRESS_CONFIG_EXTRA=if(getenv("FVN_FIXTURE_OPERATIONS")!=="1"){define("FV_NEWS_PUBLICATION_ENABLED",getenv("FVN_FIXTURE_PUBLISH")==="1");define("FV_NEWS_CONVERSION_ENABLED",getenv("FVN_FIXTURE_PUBLISH")==="1");define("FV_NEWS_DISCOVERY_ENABLED",getenv("FVN_FIXTURE_DISCOVERY")==="1");}define("FV_NEWS_PROMOTION_ENABLED",getenv("FVN_FIXTURE_EDITORIAL")==="1");define("FV_NEWS_MEDIA_ENABLED",getenv("FVN_FIXTURE_EDITORIAL")==="1");define("DISABLE_WP_CRON",true);' \
  wordpress:php8.4-apache >/dev/null
for i in $(seq 1 60); do
  if docker exec "$wp" test -f /var/www/html/wp-config.php; then break; fi
  sleep 2
done
docker exec "$wp" test -f /var/www/html/wp-config.php
docker exec "$wp" mkdir -p /var/www/html/wp-content/plugins/fv-newsroom
# Install only the verified ZIP contents, no test or documentation files.
docker cp "$capture_dir/install/fv-newsroom/." "$wp:/var/www/html/wp-content/plugins/fv-newsroom/"
docker cp newsroom/tests/wp_fixture.php "$wp:/tmp/fvn_fixture.php"
docker exec "$wp" php -l /tmp/fvn_fixture.php
docker exec -e FVN_DISPOSABLE_FIXTURE=1 "$wp" php /tmp/fvn_fixture.php install
docker exec -e FVN_DISPOSABLE_FIXTURE=1 "$wp" php /tmp/fvn_fixture.php disabled
docker exec -e FVN_DISPOSABLE_FIXTURE=1 -e FVN_FIXTURE_PUBLISH=1 "$wp" php /tmp/fvn_fixture.php enabled

# Test the plugin collector against response bytes from live HTTPS requests, then synthetic cases.
docker exec "$wp" mkdir -p /tmp/fvn-captures
docker cp "$capture_dir/." "$wp:/tmp/fvn-captures/"
docker cp newsroom/tests/wp_collector_fixture.php "$wp:/tmp/fvn_collector.php"
docker exec -e FVN_DISPOSABLE_FIXTURE=1 -e FVN_FIXTURE_DISCOVERY=1 "$wp" php /tmp/fvn_collector.php captured
docker exec -e FVN_DISPOSABLE_FIXTURE=1 -e FVN_FIXTURE_DISCOVERY=1 "$wp" php /tmp/fvn_collector.php synthetic

# Exact, item-level USGS public-domain source asset, downloaded only to the disposable runner.
# No redirects, credentials, or media publication. Failure leaves synthetic tests available.
asset='https://d9-wret.s3.us-west-2.amazonaws.com/assets/palladium/production/s3fs-public/media/images/Tim_John_SamplingGas.jpeg'
if curl --fail --silent --show-error --proto '=https' --max-time 25 --max-filesize 12582912 "$asset" -o "$capture_dir/fvn-usgs.jpg"; then
  docker cp "$capture_dir/fvn-usgs.jpg" "$wp:/tmp/fvn-usgs.jpg"
else
  echo "USGS source file unavailable; real asset check inconclusive."
fi
docker cp newsroom/tests/wp_editorial_fixture.php "$wp:/tmp/fvn_editorial.php"
docker exec -e FVN_DISPOSABLE_FIXTURE=1 "$wp" php /tmp/fvn_editorial.php disabled
docker exec -e FVN_DISPOSABLE_FIXTURE=1 -e FVN_FIXTURE_EDITORIAL=1 "$wp" php /tmp/fvn_editorial.php enabled

# Rotation fixture uses synthetic approved stories only, never production posts.
docker cp newsroom/tests/wp_rotation_fixture.php "$wp:/tmp/fvn_rotation.php"
docker exec -e FVN_DISPOSABLE_FIXTURE=1 -e FVN_FIXTURE_PUBLISH=1 "$wp" php /tmp/fvn_rotation.php

# Exercise the real authenticated REST action with default-off operational flags.
docker cp newsroom/tests/wp_operations_fixture.php "$wp:/tmp/fvn_operations.php"
docker exec -e FVN_DISPOSABLE_FIXTURE=1 -e FVN_FIXTURE_OPERATIONS=1 "$wp" php /tmp/fvn_operations.php
