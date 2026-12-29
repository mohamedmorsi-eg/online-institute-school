<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Provision an isolated synthetic teacher/learner live-class test fixture.
 *
 * Default mode is preview-only. --apply creates only the explicitly marked
 * synthetic users, one isolated test category/course, and their course
 * enrolments. It never edits or deletes existing users, courses, roles, or
 * enrolments. Existing name/idnumber collisions cause a hard stop.
 *
 * Generated passwords are written once to a private file in moodledata
 * (0600 permissions); they are never printed or stored in the repository.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/user/lib.php');

list($options, $unrecognized) = cli_get_params([
    'apply' => false,
    'help' => false,
], [
    'a' => 'apply',
    'h' => 'help',
]);

$usage = "Provision an isolated synthetic live-class test fixture.\n\n"
    . "Usage: php provision_live_class_test.php [--apply]\n"
    . "Without --apply, performs validation and preview only.\n"
    . "With --apply, creates only the marked synthetic test records.\n"
    . "Credentials are saved outside the repository in moodledata with 0600 permissions.\n"
    . "The command never changes role definitions or existing user/course records.\n";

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

$categoryidnumber = 'OI-TEST-LIVE-CLASS';
$courseidnumber = 'OI-LIVE-CLASS-TEST';
$courseshortname = 'OI-LIVE-CLASS-TEST';
$credentialpath = $CFG->dataroot . '/local_onlineinstitute-live-class-credentials.json';

$definitions = [
    'teacher' => [
        'username' => 'oi_live_teacher',
        'email' => 'oi-live-teacher@example.invalid',
        'idnumber' => 'OI-SYNTHETIC-LIVE-TEACHER',
        'firstname' => 'Online Institute',
        'lastname' => 'Test Teacher',
        'role' => 'oi_teacher',
        'archetype' => 'editingteacher',
    ],
    'learner' => [
        'username' => 'oi_live_student',
        'email' => 'oi-live-student@example.invalid',
        'idnumber' => 'OI-SYNTHETIC-LIVE-STUDENT',
        'firstname' => 'Online Institute',
        'lastname' => 'Test Learner',
        'role' => 'oi_learner',
        'archetype' => 'student',
    ],
];

$errors = [];
$category = $DB->get_record('course_categories', ['idnumber' => $categoryidnumber]);
if ($category && ($category->name !== 'OI Live Class Test' || (int)$category->parent !== 0)) {
    $errors[] = 'The test category idnumber already exists with unexpected details; it was not changed.';
}

$course = $DB->get_record('course', ['idnumber' => $courseidnumber]);
if ($course && ($course->shortname !== $courseshortname ||
        $course->fullname !== 'Online Institute - Live Class Test' ||
        ($category && (int)$course->category !== (int)$category->id))) {
    $errors[] = 'The test course idnumber already exists with unexpected details; it was not changed.';
}
if ($course && !$category) {
    $coursecategory = $DB->get_record('course_categories', ['id' => $course->category]);
    if (!$coursecategory || $coursecategory->idnumber !== $categoryidnumber) {
        $errors[] = 'The existing test course is not inside the dedicated test category; no changes were made.';
    } else {
        $category = $coursecategory;
    }
}

$roles = [];
$users = [];
$existingusercount = 0;
$newusercount = 0;
foreach ($definitions as $kind => $definition) {
    $role = $DB->get_record('role', ['shortname' => $definition['role']]);
    if (!$role) {
        $errors[] = 'Required role ' . $definition['role'] . ' is missing. Run the role provisioning audit first.';
    } else if ($role->archetype !== $definition['archetype']) {
        $errors[] = 'Role ' . $definition['role'] . ' has an unexpected archetype; no role changes were made.';
    } else {
        $roles[$kind] = $role;
    }

    $user = $DB->get_record('user', [
        'username' => $definition['username'],
        'mnethostid' => $CFG->mnet_localhost_id,
    ]);
    if ($user) {
        if ((int)$user->deleted === 1 || $user->idnumber !== $definition['idnumber'] ||
                $user->email !== $definition['email'] || $user->auth !== 'manual') {
            $errors[] = 'Username ' . $definition['username']
                . ' exists but is not the expected synthetic account; it was not changed.';
        } else {
            $users[$kind] = $user;
            $existingusercount++;
        }
    } else {
        if ($DB->record_exists('user', ['idnumber' => $definition['idnumber']])) {
            $errors[] = 'Synthetic user idnumber collision for ' . $definition['username'] . '.';
        }
        if ($DB->record_exists('user', ['email' => $definition['email']])) {
            $errors[] = 'Synthetic user email collision for ' . $definition['username'] . '.';
        }
        $newusercount++;
    }
}

