<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Preview or provision the 14 Online Institute system-level grade cohorts.
 *
 * Default mode is read-only. Pass --apply to create missing cohorts.
 * Existing cohorts and all cohort memberships are left unchanged.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/cohort/lib.php');

$longoptions = [
    'apply' => false,
    'help' => false,
];
[$options, $unrecognized] = cli_get_params($longoptions, ['h' => 'help']);
if ($unrecognized) {
    cli_error('Unknown option(s): ' . implode(', ', $unrecognized));
}
if (!empty($options['help'])) {
    cli_writeln('Usage: php provision_grade_cohorts.php [--apply] [--help]');
    cli_writeln('Default mode previews missing cohorts. --apply creates missing cohorts.');
    exit(0);
}

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\\core\\session\\manager::set_user(reset($admins));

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

$todo = [];
$existing = 0;
$conflicts = [];

foreach ($grades as $grade) {
    $matches = $DB->get_records('cohort', [
        'idnumber' => $grade['idnumber'],
        'contextid' => $systemcontext->id,
    ], 'id ASC');

    if (count($matches) > 1) {
        $conflicts[] = $grade['idnumber'] . ': duplicate system cohorts use this idnumber.';
        continue;
    }

    if ($matches) {
        $cohort = reset($matches);
        if ($cohort->name !== $grade['name']) {
            $conflicts[] = $grade['idnumber'] . ': existing cohort name differs; left untouched.';
        } else if (!empty($cohort->component)) {
            $conflicts[] = $grade['idnumber'] . ': existing cohort is managed by component ' .
                $cohort->component . '; left untouched.';
        } else {
            cli_writeln('[EXISTS] ' . $grade['idnumber'] . ' | ' . $grade['name']);
            $existing++;
        }
        continue;
    }

    if ($DB->record_exists('cohort', [
        'name' => $grade['name'],
        'contextid' => $systemcontext->id,
    ])) {
        $conflicts[] = $grade['idnumber'] . ': same name exists with a different idnumber; left untouched.';
        continue;
    }

    $todo[] = $grade;
    cli_writeln('[MISSING] ' . $grade['idnumber'] . ' | ' . $grade['name']);
}

if ($conflicts) {
    cli_writeln('');
    foreach ($conflicts as $conflict) {
        cli_writeln('[CONFLICT] ' . $conflict);
    }
    cli_error('Preflight found conflicts. Nothing was created; resolve them manually first.');
}

cli_writeln('');
cli_writeln('Expected cohorts: ' . count($grades));
cli_writeln('Already present: ' . $existing);
cli_writeln('Missing to create: ' . count($todo));

if (empty($options['apply'])) {
    cli_writeln('PREVIEW ONLY: no Moodle records were created or changed.');
    cli_writeln('Review this output, then rerun with --apply to create only the missing cohorts.');
    exit(0);
}

$transaction = $DB->start_delegated_transaction();
$created = 0;
try {
    foreach ($todo as $grade) {
        $cohort = (object)[
            'name' => $grade['name'],
            'idnumber' => $grade['idnumber'],
            'description' => 'مجموعة طلاب الصف ضمن المعهد أونلاين.',
            'descriptionformat' => FORMAT_PLAIN,
            'contextid' => $systemcontext->id,
        ];
        cohort_add_cohort($cohort);
        cli_writeln('[CREATED] ' . $grade['idnumber'] . ' | ' . $grade['name']);
        $created++;
    }
    $transaction->allow_commit();
} catch (Throwable $e) {
    $transaction->rollback($e);
}

cli_writeln('');
cli_writeln('Provisioning completed.');
cli_writeln('Created: ' . $created . '; already present: ' . $existing . '.');
cli_writeln('No users were added to cohorts and no existing cohorts or memberships were changed.');
