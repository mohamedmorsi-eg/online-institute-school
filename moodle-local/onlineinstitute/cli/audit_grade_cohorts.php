<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only audit of the 14 expected Online Institute grade cohorts.
 *
 * Checks exact system-context idnumbers, names, duplicates, and component
 * ownership. It never creates, renames, deletes, or changes cohort membership.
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

$systemcontext = context_system::instance();
require_capability('moodle/cohort:manage', $systemcontext);

$expected = [
    ['name' => 'طلاب KG1', 'idnumber' => 'OI-COHORT-KG1'],
    ['name' => 'طلاب KG2', 'idnumber' => 'OI-COHORT-KG2'],
    ['name' => 'طلاب الصف الأول الابتدائي', 'idnumber' => 'OI-COHORT-PRI-01'],
    ['name' => 'طلاب الصف الثاني الابتدائي', 'idnumber' => 'OI-COHORT-PRI-02'],
    ['name' => 'طلاب الصف الثالث الابتدائي', 'idnumber' => 'OI-COHORT-PRI-03'],
    ['name' => 'طلاب الصف الرابع الابتدائي', 'idnumber' => 'OI-COHORT-PRI-04'],
    ['name' => 'طلاب الصف الخامس الابتدائي', 'idnumber' => 'OI-COHORT-PRI-05'],
    ['name' => 'طلاب الصف السادس الابتدائي', 'idnumber' => 'OI-COHORT-PRI-06'],
    ['name' => 'طلاب الصف الأول الإعدادي', 'idnumber' => 'OI-COHORT-PREP-01'],
    ['name' => 'طلاب الصف الثاني الإعدادي', 'idnumber' => 'OI-COHORT-PREP-02'],
    ['name' => 'طلاب الصف الثالث الإعدادي', 'idnumber' => 'OI-COHORT-PREP-03'],
    ['name' => 'طلاب الصف الأول الثانوي', 'idnumber' => 'OI-COHORT-SEC-01'],
    ['name' => 'طلاب الصف الثاني الثانوي', 'idnumber' => 'OI-COHORT-SEC-02'],
    ['name' => 'طلاب الصف الثالث الثانوي', 'idnumber' => 'OI-COHORT-SEC-03'],
];

$records = $DB->get_records('cohort', ['contextid' => $systemcontext->id], 'id ASC');
$byidnumber = [];
$byname = [];
foreach ($records as $record) {
    if ($record->idnumber !== '') {
        $byidnumber[$record->idnumber][] = $record;
    }
    $byname[$record->name][] = $record;
}

cli_writeln('Online Institute grade cohort audit (READ ONLY)');
cli_writeln('================================================');

$issues = 0;
$found = 0;
foreach ($expected as $cohort) {
    $matches = $byidnumber[$cohort['idnumber']] ?? [];
    if (count($matches) === 0) {
        $nameconflicts = $byname[$cohort['name']] ?? [];
        if ($nameconflicts) {
            $issues++;
            cli_writeln('[ISSUE] ' . $cohort['idnumber'] . ': expected idnumber is missing; matching name exists with another idnumber.');
        } else {
            cli_writeln('[MISSING] ' . $cohort['idnumber'] . ' | ' . $cohort['name']);
        }
        continue;
    }
    if (count($matches) > 1) {
        $issues++;
        cli_writeln('[ISSUE] ' . $cohort['idnumber'] . ': duplicate system cohorts found (' . count($matches) . ').');
        continue;
    }

    $record = reset($matches);
    $problems = [];
    if ($record->name !== $cohort['name']) {
        $problems[] = 'name-mismatch';
    }
    if (!empty($record->component)) {
        $problems[] = 'externally-managed';
    }
    if ($problems) {
        $issues++;
        cli_writeln('[ISSUE] ' . $cohort['idnumber'] . ': ' . implode(', ', $problems));
        continue;
    }

    $found++;
    cli_writeln('[OK] ' . $cohort['idnumber'] . ' | ' . $cohort['name']);
}

$missing = count($expected) - $found - $issues;
cli_writeln('');
cli_writeln('Expected grade cohorts: ' . count($expected));
cli_writeln('Valid cohorts found: ' . $found);
cli_writeln('Missing cohorts: ' . $missing);
cli_writeln('Issues found: ' . $issues);
cli_writeln('No Moodle records were created, changed, or deleted.');

exit($issues > 0 ? 1 : 0);
