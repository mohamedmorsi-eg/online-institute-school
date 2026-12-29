<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');
require_once($CFG->libdir . '/tablelib.php');
require_once($CFG->libdir . '/enrollib.php');

$systemcontext = context_system::instance();
require_login();
require_capability('local/onlineinstitute:viewacademicreports', $systemcontext);

$PAGE->set_url(new moodle_url('/local/onlineinstitute/reports.php'));
$PAGE->set_context($systemcontext);
$PAGE->set_title(get_string('academicreports', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('academicreports', 'local_onlineinstitute'));

$cohorts = $DB->get_records('cohort', [
    'contextid' => $systemcontext->id,
], 'name ASC', 'id, name, idnumber');

$gradecohorts = [];
foreach ($cohorts as $cohort) {
    if (strpos($cohort->idnumber, 'OI-COHORT-') === 0) {
        $gradecohorts[$cohort->id] = $cohort;
    }
}

$selectedcohortid = optional_param('cohortid', 0, PARAM_INT);
if ($selectedcohortid && !isset($gradecohorts[$selectedcohortid])) {
    throw new \moodle_exception('invalidcohort', 'local_onlineinstitute');
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('academicreportsintro', 'local_onlineinstitute'));
echo $OUTPUT->notification(get_string('academicreportsprivacy', 'local_onlineinstitute'), 'info');

if (!$gradecohorts) {
    echo $OUTPUT->notification(get_string('academicreportsnocohorts', 'local_onlineinstitute'), 'warning');
    echo $OUTPUT->footer();
    exit;
}

$options = [0 => get_string('selectgradecohort', 'local_onlineinstitute')];
foreach ($gradecohorts as $cohort) {
    $options[$cohort->id] = format_string($cohort->name);
}
$select = new single_select(
    new moodle_url('/local/onlineinstitute/reports.php'),
    'cohortid',
    $options,
    $selectedcohortid,
    null
);
$select->label = get_string('gradecohort', 'local_onlineinstitute');
echo $OUTPUT->render($select);

if (!$selectedcohortid) {
    echo $OUTPUT->notification(get_string('academicreportsselectcohort', 'local_onlineinstitute'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$cohort = $gradecohorts[$selectedcohortid];
$adminids = array_keys(get_admins());
list($admincondition, $adminparams) = $DB->get_in_or_equal(
    $adminids,
    SQL_PARAMS_NAMED,
    'siteadmin',
    false
);
$memberparams = [
    'membercohortid' => $selectedcohortid,
    'guestusername' => 'guest',
    'nologinauth' => 'nologin',
];
$memberparams = array_merge($memberparams, $adminparams);
$activelearners = $DB->count_records_sql(
    "SELECT COUNT(DISTINCT cm.userid)
       FROM {cohort_members} cm
       JOIN {user} u ON u.id = cm.userid
      WHERE cm.cohortid = :membercohortid
        AND u.deleted = 0
        AND u.suspended = 0
        AND u.username <> :guestusername
        AND u.auth <> :nologinauth
        AND u.id {$admincondition}",
    $memberparams
);

$sql = "SELECT c.id,
               c.fullname,
               c.shortname,
               c.completion,
               COUNT(DISTINCT ue.userid) AS enrolledcount,
               COUNT(DISTINCT CASE WHEN cc.timecompleted > 0 THEN cc.userid END) AS completedcount
          FROM {course} c
          JOIN {enrol} e
            ON e.courseid = c.id
           AND e.enrol = :enroltype
           AND e.customint1 = :cohortid
           AND e.status = :enrolenabled
          JOIN {course_categories} cat
            ON cat.id = c.category
           AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
          JOIN {cohort_members} cm
            ON cm.cohortid = :membercohortid
           AND cm.userid IS NOT NULL
          JOIN {user_enrolments} ue
            ON ue.enrolid = e.id
           AND ue.userid = cm.userid
           AND ue.status = :userenabled
           AND ue.timestart <= :nowstart
           AND (ue.timeend = 0 OR ue.timeend > :nowend)
          JOIN {user} u
            ON u.id = ue.userid
           AND u.deleted = 0
           AND u.suspended = 0
           AND u.username <> :guestusername
           AND u.auth <> :nologinauth
          LEFT JOIN {course_completions} cc
            ON cc.course = c.id
           AND cc.userid = ue.userid
         WHERE c.id <> :siteid
           AND u.id {$admincondition}
      GROUP BY c.id, c.fullname, c.shortname, c.completion
      ORDER BY c.fullname ASC";
$params = array_merge([
    'enroltype' => 'cohort',
    'cohortid' => $selectedcohortid,
    'enrolenabled' => ENROL_INSTANCE_ENABLED,
    'membercohortid' => $selectedcohortid,
    'categoryprefix' => $DB->sql_like_escape('OI-') . '%',
    'userenabled' => ENROL_USER_ACTIVE,
    'guestusername' => 'guest',
    'nologinauth' => 'nologin',
    'nowstart' => time(),
    'nowend' => time(),
    'siteid' => SITEID,
], $adminparams);
$courses = $DB->get_records_sql($sql, $params);

echo $OUTPUT->heading(get_string('academicreportsforgrade', 'local_onlineinstitute', format_string($cohort->name)), 3);
echo $OUTPUT->notification(
    get_string('academicreportsactivelearners', 'local_onlineinstitute', format_int($activelearners)),
    'info'
);

if (!$courses) {
    echo $OUTPUT->notification(get_string('academicreportsnocourses', 'local_onlineinstitute'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->attributes['class'] = 'generaltable table table-striped';
$table->head = [
    get_string('course'),
    get_string('shortname'),
    get_string('academicreportsenrolled', 'local_onlineinstitute'),
    get_string('academicreportscompleted', 'local_onlineinstitute'),
    get_string('academicreportscompletionrate', 'local_onlineinstitute'),
    get_string('academicreportstracking', 'local_onlineinstitute'),
];

foreach ($courses as $course) {
    $enrolled = (int)$course->enrolledcount;
    $completed = (int)$course->completedcount;
    $trackingenabled = ((int)$course->completion > 0);
    $rate = ($trackingenabled && $enrolled > 0) ? round(($completed / $enrolled) * 100, 1) . '%' : '—';

    $table->data[] = [
        format_string($course->fullname),
        s($course->shortname),
        format_int($enrolled),
        $trackingenabled ? format_int($completed) : '—',
        $rate,
        $trackingenabled
            ? get_string('academicreportstrackingenabled', 'local_onlineinstitute')
            : get_string('academicreportstrackingdisabled', 'local_onlineinstitute'),
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