if ($existingusercount > 0 && !is_readable($credentialpath)) {
    $errors[] = 'At least one synthetic account already exists but its private credential file is missing. '
        . 'No password will be reset or guessed; recover/reset it through Moodle administration first.';
}
if ($newusercount > 0 && file_exists($credentialpath)) {
    $errors[] = 'A credential file already exists while one or more synthetic accounts are missing. '
        . 'It will not be overwritten.';
}

if ($course) {
    $enrolments = $DB->get_records_sql(
        "SELECT DISTINCT ue.userid
           FROM {user_enrolments} ue
           JOIN {enrol} e ON e.id = ue.enrolid
          WHERE e.courseid = :courseid",
        ['courseid' => $course->id]
    );
    $allowedids = [];
    foreach ($users as $user) {
        $allowedids[(int)$user->id] = true;
    }
    foreach ($enrolments as $enrolment) {
        if (!isset($allowedids[(int)$enrolment->userid])) {
            $errors[] = 'The dedicated test course already contains a non-fixture enrolment; '
                . 'the script will not modify or remove it.';
            break;
        }
    }
}

if ($errors) {
    cli_writeln('Preflight failed; no changes were made:');
    foreach (array_unique($errors) as $error) {
        cli_writeln(' - ' . $error);
    }
    exit(1);
}

cli_writeln('LIVE CLASS TEST FIXTURE — PREFLIGHT');
cli_writeln('Category: ' . $categoryidnumber . ($category ? ' (exists; unchanged)' : ' (will be created)'));
cli_writeln('Course: ' . $courseidnumber . ($course ? ' (exists; unchanged)' : ' (will be created)'));
foreach ($definitions as $kind => $definition) {
    cli_writeln(ucfirst($kind) . ': ' . $definition['username']
        . (isset($users[$kind]) ? ' (exists; unchanged)' : ' (will be created)'));
    cli_writeln('Role assignment: ' . $definition['role']);
}
cli_writeln('New synthetic users: ' . $newusercount);
cli_writeln('Existing synthetic users: ' . $existingusercount);
cli_writeln('No existing user, course, category, role definition, or enrolment will be overwritten or deleted.');

if (empty($options['apply'])) {
    cli_writeln('PREVIEW ONLY: no changes made. Review this output, then rerun with --apply.');
    exit(0);
}

if (!enrol_is_enabled('manual')) {
    cli_error('Manual enrolment is disabled. No fixture records were created.');
}
$manualplugin = enrol_get_plugin('manual');
if (!$manualplugin) {
    cli_error('Unable to load Moodle manual enrolment plugin. No fixture records were created.');
}

