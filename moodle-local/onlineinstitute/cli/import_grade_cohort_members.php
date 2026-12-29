<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Validate and optionally import users into existing Online Institute grade cohorts.
 *
 * CSV columns: cohort_idnumber,username
 * Default mode is a read-only preview. --apply is required to add memberships.
 * The command never creates cohorts/users, removes memberships, or enrols users in courses.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/cohort/lib.php');

list($options, $unrecognized) = cli_get_params([
    'file' => '',
    'apply' => false,
    'help' => false,
], [
    'f' => 'file',
    'a' => 'apply',
    'h' => 'help',
]);

$usage = "Import grade cohort memberships from a CSV file.\n\n"
    . "Usage: php import_grade_cohort_members.php --file=/absolute/path/members.csv [--apply]\n"
    . "CSV header: cohort_idnumber,username\n"
    . "Without --apply, the command validates and previews only.\n";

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
require_capability('moodle/cohort:manage', $systemcontext);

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

if ($header !== ['cohort_idnumber', 'username']) {
    fclose($handle);
    cli_error('CSV header must be exactly: cohort_idnumber,username');
}

$rows = [];
$seen = [];
$line = 1;
$errors = [];

while (($columns = fgetcsv($handle)) !== false) {
    $line++;
    if ($columns === [null] || $columns === []) {
        continue;
    }
    if (count($columns) !== 2) {
        $errors[] = 'Line ' . $line . ': expected exactly two columns.';
        continue;
    }

    $cohortidnumber = trim((string)$columns[0]);
    $username = trim((string)$columns[1]);
    if ($cohortidnumber === '' || $username === '') {
        $errors[] = 'Line ' . $line . ': cohort_idnumber and username are required.';
        continue;
    }

    $key = $cohortidnumber . "\0" . $username;
    if (isset($seen[$key])) {
        $errors[] = 'Line ' . $line . ': duplicate cohort/user pair.';
        continue;
    }
    $seen[$key] = true;
    $rows[] = [
        'line' => $line,
        'cohortidnumber' => $cohortidnumber,
        'username' => $username,
    ];
}
fclose($handle);

if (!$rows && !$errors) {
    cli_error('The CSV contains no membership rows.');
}

// Resolve every row before writing anything. Only system-level, locally managed
// cohorts and active local accounts are eligible.
$validated = [];
foreach ($rows as $row) {
    $cohort = $DB->get_record('cohort', [
        'idnumber' => $row['cohortidnumber'],
        'contextid' => $systemcontext->id,
    ]);
    if (!$cohort) {
        $errors[] = 'Line ' . $row['line'] . ': unknown system cohort idnumber '
            . $row['cohortidnumber'] . '.';
        continue;
    }
    if (!empty($cohort->component)) {
        $errors[] = 'Line ' . $row['line'] . ': cohort ' . $row['cohortidnumber']
            . ' is managed by an external component and cannot be changed.';
        continue;
    }

    $user = $DB->get_record('user', [
        'username' => $row['username'],
        'deleted' => 0,
        'mnethostid' => $CFG->mnet_localhost_id,
    ]);
    if (!$user || !empty($user->suspended) || $user->username === 'guest' ||
            $user->auth === 'nologin' || is_siteadmin($user)) {
        $errors[] = 'Line ' . $row['line'] . ': username ' . $row['username']
            . ' is not an eligible active local learner account (guest, no-login, and site-admin accounts are excluded).';
        continue;
    }

    $validated[] = [
        'cohort' => $cohort,
        'user' => $user,
        'line' => $row['line'],
    ];
}

if ($errors) {
    cli_writeln('Validation failed; no memberships were changed:');
    foreach ($errors as $error) {
        cli_writeln(' - ' . $error);
    }
    exit(1);
}

$additions = 0;
$already = 0;
foreach ($validated as $item) {
    if (cohort_is_member($item['cohort']->id, $item['user']->id)) {
        $already++;
    } else {
        $additions++;
    }
}

cli_writeln('Validated rows: ' . count($validated));
cli_writeln('New memberships: ' . $additions);
cli_writeln('Already members (unchanged): ' . $already);

if (empty($options['apply'])) {
    cli_writeln('PREVIEW ONLY: no data was changed. Re-run with --apply to add the listed memberships.');
    exit(0);
}

try {
    $transaction = $DB->start_delegated_transaction();
    $applied = 0;
    foreach ($validated as $item) {
        if (!cohort_is_member($item['cohort']->id, $item['user']->id)) {
            cohort_add_member($item['cohort']->id, $item['user']->id);
            $applied++;
        }
    }
    $transaction->allow_commit();
    cli_writeln('Applied successfully. Added memberships: ' . $applied . '.');
    cli_writeln('No users or cohorts were created; no memberships were removed; no course enrolments were changed.');
} catch (Throwable $e) {
    cli_error('Import failed and the database transaction was rolled back: ' . $e->getMessage());
}
