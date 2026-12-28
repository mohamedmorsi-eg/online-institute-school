<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Preview-first CSV enrolment of existing local learners and teachers into courses.
 *
 * CSV columns: course_shortname,username,role_shortname
 * Only the Online Institute oi_learner and oi_teacher roles are accepted.
 * The command uses an existing enabled manual enrolment instance; it never creates
 * users, enrolment instances, changes existing enrolments, or unenrols anyone.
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

$usage = "Preview-first enrolment of existing local users into existing courses.\n\n"
    . "Usage: php enrol_users.php --file=/absolute/path/enrolments.csv [--apply]\n"
    . "CSV header: course_shortname,username,role_shortname\n"
    . "Allowed roles: oi_learner, oi_teacher\n"
    . "Without --apply, the command validates and previews only.\n"
    . "Applying adds enrolments through an existing enabled manual enrolment instance.\n"
    . "It never creates accounts/instances, changes existing enrolments, or unenrols users.\n";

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
require_capability('moodle/site:config', $systemcontext);

if (!enrol_is_enabled('manual')) {
    cli_error('The manual enrolment plugin is disabled.');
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
if ($header !== ['course_shortname', 'username', 'role_shortname']) {
    fclose($handle);
    cli_error('CSV header must be exactly: course_shortname,username,role_shortname');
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
    $username = trim((string)$columns[1]);
    $rolekey = trim((string)$columns[2]);
    if ($coursekey === '' || $username === '' || $rolekey === '') {
        $errors[] = 'Line ' . $line . ': all three columns are required.';
        continue;
    }
    if (!in_array($rolekey, ['oi_learner', 'oi_teacher'], true)) {
        $errors[] = 'Line ' . $line . ': role must be oi_learner or oi_teacher.';
        continue;
    }
    $key = $coursekey . "\0" . $username . "\0" . $rolekey;
    if (isset($seen[$key])) {
        $errors[] = 'Line ' . $line . ': duplicate course/user/role mapping.';
        continue;
    }
    $seen[$key] = true;
    $rows[] = [
        'line' => $line,
        'course' => $coursekey,
        'username' => $username,
        'role' => $rolekey,
    ];
}
fclose($handle);

if (!$rows && !$errors) {
    cli_error('The CSV contains no enrolment rows.');
}

$validated = [];
foreach ($rows as $row) {
    $course = $DB->get_record('course', [
        'shortname' => $row['course'],
    ]);
    if (!$course || (int)$course->id === SITEID) {
        $errors[] = 'Line ' . $row['line'] . ': unknown course shortname ' . $row['course'] . '.';
        continue;
    }

    $user = $DB->get_record('user', [
        'username' => $row['username'],
        'mnethostid' => $CFG->mnet_localhost_id,
    ]);
    if (!$user || (int)$user->deleted === 1 || (int)$user->suspended === 1 ||
            $user->username === 'guest' || $user->auth === 'nologin' || is_siteadmin($user)) {
        $errors[] = 'Line ' . $row['line'] . ': username ' . $row['username']
            . ' is not an eligible active local learner/teacher account.';
        continue;
    }

    $role = $DB->get_record('role', ['shortname' => $row['role']]);
    if (!$role) {
        $errors[] = 'Line ' . $row['line'] . ': role ' . $row['role'] . ' is not provisioned.';
        continue;
    }

    $coursecontext = context_course::instance($course->id);
    if (!has_capability('moodle/course:enrolconfig', $coursecontext) ||
            !has_capability('enrol/manual:enrol', $coursecontext)) {
        $errors[] = 'Line ' . $row['line'] . ': manual enrolment is not permitted in course '
            . $row['course'] . '.';
        continue;
    }

    $instances = $DB->get_records('enrol', [
        'courseid' => $course->id,
        'enrol' => 'manual',
        'status' => ENROL_INSTANCE_ENABLED,
    ]);
    if (count($instances) !== 1) {
        $errors[] = 'Line ' . $row['line'] . ': course ' . $row['course']
            . ' must have exactly one enabled manual enrolment instance; found ' . count($instances) . '.';
        continue;
    }
    $instance = reset($instances);

    $existing = $DB->record_exists('user_enrolments', [
        'enrolid' => $instance->id,
        'userid' => $user->id,
    ]);

    $validated[] = [
        'line' => $row['line'],
        'course' => $course,
        'user' => $user,
        'role' => $role,
        'instance' => $instance,
        'existing' => $existing,
    ];
}

if ($errors) {
    cli_writeln('Validation failed; no enrolments were created:');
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
        cli_writeln('EXISTS: ' . $item['user']->username . ' -> ' .
            $item['course']->shortname . ' (' . $item['role']->shortname . ')');
    } else {
        $createcount++;
        cli_writeln('ENROL: ' . $item['user']->username . ' -> ' .
            $item['course']->shortname . ' (' . $item['role']->shortname . ')');
    }
}
cli_writeln('Rows validated: ' . count($validated));
cli_writeln('New enrolments: ' . $createcount);
cli_writeln('Already enrolled via manual instance (unchanged): ' . $existingcount);

if (empty($options['apply'])) {
    cli_writeln('PREVIEW ONLY: no changes made. Re-run with --apply only after reviewing the output.');
    exit(0);
}

$manualplugin = enrol_get_plugin('manual');
if (!$manualplugin) {
    cli_error('Unable to load Moodle manual enrolment plugin.');
}

try {
    $transaction = $DB->start_delegated_transaction();
    $created = 0;
    foreach ($validated as $item) {
        if ($item['existing']) {
            continue;
        }
        $manualplugin->enrol_user(
            $item['instance'],
            $item['user']->id,
            $item['role']->id,
            0,
            0,
            ENROL_USER_ACTIVE
        );
        $created++;
    }
    $transaction->allow_commit();
    cli_writeln('Completed. New manual enrolments: ' . $created . '.');
    cli_writeln('Existing enrolments were not changed; no users were unenrolled.');
} catch (Throwable $e) {
    cli_error('Enrolment failed; database transaction rolled back: ' . $e->getMessage());
}
