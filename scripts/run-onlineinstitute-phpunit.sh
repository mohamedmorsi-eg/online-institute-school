#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [[ ! -f .env ]]; then
    echo "Missing .env. Create it from .env.example and set local development passwords." >&2
    exit 1
fi

echo "Preparing the isolated Moodle PHPUnit test environment..."
echo "This uses the configured PHPUnit table prefix and dataroot, not the live Moodle tables."

docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle exec -T moodle sh -lc '
    set -eu
    cd /var/www/html/public

    php -r '\'' 
        define("CLI_SCRIPT", true);
        require "config.php";
        $prefix = $CFG->phpunit_prefix ?? "";
        $testroot = $CFG->phpunit_dataroot ?? "";
        if ($prefix === "" || $testroot === "") {
            fwrite(STDERR, "PHPUnit is not configured. Add phpunit_prefix and phpunit_dataroot to Moodle config.php; see docs/DEVELOPMENT.md.\n");
            exit(2);
        }
        if ($prefix === ($CFG->prefix ?? "mdl_")) {
            fwrite(STDERR, "Refusing to run: PHPUnit table prefix must differ from the live Moodle table prefix.\n");
            exit(3);
        }
        $live = rtrim($CFG->dataroot, DIRECTORY_SEPARATOR);
        $test = rtrim($testroot, DIRECTORY_SEPARATOR);
        if ($test === "" || $test === $live || str_starts_with($test . DIRECTORY_SEPARATOR, $live . DIRECTORY_SEPARATOR)) {
            fwrite(STDERR, "Refusing to run: PHPUnit dataroot must be a separate directory outside the live Moodle dataroot.\n");
            exit(4);
        }
        echo "PHPUnit table prefix and separate dataroot verified.\n";
    '\''

    test -f local/onlineinstitute/tests/privacy/provider_test.php || {
        echo "Plugin tests are not deployed at public/local/onlineinstitute. Run scripts/apply-moodle-customizations.sh first." >&2
        exit 5
    }

    php admin/tool/phpunit/cli/init.php --disable-composer
    vendor/bin/phpunit local/onlineinstitute/tests/privacy/provider_test.php
'
