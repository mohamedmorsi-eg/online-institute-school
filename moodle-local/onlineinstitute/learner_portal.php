<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');
require_login();

$systemcontext = context_system::instance();
$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/onlineinstitute/learner_portal.php'));
$PAGE->set_pagelayout('mydashboard');
$PAGE->set_title(get_string('learnerportal', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('learnerportal', 'local_onlineinstitute'));

$now = time();
$sql = "SELECT DISTINCT c.id, c.fullname, c.shortname, c.completion, cc.timecompleted
          FROM {course} c
          JOIN {course_categories} cat ON cat.id = c.category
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
     LEFT JOIN {course_completions} cc
            ON cc.course = c.id
           AND cc.userid = :completionuserid
         WHERE c.id <> :siteid
           AND c.visible = 1
           AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
      ORDER BY c.fullname ASC";
$courses = $DB->get_records_sql($sql, [
    'contextlevel' => CONTEXT_COURSE,
    'roleuserid' => $USER->id,
    'roleshortname' => 'oi_learner',
    'enrolenabled' => ENROL_INSTANCE_ENABLED,
    'enroluserid' => $USER->id,
    'userenabled' => ENROL_USER_ACTIVE,
    'nowstart' => $now,
    'nowend' => $now,
    'completionuserid' => $USER->id,
    'siteid' => SITEID,
    'categoryprefix' => $DB->sql_like_escape('OI-') . '%',
]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('learnerportal', 'local_onlineinstitute'));
echo $OUTPUT->notification(get_string('learnerportalprivacy', 'local_onlineinstitute'), 'info');

if (!$courses) {
    echo $OUTPUT->notification(get_string('learnerportalnocourses', 'local_onlineinstitute'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->attributes['class'] = 'generaltable table table-striped';
$table->head = [
    get_string('course'),
    get_string('learnerportalcompletion', 'local_onlineinstitute'),
    get_string('actions'),
];

foreach ($courses as $course) {
    if ((int)$course->completion === COMPLETION_TRACKING_NONE) {
        $status = get_string('guardianportalnottracked', 'local_onlineinstitute');
    } else if (!empty($course->timecompleted)) {
        $status = get_string('guardianportalcompleted', 'local_onlineinstitute');
    } else {
        $status = get_string('guardianportalinprogress', 'local_onlineinstitute');
    }

    $courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
    $table->data[] = [
        format_string($course->fullname),
        $status,
        html_writer::link($courseurl, get_string('learnerportalopencourse', 'local_onlineinstitute'),
            ['class' => 'btn btn-primary btn-sm']),
    ];
}

echo html_writer::table($table);

echo $OUTPUT->heading(get_string('liveclasses', 'local_onlineinstitute'), 3);
echo $OUTPUT->notification(get_string('liveclassesintro', 'local_onlineinstitute'), 'info');
echo \\local_onlineinstitute\\local\\live_class_portal::render($courses);


[$courseinsql, $courseparams] = $DB->get_in_or_equal(array_keys($courses), SQL_PARAMS_NAMED, 'learnercourse');
$eventparams = $courseparams + [
    'component' => 'local_onlineinstitute',
    'eventtype' => 'lesson',
    'eventnow' => $now,
];
$eventsql = "SELECT e.id, e.name, e.timestart, e.timeduration, c.fullname
               FROM {event} e
               JOIN {course} c ON c.id = e.courseid
              WHERE e.courseid {$courseinsql}
                AND e.component = :component
                AND e.eventtype = :eventtype
                AND e.visible = 1
                AND e.groupid = 0
                AND e.timestart >= :eventnow
           ORDER BY e.timestart ASC";
$events = $DB->get_records_sql($eventsql, $eventparams, 0, 50);

echo $OUTPUT->heading(get_string('learnerportalupcominglessons', 'local_onlineinstitute'), 3);
if (!$events) {
    echo $OUTPUT->notification(get_string('learnerportalnolessons', 'local_onlineinstitute'), 'info');
} else {
    $eventtable = new html_table();
    $eventtable->attributes['class'] = 'generaltable table table-striped';
    $eventtable->head = [
        get_string('learnerportallessoncourse', 'local_onlineinstitute'),
        get_string('learnerportallessonname', 'local_onlineinstitute'),
        get_string('learnerportallessondate', 'local_onlineinstitute'),
        get_string('learnerportallessontime', 'local_onlineinstitute'),
        get_string('learnerportallessonduration', 'local_onlineinstitute'),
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
