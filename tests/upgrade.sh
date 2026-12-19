#!/usr/bin/env bash
set -euo pipefail
[[ "$FH_DISPOSABLE" == yes && "$WP_ROOT" == "$RUNNER_TEMP/wp" && -n "$RUNNER_TEMP" ]]
w() { wp --path="$WP_ROOT" "$@"; }
[[ $(w option get home) == http://127.0.0.1:8172 ]]
[[ $(w post list --post_type=fh_faculty --format=count) == 0 ]]
echo "PASS fresh activation is empty"
php tests/directory.php
dir="$WP_ROOT/wp-content/plugins/facultyhub"
w plugin deactivate facultyhub
patch -d "$dir" -p1 < tests/previous-version.patch
w plugin activate facultyhub
[[ $(w plugin get facultyhub --field=version) == 0.9.6-beta ]]
id=$(w post create --post_type=fh_faculty --post_title="Fixture upgrade" --post_status=publish --porcelain)
w post meta update "$id" _fh_profile '{"status":"active","qualification":"Fixture degree","email":"hidden@example.invalid"}' --format=json
w post meta update "$id" _fh_hidden '["email"]' --format=json
w option update fh_directory_design '{"expanded":false}' --format=json
page=$(w option get fh_directory --format=json | jq -r .main)
w option get fh_directory --format=json | jq --arg p "$page" --argjson i "$id" '.ids += [$i] | .pages[$p][($i|tostring)] = 2' > "$RUNNER_TEMP/map.json"
w option update fh_directory --format=json < "$RUNNER_TEMP/map.json"
snapshot() {
  w db query "SELECT * FROM wp_posts WHERE post_type IN ('fh_faculty','fh_work','page') ORDER BY ID;
    SELECT * FROM wp_postmeta WHERE meta_key LIKE '_fh_%' ORDER BY meta_id;
    SELECT option_name,option_value FROM wp_options WHERE option_name IN ('fh_config','fh_schema','fh_directory','fh_directory_design','fh_review_batch') ORDER BY option_name;
    SELECT * FROM wp_term_relationships ORDER BY object_id,term_taxonomy_id;" --skip-column-names
}
snapshot > "$RUNNER_TEMP/before"
python3 scripts/package.py "$RUNNER_TEMP/build"
w plugin install "$RUNNER_TEMP/build/FacultyHub-0.9.7-beta-WordPress.zip" --force --activate
[[ $(w plugin get facultyhub --field=version) == 0.9.7-beta ]]
snapshot > "$RUNNER_TEMP/after"
cmp "$RUNNER_TEMP/before" "$RUNNER_TEMP/after"
echo "PASS upgrade preserved records, metadata, taxonomy links and settings"
php -S 127.0.0.1:8172 -t "$WP_ROOT" > "$RUNNER_TEMP/server.log" 2>&1 &
pid=$!
trap 'kill "$pid"' EXIT
base="http://127.0.0.1:8172/?page_id=$page"
for path in "$base" "$base&member=$id"; do
  curl --retry 4 --retry-connrefused -fsSL -D "$RUNNER_TEMP/headers" "$path" > "$RUNNER_TEMP/body"
  grep -iq '^Cache-Control:.*no-store' "$RUNNER_TEMP/headers"
  grep -q 'Fixture upgrade' "$RUNNER_TEMP/body"
  if grep -qiE 'hidden@example.invalid|Retired biography|Example faculty member' "$RUNNER_TEMP/body"; then exit 1; fi
done
[[ $(curl -sL -o /dev/null -w '%{http_code}' "$base&member=999999") == 404 ]]
echo "PASS anonymous directory, member, invalid route, field privacy and cache headers"
