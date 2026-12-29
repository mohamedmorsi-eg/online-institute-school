<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only integrity audit for Online Institute timetable events.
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

$sql = "SELECT e.id, e.courseid, e.timestart, e.timeduration,
               c.id AS existingcourse, c.category, cat.idnumber AS categoryidnumber
          FROM {event} e
     LEFT JOIN {course} c ON c.id = e.courseid
     LEFT JOIN {course_categories} cat ON cat.id = c.category
         WHERE e.component = :component
           AND e.eventtype = :eventtype
      ORDER BY e.id ASC";
$records = $DB->get_records_sql($sql, [
    'component' => 'local_onlineinstitute',
    'eventtype' => 'lesson',
]);

cli_writeln('Online Institute timetable event audit (READ ONLY)');
cli_writeln('=================================================');
$issues = 0;
foreach ($records as $record) {
    $problems = [];
    if ($record->existingcourse === null || (int)$record->courseid === SITEID) {
        $problems[] = 'missing-or-invalid-course';
    } else if (strpos((string)$record->categoryidnumber, 'OI-') !== 0) {
        $problems[] = 'course-outside-institute-category';
    }
    if ((int)$record->timestart <= 0) {
        $problems[] = 'invalid-start-time';
    }
    if ((int)$record->timeduration <= 0 || (int)$record->timeduration > 4 * HOURSECS) {
        $problems[] = 'invalid-duration';
    }
    if ($problems) {
        $issues++;
        cli_writeln('[ISSUE] Event ID ' . $record->id . ': ' . implode(', ', $problems));
    }
}

$overlapsql = "SELECT firstevent.id AS firstid, secondevent.id AS secondid
                 FROM {event} firstevent
                 JOIN {event} secondevent
                   ON secondevent.courseid = firstevent.courseid
                  AND secondevent.id > firstevent.id
                  AND firstevent.timestart < (secondevent.timestart + secondevent.timeduration)
                  AND (firstevent.timestart + firstevent.timeduration) > secondevent.timestart
                WHERE firstevent.component = :firstcomponent
                  AND firstevent.eventtype = :firsttype
                  AND secondevent.component = :secondcomponent
                  AND secondevent.eventtype = :secondtype
             ORDER BY firstevent.id ASC";
$overlaps = $DB->get_records_sql($overlapsql, [
    'firstcomponent' => 'local_onlineinstitute',
    'firsttype' => 'lesson',
    'secondcomponent' => 'local_onlineinstitute',
    'secondtype' => 'lesson',
]);
foreach ($overlaps as $overlap) {
    $issues++;
    cli_writeln('[ISSUE] Overlapping lesson event IDs ' . $overlap->firstid . ' and ' . $overlap->secondid);
}

cli_writeln('');
cli_writeln('Timetable events checked: ' . count($records));
cli_writeln('Overlapping pairs found: ' . count($overlaps));
cli_writeln('Issues found: ' . $issues);
cli_writeln('No Moodle records were created, changed, or deleted.');

exit($issues > 0 ? 1 : 0);
