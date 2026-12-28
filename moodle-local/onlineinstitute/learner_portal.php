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
echo $OUTPUT->footer();
