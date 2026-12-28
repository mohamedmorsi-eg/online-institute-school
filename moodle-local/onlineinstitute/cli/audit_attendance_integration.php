<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only preflight audit for the optional Moodle Attendance activity.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\\core\\session\\manager::set_user(reset($admins));
require_capability('moodle/site:config', context_system::instance());

$expectedversion = 2026111201;
$plugindir = $CFG->dirroot . '/mod/attendance';
$versionfile = $plugindir . '/version.php';

cli_writeln('Online Institute Attendance integration audit (READ ONLY)');
cli_writeln('========================================================');

if (!is_dir($plugindir) || !is_readable($versionfile)) {
    cli_writeln('[MISSING] Attendance source is not present at mod/attendance.');
    cli_writeln('Install the reviewed, pinned source before running Moodle upgrade.');
    cli_writeln('No Moodle records were changed.');
    exit(1);
}

$plugin = new stdClass();
require($versionfile);
if (($plugin->component ?? '') !== 'mod_attendance') {
    cli_writeln('[ERROR] The source directory does not identify component mod_attendance.');
    exit(1);
}

$sourceversion = (int)($plugin->version ?? 0);
$dbversion = $DB->get_field('config_plugins', 'value', [
    'plugin' => 'mod_attendance',
    'name' => 'version',
]);
$modulevisible = $DB->get_field('modules', 'visible', ['name' => 'attendance']);

cli_writeln('Source version: ' . ($sourceversion ?: 'unknown'));
cli_writeln('Expected reviewed version: ' . $expectedversion);
cli_writeln('Database version: ' . ($dbversion === false ? 'not installed' : $dbversion));
cli_writeln('Activity module visibility: ' . ($modulevisible === false ? 'module record missing' :
    ((int)$modulevisible === 1 ? 'enabled' : 'disabled')));

$issues = 0;
if ($sourceversion !== $expectedversion) {
    cli_writeln('[ISSUE] Source version does not match the reviewed pinned version.');
    $issues++;
}
if ($dbversion === false) {
    cli_writeln('[ISSUE] Attendance has not been installed through Moodle upgrade.');
    $issues++;
} else if ((int)$dbversion !== $sourceversion) {
    cli_writeln('[ISSUE] Database and source versions differ; review the Moodle upgrade state.');
    $issues++;
}
if ($modulevisible === false || (int)$modulevisible !== 1) {
    cli_writeln('[ISSUE] The Attendance activity module is missing or disabled.');
    $issues++;
}

cli_writeln('');
cli_writeln('Issues found: ' . $issues);
cli_writeln('This audit is read-only; it does not install, enable, or configure Attendance.');
exit($issues > 0 ? 1 : 0);
