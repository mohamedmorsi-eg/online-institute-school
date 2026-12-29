<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only directory of teachers assigned the Online Institute course role.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

$systemcontext = context_system::instance();
require_login();
require_capability('local/onlineinstitute:manageteachers', $systemcontext);
require_capability('moodle/user:viewdetails', $systemcontext);

$courseid = optional_param('courseid', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_TEXT);
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 50;

$teacherrole = $DB->get_record('role', ['shortname' => 'oi_teacher']);
$courses = [];
if ($teacherrole) {
    $courses = $DB->get_records_sql(
        "SELECT DISTINCT c.id, c.fullname, c.shortname
           FROM {role_assignments} ra
           JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :contextlevel
           JOIN {course} c ON c.id = ctx.instanceid
           JOIN {course_categories} cat ON cat.id = c.category
          WHERE ra.roleid = :roleid
            AND c.id <> :siteid
            AND c.visible = 1
            AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
       ORDER BY c.fullname ASC",
        [
            'contextlevel' => CONTEXT_COURSE,
            'roleid' => $teacherrole->id,
            'siteid' => SITEID,
            'categoryprefix' => $DB->sql_like_escape('OI-') . '%',
        ]
    );
}

$selectedcourse = null;
if ($courseid) {
    $selectedcourse = $courses[$courseid] ?? null;
    if (!$selectedcourse) {
        throw new moodle_exception('invalidcourseid', 'error');
    }
}

$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/onlineinstitute/teachers.php', [
    'courseid' => $courseid,
    'search' => $search,
    'page' => $page,
]));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('teacherdirectory', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('teacherdirectory', 'local_onlineinstitute'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('teacherdirectoryintro', 'local_onlineinstitute'));

if (!$teacherrole) {
    echo $OUTPUT->notification(get_string('teacherdirectorynorole', 'local_onlineinstitute'), 'warning');
    echo $OUTPUT->footer();
    exit;
}

if (!$courses) {
    echo $OUTPUT->notification(get_string('teacherdirectorynocourses', 'local_onlineinstitute'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$formurl = new moodle_url('/local/onlineinstitute/teachers.php');
echo html_writer::start_tag('form', [
    'method' => 'get',
    'action' => $formurl->out(false),
    'class' => 'mb-3',
]);
$courseoptions = [0 => get_string('selectteachercourse', 'local_onlineinstitute')];
foreach ($courses as $course) {
    $courseoptions[$course->id] = format_string($course->fullname) . ' (' . s($course->shortname) . ')';
}
echo html_writer::label(get_string('teachercourse', 'local_onlineinstitute'), 'id_courseid');
echo html_writer::select($courseoptions, 'courseid', $courseid, false, [
    'id' => 'id_courseid',
    'class' => 'form-select mb-2',
]);
echo html_writer::label(get_string('searchaccounts', 'local_onlineinstitute'), 'id_search');
echo html_writer::empty_tag('input', [
    'type' => 'search',
    'name' => 'search',
    'id' => 'id_search',
    'value' => $search,
    'class' => 'form-control mb-2',
    'maxlength' => 100,
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'page', 'value' => 0]);
echo html_writer::tag('button', get_string('applyfilters', 'local_onlineinstitute'), [
    'type' => 'submit',
    'class' => 'btn btn-primary',
]);
echo html_writer::end_tag('form');

if (!$selectedcourse) {
    echo $OUTPUT->notification(get_string('teacherdirectoryselectcourse', 'local_onlineinstitute'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$adminids = array_keys(get_admins());
list($admincondition, $adminparams) = $DB->get_in_or_equal($adminids, SQL_PARAMS_NAMED, 'siteadmin', false);
$params = array_merge([
    'coursecontextlevel' => CONTEXT_COURSE,
    'courseid' => $selectedcourse->id,
    'roleid' => $teacherrole->id,
    'guest' => 'guest',
    'nologin' => 'nologin',
], $adminparams);
$where = 'ctx.contextlevel = :coursecontextlevel AND ctx.instanceid = :courseid'
    . ' AND ra.roleid = :roleid AND u.deleted = 0 AND u.username <> :guest'
    . ' AND u.auth <> :nologin AND u.id ' . $admincondition;

if ($search !== '') {
    $where .= ' AND (' . $DB->sql_like('u.username', ':searchusername', false)
        . ' OR ' . $DB->sql_like('u.firstname', ':searchfirstname', false)
        . ' OR ' . $DB->sql_like('u.lastname', ':searchlastname', false)
        . ' OR ' . $DB->sql_like('u.email', ':searchemail', false) . ')';
    $pattern = '%' . $DB->sql_like_escape($search) . '%';
    $params['searchusername'] = $pattern;
    $params['searchfirstname'] = $pattern;
    $params['searchlastname'] = $pattern;
    $params['searchemail'] = $pattern;
}

$countsql = "SELECT COUNT(1)
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid
               JOIN {user} u ON u.id = ra.userid
              WHERE {$where}";
$total = $DB->count_records_sql($countsql, $params);

$sql = "SELECT u.id, u.username, u.firstname, u.lastname, u.email, u.suspended
          FROM {role_assignments} ra
          JOIN {context} ctx ON ctx.id = ra.contextid
          JOIN {user} u ON u.id = ra.userid
         WHERE {$where}
      ORDER BY u.lastname ASC, u.firstname ASC, u.username ASC";
$users = $DB->get_records_sql($sql, $params, $page * $perpage, $perpage);

echo $OUTPUT->heading(format_string($selectedcourse->fullname), 3);
if (!$users) {
    echo $OUTPUT->notification(get_string('teacherdirectoryempty', 'local_onlineinstitute'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('fullname'),
        get_string('username'),
        get_string('email'),
        get_string('accountstatus', 'local_onlineinstitute'),
    ];
    foreach ($users as $user) {
        $profileurl = new moodle_url('/user/profile.php', ['id' => $user->id]);
        $status = empty($user->suspended)
            ? get_string('accountstatus_active', 'local_onlineinstitute')
            : get_string('accountstatus_suspended', 'local_onlineinstitute');
        $table->data[] = [
            html_writer::link($profileurl, s(fullname($user))),
            s($user->username),
            s($user->email),
            s($status),
        ];
    }
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar(
        $total,
        $page,
        $perpage,
        new moodle_url('/local/onlineinstitute/teachers.php', [
            'courseid' => $courseid,
            'search' => $search,
        ])
    );
}

echo $OUTPUT->footer();
