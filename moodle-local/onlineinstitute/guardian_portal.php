<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');

require_login();

$systemcontext = context_system::instance();
$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/onlineinstitute/guardian_portal.php'));
$PAGE->set_pagelayout('mydashboard');
$PAGE->set_title(get_string('guardianportal', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('guardianportal', 'local_onlineinstitute'));

$children = $DB->get_records_sql(
    "SELECT l.id, l.firstname, l.lastname
       FROM {local_oi_guardian} rel
       JOIN {user} l ON l.id = rel.learnerid
      WHERE rel.guardianid = :guardianid
        AND rel.verificationstatus = :verified
        AND l.deleted = 0
        AND l.suspended = 0
   ORDER BY l.lastname ASC, l.firstname ASC",
    [
        'guardianid' => $USER->id,
        'verified' => 'verified',
    ]
);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('guardianportal', 'local_onlineinstitute'));
echo $OUTPUT->notification(get_string('guardianportalprivacy', 'local_onlineinstitute'), 'info');

if (!$children) {
    echo $OUTPUT->notification(get_string('guardianportalnochildren', 'local_onlineinstitute'), 'info');
    echo $OUTPUT->footer();
    exit;
}

foreach ($children as $child) {
    echo $OUTPUT->heading(fullname($child), 3);

    $now = time();
    $sql = "SELECT DISTINCT c.id, c.fullname, c.shortname, c.completion,
                   cc.timecompleted
              FROM {course} c
              JOIN {enrol} e
                ON e.courseid = c.id
               AND e.enrol = :enroltype
               AND e.status = :enrolenabled
              JOIN {cohort} ch
                ON ch.id = e.customint1
               AND " . $DB->sql_like('ch.idnumber', ':cohortprefix') . "
              JOIN {cohort_members} cm
                ON cm.cohortid = ch.id
               AND cm.userid = :cohortmemberid
              JOIN {user_enrolments} ue
                ON ue.enrolid = e.id
               AND ue.userid = :enroluserid
               AND ue.status = :userenabled
               AND ue.timestart <= :nowstart
               AND (ue.timeend = 0 OR ue.timeend > :nowend)
              JOIN {course_categories} cat
                ON cat.id = c.category
               AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
         LEFT JOIN {course_completions} cc
                ON cc.course = c.id
               AND cc.userid = :completionuserid
             WHERE c.id <> :siteid
               AND c.visible = 1
          ORDER BY c.fullname ASC";
    $courses = $DB->get_records_sql($sql, [
        'enroltype' => 'cohort',
        'enrolenabled' => ENROL_INSTANCE_ENABLED,
        'cohortprefix' => $DB->sql_like_escape('OI-COHORT-') . '%',
        'cohortmemberid' => $child->id,
        'enroluserid' => $child->id,
        'userenabled' => ENROL_USER_ACTIVE,
        'nowstart' => $now,
        'nowend' => $now,
        'categoryprefix' => $DB->sql_like_escape('OI-') . '%',
        'completionuserid' => $child->id,
        'siteid' => SITEID,
    ]);

    if (!$courses) {
        echo $OUTPUT->notification(get_string('guardianportalnocourses', 'local_onlineinstitute'), 'info');
        continue;
    }

    $table = new html_table();
    $table->attributes['class'] = 'generaltable table table-striped';
    $table->head = [
        get_string('course'),
        get_string('guardianportalcompletion', 'local_onlineinstitute'),
    ];

    foreach ($courses as $course) {
        if ((int)$course->completion === 0) {
            $status = get_string('guardianportalnottracked', 'local_onlineinstitute');
        } else if (!empty($course->timecompleted)) {
            $status = get_string('guardianportalcompleted', 'local_onlineinstitute');
        } else {
            $status = get_string('guardianportalinprogress', 'local_onlineinstitute');
        }

        $table->data[] = [
            format_string($course->fullname),
            $status,
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
