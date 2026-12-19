# Test instructions and evidence — 0.9.7-beta

Run from source root on PHP with WordPress-compatible environment for integration; do not use live data.

```sh
find . -name '*.php' -print0 | xargs -0 -n1 php -l
for f in assets/*.js; do node --check "$f"; done
php tests/run.php
php tests/visibility.php
php tests/directory-design.php
php tests/visibility-manager.php
python tests/display-admin-browser.py
python tests/directory-design-browser.py
python tests/visual-library-browser.py
```

Python Playwright and Chromium required; set CHROMIUM_PATH if not /usr/bin/chromium. The browser tests use PHP-generated fixture HTML, not WordPress. Historical integration.php/fixtures.php/browser.py target the old public branch and are not the mapped branch acceptance suite. Current integration entry is `tests/directory.php` with `FH_DISPOSABLE=yes`, `WP_ROOT` and `FH_BOOT` set, localhost URL `http://127.0.0.1:8172`, administrator ID 1. CI installs disposable WP/MySQL. Test fresh activation yields no records; stage fictional batch, publish, check anonymous/subscriber and invalid routes, upgrade from previous plugin on clone, compare posts/meta/options and restore. Confirm provider, theme, cache and runtime compatibility separately. Do not claim these tests passed without executing them.

## Local release-candidate run

PHP 8.4.24, Node 22, Chromium + Playwright; 70 standalone assertions (14 experience, 10 visibility, 33 directory design, 13 visibility-manager), 27 PHP lint checks, 4 JS syntax checks passed. Admin matrix 3 viewport tests passed. Existing public design browser script passed; visual library passed 22 templates x 4 widths (88 combinations), 3 gallery view checks, mobile admin and mixed-device resizing. All use fictional data and mock WP. Real WordPress activation, database comparison, hosted Actions, runtime matrix and authenticated live-version inspection were not performed in this release-preparation environment. Historical test results do not certify the current build.

## Upgrade regression

The WordPress job runs tests/upgrade.sh on a disposable MySQL instance. It checks empty activation, access controls and REST responses, then reconstructs the 0.9.6-beta runtime via tests/previous-version.patch with the updated project URI. It seeds fictional data, installs the new ZIP and compares database snapshots. Anonymous HTTP checks cover cache headers, field visibility and an invalid profile. See the Actions result for the tested revision. This does not test a hosting provider's external cache. Refresh the patch when the runtime changes.