$createdcredentials = [];
$credentialtemp = null;
try {
    $transaction = $DB->start_delegated_transaction();

    if (!$category) {
        $category = core_course_category::create([
            'name' => 'OI Live Class Test',
            'parent' => 0,
            'idnumber' => $categoryidnumber,
            'description' => 'Isolated synthetic test category for Online Institute live-class acceptance.',
            'descriptionformat' => FORMAT_PLAIN,
            'visible' => 1,
        ]);
        cli_writeln('Created isolated test category.');
    }

    if (!$course) {
        $course = create_course((object)[
            'category' => $category->id,
            'fullname' => 'Online Institute - Live Class Test',
            'shortname' => $courseshortname,
            'idnumber' => $courseidnumber,
            'summary' => 'Synthetic-only course for testing teacher/learner BigBlueButton live classes.',
            'summaryformat' => FORMAT_PLAIN,
            'format' => 'topics',
            'numsections' => 4,
            'visible' => 1,
        ]);
        cli_writeln('Created isolated live-class test course.');
    }

    foreach ($definitions as $kind => $definition) {
        if (isset($users[$kind])) {
            continue;
        }

        $password = generate_password(24);
        $userrecord = (object)[
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'username' => $definition['username'],
            'password' => $password,
            'firstname' => $definition['firstname'],
            'lastname' => $definition['lastname'],
            'email' => $definition['email'],
            'idnumber' => $definition['idnumber'],
            'lang' => 'ar',
            'timezone' => '99',
            'maildisplay' => 0,
            'description' => 'Synthetic Online Institute live-class acceptance account. No real person data.',
        ];
        $userid = user_create_user($userrecord, true, false);
        $users[$kind] = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
        $createdcredentials[$kind] = [
            'username' => $definition['username'],
            'password' => $password,
            'course' => $courseshortname,
            'role' => $definition['role'],
        ];
        cli_writeln('Created synthetic ' . $kind . ' account.');
    }

    $instances = $DB->get_records('enrol', [
        'courseid' => $course->id,
        'enrol' => 'manual',
        'status' => ENROL_INSTANCE_ENABLED,
    ]);
    if (count($instances) > 1) {
        throw new RuntimeException('More than one enabled manual enrolment instance exists in the test course.');
    }
    if (!$instances) {
        $instanceid = $manualplugin->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
        $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
        cli_writeln('Created an enabled manual enrolment instance for the isolated test course.');
    } else {
        $instance = reset($instances);
    }

    $coursecontext = context_course::instance($course->id);
    foreach ($definitions as $kind => $definition) {
        $user = $users[$kind];
        $role = $roles[$kind];
        $enrolment = $DB->get_record('user_enrolments', [
            'enrolid' => $instance->id,
            'userid' => $user->id,
        ]);
        $roleassignment = $DB->get_record('role_assignments', [
            'roleid' => $role->id,
            'contextid' => $coursecontext->id,
            'userid' => $user->id,
        ]);

        if ($enrolment && (!$roleassignment || (int)$enrolment->status !== ENROL_USER_ACTIVE)) {
            throw new RuntimeException('Existing enrolment for ' . $definition['username']
                . ' is not in the expected active role state; it was not changed.');
        }
        if (!$enrolment && $roleassignment) {
            throw new RuntimeException('A conflicting course role assignment already exists for '
                . $definition['username'] . '; it was not changed.');
        }
        if (!$enrolment) {
            $manualplugin->enrol_user(
                $instance,
                $user->id,
                $role->id,
                0,
                0,
                ENROL_USER_ACTIVE
            );
            cli_writeln('Enrolled ' . $definition['username'] . ' as ' . $definition['role'] . '.');
        }
    }

    if ($createdcredentials) {
        $payload = [
            'created_at' => gmdate('c'),
            'warning' => 'Synthetic test credentials only. Keep this file private and delete it after the test.',
            'accounts' => $createdcredentials,
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Unable to encode the private credential file.');
        }
        $credentialtemp = $credentialpath . '.tmp-' . bin2hex(random_bytes(6));
        if (file_put_contents($credentialtemp, $json . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the private credential file in moodledata.');
        }
        chmod($credentialtemp, 0600);
        if (!rename($credentialtemp, $credentialpath)) {
            throw new RuntimeException('Unable to finalize the private credential file in moodledata.');
        }
        chmod($credentialpath, 0600);
    }

    $transaction->allow_commit();
    cli_writeln('');
    cli_writeln('SUCCESS: isolated synthetic live-class fixture is ready.');
    cli_writeln('Course shortname: ' . $course->shortname);
    cli_writeln('Teacher username: ' . $definitions['teacher']['username']);
    cli_writeln('Learner username: ' . $definitions['learner']['username']);
    if ($createdcredentials) {
        cli_writeln('Private credentials file: ' . $credentialpath);
        cli_writeln('File permissions: 0600. Passwords were not printed.');
    } else {
        cli_writeln('Existing synthetic account passwords were not reset.');
    }
    cli_writeln('No BigBlueButton activity or server settings were created or changed.');
} catch (Throwable $e) {
    if ($credentialtemp && file_exists($credentialtemp)) {
        @unlink($credentialtemp);
    }
    if (file_exists($credentialpath) && $createdcredentials) {
        @unlink($credentialpath);
    }
    cli_error('Fixture provisioning failed; database transaction rolled back: ' . $e->getMessage());
}
