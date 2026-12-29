#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [[ ! -f .env ]]; then
    echo "Missing .env. Create it from .env.example and set local development passwords." >&2
    exit 1
fi

COMPOSE=(docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle)

echo "Configuring isolated, local-only Moodle PHPUnit settings..."
PHP_CODE="$(cat <<'PHP'
define('CLI_SCRIPT', true);
$configfile = '/var/www/html/config.php';
if (!is_file($configfile) || !is_readable($configfile) || !is_writable($configfile)) {
    fwrite(STDERR, "Moodle config.php must exist and be readable/writable in the development container.\n");
    exit(2);
}
require $configfile;

$requiredprefix = 'phpu_';
$requireddataroot = '/var/www/moodledata_phpunit';
if (!empty($CFG->phpunit_prefix) && $CFG->phpunit_prefix !== $requiredprefix) {
    fwrite(STDERR, "Refusing to overwrite an existing, different PHPUnit table prefix.\n");
    exit(3);
}
if (!empty($CFG->phpunit_dataroot) && rtrim($CFG->phpunit_dataroot, '/') !== $requireddataroot) {
    fwrite(STDERR, "Refusing to overwrite an existing, different PHPUnit dataroot.\n");
    exit(4);
}

$live = rtrim($CFG->dataroot, '/');
$test = $requireddataroot;
if ($live === $test || str_starts_with($test . '/', $live . '/') ||
        str_starts_with($live . '/', $test . '/')) {
    fwrite(STDERR, "Refusing to configure PHPUnit: test dataroot overlaps the live Moodle dataroot.\n");
    exit(5);
}
if (($CFG->prefix ?? 'mdl_') === $requiredprefix) {
    fwrite(STDERR, "Refusing to configure PHPUnit: test table prefix matches the live table prefix.\n");
    exit(6);
}

$contents = file_get_contents($configfile);
if ($contents === false) {
    fwrite(STDERR, "Could not read Moodle config.php.\n");
    exit(7);
}
$contents = preg_replace('/\\?>\\s*$/', '', $contents);
$marker = '// Online Institute isolated PHPUnit configuration.';
if (strpos($contents, $marker) === false) {
    $contents = rtrim($contents) . "\n\n" . $marker . "\n" .
        "\$CFG->phpunit_prefix = '" . $requiredprefix . "';\n" .
        "\$CFG->phpunit_dataroot = '" . $requireddataroot . "';\n";
}
if (file_put_contents($configfile, $contents, LOCK_EX) === false) {
    fwrite(STDERR, "Could not update Moodle config.php.\n");
    exit(8);
}
echo "Isolated PHPUnit settings configured. Live Moodle dataroot and table prefix were not changed.\n";
PHP
)"
"${COMPOSE[@]}" exec -T moodle php -r "$PHP_CODE"
