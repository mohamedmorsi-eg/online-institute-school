<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');
require_login();

$systemcontext = context_system::instance();
$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/onlineinstitute/teacher_portal.php'));
$PAGE->set_pagelayout('mydashboard');
$PAGE->set_title(get_string('teacherportal', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('teacherportal', 'local_onlineinstitute'));

$now = time();
$params = [
    'contextlevel' => CONTEXT_COURSE,
    'roleuserid' => $USER->id,
    'roleshortname' => 'oi_teacher',
    'enrolenabled' => ENROL_INSTANCE_ENABLED,
    'enroluserid' => $USER->id,
    'userenabled' => ENROL_USER_ACTIVE,
    'nowstart' => $now,
    'nowend' => $now,
    'siteid' => SITEID,
    'categoryprefix' => $DB->sql_like_escape('OI-') . '%',
];

$coursesql = "SELECT DISTINCT c.id, c.fullname, c.shortname
                FROM {course} c
                JOIN {context} ctx
                  ON ctx.instanceid = c.id
                 AND ctx.contextlevel = :contextlevel
                JOIN {role_assignments} ra
                  ON ra.contextid = ctx.id
                 AND ra.userid = :roleuserid
                JOIN {role} r
                  ON r.id = ra.roleid
                 AND r.shortname = :roleshortname
                JOIN {enrol} e
                  ON e.courseid = c.id
                 AND e.status = :enrolenabled
                JOIN {user_enrolments} ue
                  ON ue.enrolid = e.id
                 AND ue.userid = :enroluserid
                 AND ue.status = :userenabled
                 AND ue.timestart <= :nowstart
                 AND (ue.timeend = 0 OR ue.timeend > :nowend)
                JOIN {course_categories} cat
                  ON cat.id = c.category
               WHERE c.id <> :siteid
                 AND c.visible = 1
                 AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
            ORDER BY c.fullname ASC";
$courses = $DB->get_records_sql($coursesql, $params);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('teacherportal', 'local_onlineinstitute'));
echo $OUTPUT->notification(get_string('teacherportalprivacy', 'local_onlineinstitute'), 'info');

if (!$courses) {
    echo $OUTPUT->notification(get_string('teacherportalnocourses', 'local_onlineinstitute'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$coursetable = new html_table();
$coursetable->attributes['class'] = 'generaltable table table-striped';
$coursetable->head = [get_string('course'), get_string('actions')];
foreach ($courses as $course) {
    $url = new moodle_url('/course/view.php', ['id' => $course->id]);
    $coursetable->data[] = [
        format_string($course->fullname) . ' (' . s($course->shortname) . ')',
        html_writer::link($url, get_string('teacherportalopencourse', 'local_onlineinstitute'),
            ['class' => 'btn btn-primary btn-sm']),
    ];
}
echo $OUTPUT->heading(get_string('teacherportalcourses', 'local_onlineinstitute'), 3);
echo html_writer::table($coursetable);

echo $OUTPUT->heading(get_string('liveclasses', 'local_onlineinstitute'), 3);
echo $OUTPUT->notification(get_string('liveclassesintro', 'local_onlineinstitute'), 'info');
echo \\local_onlineinstitute\\local\\live_class_portal::render($courses);


$eventparams = $params;
$eventparams['component'] = 'local_onlineinstitute';
$eventparams['eventtype'] = 'lesson';
$eventparams['eventnow'] = $now;
$eventsql = "SELECT e.id, e.name, e.timestart, e.timeduration, c.id AS courseid, c.fullname
               FROM {event} e
               JOIN {course} c ON c.id = e.courseid
               JOIN {context} ctx
                 ON ctx.instanceid = c.id
                AND ctx.contextlevel = :contextlevel
               JOIN {role_assignments} ra
                 ON ra.contextid = ctx.id
                AND ra.userid = :roleuserid
               JOIN {role} r
                 ON r.id = ra.roleid
                AND r.shortname = :roleshortname
               JOIN {enrol} en
                 ON en.courseid = c.id
                AND en.status = :enrolenabled
               JOIN {user_enrolments} ue
                 ON ue.enrolid = en.id
                AND ue.userid = :enroluserid
                AND ue.status = :userenabled
                AND ue.timestart <= :nowstart
                AND (ue.timeend = 0 OR ue.timeend > :nowend)
               JOIN {course_categories} cat ON cat.id = c.category
              WHERE e.component = :component
                AND e.eventtype = :eventtype
                AND e.visible = 1
                AND e.timestart >= :eventnow
                AND c.id <> :siteid
                AND c.visible = 1
                AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
           ORDER BY e.timestart ASC";
$events = $DB->get_records_sql($eventsql, $eventparams, 0, 50);

echo $OUTPUT->heading(get_string('teacherportalupcominglessons', 'local_onlineinstitute'), 3);
if (!$events) {
    echo $OUTPUT->notification(get_string('teacherportalnolessons', 'local_onlineinstitute'), 'info');
} else {
    $eventtable = new html_table();
    $eventtable->attributes['class'] = 'generaltable table table-striped';
    $eventtable->head = [
        get_string('course'),
        get_string('schedulelessonname', 'local_onlineinstitute'),
        get_string('scheduledate', 'local_onlineinstitute'),
        get_string('scheduletime', 'local_onlineinstitute'),
        get_string('scheduleduration', 'local_onlineinstitute'),
    ];
    foreach ($events as $event) {
        $eventtable->data[] = [
            format_string($event->fullname),
            format_string($event->name),
            userdate($event->timestart, get_string('strftimedate')),
            userdate($event->timestart, get_string('strftimetime')),
            format_time($event->timeduration),
        ];
    }
    echo html_writer::table($eventtable);
}

echo html_writer::tag('p', html_writer::link(
    new moodle_url('/calendar/view.php', ['view' => 'upcoming']),
    get_string('scheduleopencalendar', 'local_onlineinstitute')
));
echo $OUTPUT->footer();
