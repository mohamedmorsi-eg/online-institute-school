<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Configure cohort-based course enrolment from a reviewed CSV mapping.
 *
 * CSV columns: course_shortname,cohort_idnumber,role_shortname
 * Default mode is read-only preview. --apply creates missing cohort enrolment
 * instances through Moodle's enrol_cohort plugin API, which syncs cohort members.
 * Existing instances are never modified or deleted.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/enrol/locallib.php');

list($options, $unrecognized) = cli_get_params([
    'file' => '',
    'apply' => false,
    'help' => false,
], [
    'f' => 'file',
    'a' => 'apply',
    'h' => 'help',
]);

$usage = "Configure cohort-based course enrolment from a CSV mapping.\n\n"
    . "Usage: php provision_cohort_course_enrolments.php --file=/absolute/path/mapping.csv [--apply]\n"
    . "CSV header: course_shortname,cohort_idnumber,role_shortname\n"
    . "Example role_shortname: oi_learner\n"
    . "Without --apply, the command validates and previews only.\n"
    . "Applying creates Moodle cohort enrolment instances and may enrol cohort members.\n";

if ($options['help']) {
    cli_writeln($usage);
    exit(0);
}
if ($unrecognized) {
    cli_error('Unknown options: ' . implode(', ', $unrecognized) . "\n" . $usage);
}
if (empty($options['file'])) {
    cli_error('The --file option is required.\n' . $usage);
}

$filepath = realpath($options['file']);
if ($filepath === false || !is_file($filepath) || !is_readable($filepath)) {
    cli_error('CSV file does not exist or is not readable.');
}

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\core\session\manager::set_user(reset($admins));

$systemcontext = context_system::instance();
require_capability('moodle/course:enrolconfig', $systemcontext);
if (!enrol_is_enabled('cohort')) {
    cli_error('The Moodle cohort enrolment plugin is disabled. Enable it before using this command.');
}

$handle = fopen($filepath, 'rb');
if ($handle === false) {
    cli_error('Unable to open the CSV file.');
}
$header = fgetcsv($handle);
if (!is_array($header)) {
    fclose($handle);
    cli_error('The CSV file is empty or has no header.');
}
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
$header = array_map(static function($value) {
    return trim((string)$value);
}, $header);
if ($header !== ['course_shortname', 'cohort_idnumber', 'role_shortname']) {
    fclose($handle);
    cli_error('CSV header must be exactly: course_shortname,cohort_idnumber,role_shortname');
}

$rows = [];
$seen = [];
$errors = [];
$line = 1;
while (($columns = fgetcsv($handle)) !== false) {
    $line++;
    if ($columns === [null] || $columns === []) {
        continue;
    }
    if (count($columns) !== 3) {
        $errors[] = 'Line ' . $line . ': expected exactly three columns.';
        continue;
    }
    $coursekey = trim((string)$columns[0]);
    $cohortkey = trim((string)$columns[1]);
    $rolekey = trim((string)$columns[2]);
    if ($coursekey === '' || $cohortkey === '' || $rolekey === '') {
        $errors[] = 'Line ' . $line . ': all three columns are required.';
        continue;
    }
    $key = $coursekey . "\0" . $cohortkey . "\0" . $rolekey;
    if (isset($seen[$key])) {
        $errors[] = 'Line ' . $line . ': duplicate course/cohort/role mapping.';
        continue;
    }
    $seen[$key] = true;
    $rows[] = [
        'line' => $line,
        'course' => $coursekey,
        'cohort' => $cohortkey,
        'role' => $rolekey,
    ];
}
fclose($handle);
if (!$rows && !$errors) {
    cli_error('The CSV contains no mapping rows.');
}

$validated = [];
foreach ($rows as $row) {
    $course = $DB->get_record_sql('SELECT * FROM {course} WHERE shortname = :shortname AND id <> :siteid', [\n        'shortname' => $row['course'],\n        'siteid' => SITEID,\n    ]);
    if (!$course) {
        $errors[] = 'Line ' . $row['line'] . ': unknown course shortname ' . $row['course'] . '.';
        continue;
    }
    $cohort = $DB->get_record('cohort', [
        'idnumber' => $row['cohort'],
        'contextid' => $systemcontext->id,
    ]);
    if (!$cohort) {
        $errors[] = 'Line ' . $row['line'] . ': unknown system cohort idnumber ' . $row['cohort'] . '.';
        continue;
    }
    if (!empty($cohort->component)) {
        $errors[] = 'Line ' . $row['line'] . ': cohort ' . $row['cohort']
            . ' is managed by an external component.';
        continue;
    }
    $role = $DB->get_record('role', ['shortname' => $row['role']]);
    if (!$role) {
        $errors[] = 'Line ' . $row['line'] . ': unknown role shortname ' . $row['role'] . '.';
        continue;
    }

    $coursecontext = context_course::instance($course->id);
    if (!has_capability('moodle/course:enrolconfig', $coursecontext) ||
            !has_capability('enrol/cohort:config', $coursecontext)) {
        $errors[] = 'Line ' . $row['line'] . ': cohort enrolment configuration is not permitted in course '
            . $row['course'] . '.';
        continue;
    }

    $existing = $DB->record_exists('enrol', [
        'enrol' => 'cohort',
        'courseid' => $course->id,
        'customint1' => $cohort->id,
        'roleid' => $role->id,
    ]);

    $validated[] = [
        'line' => $row['line'],
        'course' => $course,
        'cohort' => $cohort,
        'role' => $role,
        'existing' => $existing,
    ];
}

if ($errors) {
    cli_writeln('Validation failed; no enrolment instances were created:');
    foreach ($errors as $error) {
        cli_writeln(' - ' . $error);
    }
    exit(1);
}

$createcount = 0;
$existingcount = 0;
foreach ($validated as $item) {
    if ($item['existing']) {
        $existingcount++;
        cli_writeln('EXISTS: ' . $item['course']->shortname . ' <- ' .
            $item['cohort']->idnumber . ' (' . $item['role']->shortname . ')');
    } else {
        $createcount++;
        cli_writeln('CREATE: ' . $item['course']->shortname . ' <- ' .
            $item['cohort']->idnumber . ' (' . $item['role']->shortname . ')');
    }
}
cli_writeln('Mappings validated: ' . count($validated));
cli_writeln('New enrolment instances: ' . $createcount);
cli_writeln('Already configured (unchanged): ' . $existingcount);

if (empty($options['apply'])) {
    cli_writeln('PREVIEW ONLY: no changes made. Re-run with --apply only after reviewing the mapping.');
    exit(0);
}

$plugin = enrol_get_plugin('cohort');
if (!$plugin) {
    cli_error('Unable to load Moodle cohort enrolment plugin.');
}

try {
    $transaction = $DB->start_delegated_transaction();
    $created = 0;
    foreach ($validated as $item) {
        if ($item['existing']) {
            continue;
        }
        $plugin->add_custom_instance($item['course'], [
            'status' => ENROL_INSTANCE_ENABLED,
            'name' => 'Online Institute: ' . $item['cohort']->name,
            'customint1' => $item['cohort']->id,
            'roleid' => $item['role']->id,
        ]);
        $created++;
    }
    $transaction->allow_commit();
    cli_writeln('Completed. New cohort enrolment instances: ' . $created . '.');
    cli_writeln('Moodle cohort enrolment synchronisation may now enrol members of the mapped cohorts into these courses.');
    cli_writeln('Existing enrolment instances were not changed or deleted.');
} catch (Throwable $e) {
    cli_error('Configuration failed; database transaction rolled back: ' . $e->getMessage());
}
