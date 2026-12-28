<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Provision the institute's course-level learner and teacher role templates.
 *
 * This script only creates missing role definitions. It does not assign roles
 * to users, enrol users in courses, or change existing role permissions.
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

$systemcontext = context_system::instance();
require_capability('moodle/role:manage', $systemcontext);

/**
 * Create a role template if it does not exist.
 *
 * Existing roles are deliberately left unchanged so that local permission
 * customisations are never overwritten by this provisioning command.
 *
 * @param string $name
 * @param string $shortname
 * @param string $description
 * @param string $archetype
 * @return int
 */
function oi_ensure_role(string $name, string $shortname, string $description, string $archetype): int {
    global $DB;

    $existing = $DB->get_record('role', ['shortname' => $shortname]);
    if ($existing) {
        if ($existing->archetype !== $archetype) {
            throw new RuntimeException(
                'Role "' . $shortname . '" already exists with archetype "' .
                $existing->archetype . '", expected "' . $archetype . '". No changes were made.'
            );
        }
        cli_writeln('Already exists (left unchanged): ' . $name . ' [' . $shortname . ']');
        return (int)$existing->id;
    }

    $roleid = create_role($name, $shortname, $description, $archetype);
    cli_writeln('Created role template: ' . $name . ' [' . $shortname . ']');
    return (int)$roleid;
}

try {
    oi_ensure_role(
        get_string('role_learner', 'local_onlineinstitute'),
        'oi_learner',
        get_string('role_learner_desc', 'local_onlineinstitute'),
        'student'
    );

    oi_ensure_role(
        get_string('role_teacher', 'local_onlineinstitute'),
        'oi_teacher',
        get_string('role_teacher_desc', 'local_onlineinstitute'),
        'editingteacher'
    );

    cli_writeln('');
    cli_writeln('Role template provisioning completed.');
    cli_writeln('No users were assigned and no course enrolments were changed.');
    cli_writeln('Review role permissions before assigning either role in a course.');
} catch (Throwable $e) {
    cli_error($e->getMessage());
}
