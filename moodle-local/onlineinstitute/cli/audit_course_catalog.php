<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only report of courses in Online Institute grade categories.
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
\core\session\manager::set_user(reset($admins));
require_capability('moodle/site:config', context_system::instance());

$expectedgrades = [
    'OI-KG1',
    'OI-KG2',
    'OI-PRI-01',
    'OI-PRI-02',
    'OI-PRI-03',
    'OI-PRI-04',
    'OI-PRI-05',
    'OI-PRI-06',
    'OI-PREP-01',
    'OI-PREP-02',
    'OI-PREP-03',
    'OI-SEC-01',
    'OI-SEC-02',
    'OI-SEC-03',
];

$categories = $DB->get_records_list('course_categories', 'idnumber', $expectedgrades, 'idnumber ASC');
$categoriesbyidnumber = [];
foreach ($categories as $category) {
    $categoriesbyidnumber[$category->idnumber][] = $category;
}

cli_writeln('Online Institute course catalogue audit (READ ONLY)');
cli_writeln('==================================================');

$issues = 0;
$gradecount = 0;
$coursecount = 0;

foreach ($expectedgrades as $idnumber) {
    $matches = $categoriesbyidnumber[$idnumber] ?? [];
    if (count($matches) !== 1) {
        cli_writeln('[CATEGORY ISSUE] ' . $idnumber . ': expected one category, found ' . count($matches) . '.');
        $issues++;
        continue;
    }

    $category = reset($matches);
    $gradecount++;
    $courses = $DB->get_records('course', ['category' => $category->id], 'fullname ASC', 'id, fullname, shortname, idnumber, visible, format');
    cli_writeln('');
    cli_writeln($category->name . ' [' . $idnumber . '] — courses: ' . count($courses));

    if (!$courses) {
        cli_writeln('  [EMPTY] No course shells have been created in this grade category.');
        continue;
    }

    foreach ($courses as $course) {
        $coursecount++;
        $visibility = empty($course->visible) ? 'hidden' : 'visible';
        $identifier = $course->idnumber === '' ? 'no idnumber' : $course->idnumber;
        cli_writeln('  - ' . $course->shortname . ' | ' . $course->fullname .
            ' | ' . $identifier . ' | ' . $course->format . ' | ' . $visibility);
    }
}

cli_writeln('');
cli_writeln('--------------------------------------------------');
cli_writeln('Grade categories found: ' . $gradecount . '/' . count($expectedgrades));
cli_writeln('Courses listed: ' . $coursecount);
cli_writeln('Category issues: ' . $issues);
cli_writeln('No Moodle records were created, changed, hidden, or deleted.');

if ($issues > 0) {
    exit(1);
}
exit(0);
