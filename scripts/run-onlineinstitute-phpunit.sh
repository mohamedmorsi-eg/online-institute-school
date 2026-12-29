#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [[ ! -f .env ]]; then
    echo "Missing .env. Create it from .env.example and set local development passwords." >&2
    exit 1
fi

COMPOSE=(docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle)

bash scripts/configure-onlineinstitute-phpunit.sh

echo "Checking isolated Moodle PHPUnit configuration..."
VALIDATION_PHP="$(cat <<'PHP'
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';

$prefix = $CFG->phpunit_prefix ?? '';
$testroot = $CFG->phpunit_dataroot ?? '';
if ($prefix === '' || $testroot === '') {
    fwrite(STDERR, "PHPUnit is not configured. Add phpunit_prefix and phpunit_dataroot to Moodle config.php; see docs/DEVELOPMENT.md.\n");
    exit(2);
}
if ($prefix === ($CFG->prefix ?? 'mdl_')) {
    fwrite(STDERR, "Refusing to run: PHPUnit table prefix must differ from the live Moodle table prefix.\n");
    exit(3);
}
$live = rtrim($CFG->dataroot, DIRECTORY_SEPARATOR);
$test = rtrim($testroot, DIRECTORY_SEPARATOR);
$liveprefix = $live . DIRECTORY_SEPARATOR;
$testprefix = $test . DIRECTORY_SEPARATOR;
if ($test === '' || $test === $live ||
        str_starts_with($testprefix, $liveprefix) ||
        str_starts_with($liveprefix, $testprefix)) {
    fwrite(STDERR, "Refusing to run: PHPUnit dataroot must be separate from, and not contain, the live Moodle dataroot.\n");
    exit(4);
}
echo "Separate PHPUnit table prefix and dataroot verified.\n";
PHP
)"

"${COMPOSE[@]}" exec -T moodle php -r "$VALIDATION_PHP"
"${COMPOSE[@]}" exec -T moodle test -f /var/www/html/public/local/onlineinstitute/tests/privacy/provider_test.php
"${COMPOSE[@]}" exec -T moodle test -f /var/www/html/phpunit.xml
"${COMPOSE[@]}" exec -T moodle test -f /var/www/html/public/lib/phpunit/bootstrap.php
"${COMPOSE[@]}" exec -T moodle test -x /var/www/html/vendor/bin/phpunit

echo "Initializing Moodle's isolated PHPUnit environment..."
"${COMPOSE[@]}" exec -T moodle php /var/www/html/public/admin/tool/phpunit/cli/init.php --disable-composer

echo "Running Online Institute privacy provider tests with Moodle's PHPUnit configuration..."
"${COMPOSE[@]}" exec -T moodle sh -lc 'cd /var/www/html/public && /var/www/html/vendor/bin/phpunit -c /var/www/html/phpunit.xml --display-phpunit-deprecations local/onlineinstitute/tests/privacy/provider_test.php'
