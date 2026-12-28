<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Provision one system cohort for each Online Institute grade.
 *
 * Existing cohorts are never renamed, modified, or deleted. This command
 * creates missing cohorts only and never adds users to cohorts.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/cohort/lib.php');

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\core\session\manager::set_user(reset($admins));

$systemcontext = context_system::instance();
require_capability('moodle/cohort:manage', $systemcontext);

$grades = [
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

$created = 0;
$existing = 0;

try {
    foreach ($grades as $grade) {
        $byidnumber = $DB->get_record('cohort', [
            'idnumber' => $grade['idnumber'],
            'contextid' => $systemcontext->id,
        ]);

        if ($byidnumber) {
            if ($byidnumber->name !== $grade['name']) {
                throw new RuntimeException(
                    'Cohort idnumber "' . $grade['idnumber'] . '" is already used by "' .
                    $byidnumber->name . '". Resolve this conflict manually; no existing cohort was changed.'
                );
            }
            cli_writeln('Already exists (left unchanged): ' . $grade['name']);
            $existing++;
            continue;
        }

        if ($DB->record_exists('cohort', [
            'name' => $grade['name'],
            'contextid' => $systemcontext->id,
        ])) {
            throw new RuntimeException(
                'A system cohort named "' . $grade['name'] .
                '" already exists without the expected idnumber. Review it manually; no duplicate was created.'
            );
        }

        $cohort = (object)[
            'name' => $grade['name'],
            'idnumber' => $grade['idnumber'],
            'description' => 'مجموعة طلاب الصف ضمن المعهد أونلاين.',
            'descriptionformat' => FORMAT_PLAIN,
            'contextid' => $systemcontext->id,
        ];
        cohort_add_cohort($cohort);
        cli_writeln('Created: ' . $grade['name'] . ' [' . $grade['idnumber'] . ']');
        $created++;
    }

    cli_writeln('');
    cli_writeln('Grade cohort provisioning completed.');
    cli_writeln('Created: ' . $created . '; already present: ' . $existing . '.');
    cli_writeln('No users were added to cohorts and no existing cohorts were changed.');
} catch (Throwable $e) {
    cli_error($e->getMessage());
}
