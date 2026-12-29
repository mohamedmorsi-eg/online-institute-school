<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only audit of Moodle cohort enrolment instances and their current enrolments.
 *
 * Reports each cohort enrolment instance with course, cohort, role, instance status,
 * cohort membership count, and active user-enrolment count. It never changes data.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

list($options, $unrecognized) = cli_get_params([
    'help' => false,
], [
    'h' => 'help',
]);

$usage = "Read-only audit of Moodle cohort-based course enrolments.\n\n"
    . "Usage: php audit_cohort_course_enrolments.php [--help]\n"
    . "Reports cohort enrolment instances, cohort members, and active course enrolments.\n"
    . "This command never creates, updates, or deletes Moodle records.\n";

if ($options['help']) {
    cli_writeln($usage);
    exit(0);
}
if ($unrecognized) {
    cli_error('Unknown options: ' . implode(', ', $unrecognized) . "\n" . $usage);
}

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\core\session\manager::set_user(reset($admins));

$systemcontext = context_system::instance();
require_capability('moodle/site:config', $systemcontext);

$sql = "SELECT e.id AS enrolid,
               e.status AS enrolstatus,
               e.courseid,
               e.customint1 AS cohortid,
               e.roleid,
               c.fullname AS coursename,
               c.shortname AS courseshortname,
               h.name AS cohortname,
               h.idnumber AS cohortidnumber,
               h.contextid AS cohortcontextid,
               h.component AS cohortcomponent,
               r.shortname AS roleshortname,
               (SELECT COUNT(DISTINCT cm.userid)
                  FROM {cohort_members} cm
                 WHERE cm.cohortid = h.id) AS membercount,
               (SELECT COUNT(DISTINCT ue.userid)
                  FROM {user_enrolments} ue
                 WHERE ue.enrolid = e.id
                   AND ue.status = :activeenrol) AS activeenrolments
          FROM {enrol} e
          JOIN {course} c ON c.id = e.courseid
     LEFT JOIN {cohort} h ON h.id = e.customint1
     LEFT JOIN {role} r ON r.id = e.roleid
         WHERE e.enrol = :enroltype
      ORDER BY c.shortname ASC, h.name ASC, e.id ASC";

$records = $DB->get_records_sql($sql, [
    'activeenrol' => ENROL_USER_ACTIVE,
    'enroltype' => 'cohort',
]);

if (!$records) {
    cli_writeln('No cohort enrolment instances were found.');
    exit(0);
}

$totals = [
    'instances' => 0,
    'enabled' => 0,
    'disabled' => 0,
    'members' => 0,
    'activeenrolments' => 0,
    'missingcohorts' => 0,
    'missingroles' => 0,
    'nonlocalcohorts' => 0,
];

cli_writeln('COHORT COURSE ENROLMENT AUDIT (READ ONLY)');
cli_writeln(str_repeat('-', 112));
cli_writeln(sprintf(
    '%-9s | %-18s | %-14s | %-12s | %-8s | %-8s | %-8s | %s',
    'Instance', 'Course', 'Cohort', 'Role', 'Status', 'Members', 'Enrolled', 'Notes'
));
cli_writeln(str_repeat('-', 112));

foreach ($records as $record) {
    $totals['instances']++;
    $enabled = ((int)$record->enrolstatus === ENROL_INSTANCE_ENABLED);
    $totals[$enabled ? 'enabled' : 'disabled']++;
    $members = (int)$record->membercount;
    $enrolled = (int)$record->activeenrolments;
    $totals['members'] += $members;
    $totals['activeenrolments'] += $enrolled;

    $notes = [];
    if (empty($record->cohortid) || empty($record->cohortname)) {
        $notes[] = 'MISSING COHORT';
        $totals['missingcohorts']++;
    } else if ((int)$record->cohortcontextid !== $systemcontext->id) {
        $notes[] = 'NON-SYSTEM COHORT';
        $totals['nonlocalcohorts']++;
    } else if (!empty($record->cohortcomponent)) {
        $notes[] = 'EXTERNAL COHORT';
        $totals['nonlocalcohorts']++;
    }
    if (empty($record->roleshortname)) {
        $notes[] = 'MISSING ROLE';
        $totals['missingroles']++;
    }
    if (!$enabled) {
        $notes[] = 'INSTANCE DISABLED';
    }

    $courselabel = $record->courseshortname ?: ('course#' . $record->courseid);
    $cohortlabel = $record->cohortidnumber ?: ($record->cohortname ?: ('cohort#' . $record->cohortid));
    $rolelabel = $record->roleshortname ?: ('role#' . $record->roleid);

    cli_writeln(sprintf(
        '%-9d | %-18s | %-14s | %-12s | %-8s | %-8d | %-8d | %s',
        $record->enrolid,
        core_text::substr($courselabel, 0, 18),
        core_text::substr($cohortlabel, 0, 14),
        core_text::substr($rolelabel, 0, 12),
        $enabled ? 'ENABLED' : 'DISABLED',
        $members,
        $enrolled,
        $notes ? implode(', ', $notes) : 'OK'
    ));
}

cli_writeln(str_repeat('-', 112));
cli_writeln('Instances: ' . $totals['instances'] . ' (enabled: ' . $totals['enabled']
    . ', disabled: ' . $totals['disabled'] . ')');
cli_writeln('Cohort memberships counted across instances: ' . $totals['members']);
cli_writeln('Active course enrolments counted across instances: ' . $totals['activeenrolments']);
cli_writeln('Missing cohorts: ' . $totals['missingcohorts']);
cli_writeln('Non-system or externally managed cohorts: ' . $totals['nonlocalcohorts']);
cli_writeln('Missing roles: ' . $totals['missingroles']);
cli_writeln('Note: member and enrolment totals are per instance and may count the same person more than once.');
cli_writeln('Audit complete. No data was changed.');
