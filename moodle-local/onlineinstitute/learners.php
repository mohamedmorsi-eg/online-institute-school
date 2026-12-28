<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only directory of learners in Online Institute grade cohorts.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

$systemcontext = context_system::instance();
require_login();
require_capability('local/onlineinstitute:managelearners', $systemcontext);
require_capability('moodle/cohort:view', $systemcontext);
require_capability('moodle/user:viewdetails', $systemcontext);

$cohortid = optional_param('cohortid', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_TEXT);
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 50;

$cohorts = $DB->get_records_select(
    'cohort',
    'contextid = :contextid AND ' . $DB->sql_like('idnumber', ':prefix', false),
    ['contextid' => $systemcontext->id, 'prefix' => $DB->sql_like_escape('OI-COHORT-') . '%'],
    'name ASC',
    'id, name, idnumber'
);

$selectedcohort = null;
if ($cohortid) {
    $selectedcohort = $cohorts[$cohortid] ?? null;
    if (!$selectedcohort) {
        throw new moodle_exception('invalidcohortid', 'error');
    }
}

$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/onlineinstitute/learners.php', [
    'cohortid' => $cohortid,
    'search' => $search,
    'page' => $page,
]));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('learnerdirectory', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('learnerdirectory', 'local_onlineinstitute'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('learnerdirectoryintro', 'local_onlineinstitute'));

if (!$cohorts) {
    echo $OUTPUT->notification(get_string('learnerdirectorynocohorts', 'local_onlineinstitute'), 'warning');
    echo $OUTPUT->footer();
    exit;
}

$formurl = new moodle_url('/local/onlineinstitute/learners.php');
echo html_writer::start_tag('form', [
    'method' => 'get',
    'action' => $formurl->out(false),
    'class' => 'mb-3',
]);
$cohortoptions = [0 => get_string('selectgradecohort', 'local_onlineinstitute')];
foreach ($cohorts as $cohort) {
    $cohortoptions[$cohort->id] = format_string($cohort->name);
}
echo html_writer::label(get_string('gradecohort', 'local_onlineinstitute'), 'id_cohortid');
echo html_writer::select($cohortoptions, 'cohortid', $cohortid, false, ['id' => 'id_cohortid', 'class' => 'form-select mb-2']);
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

if (!$selectedcohort) {
    echo $OUTPUT->notification(get_string('learnerdirectoryselectcohort', 'local_onlineinstitute'), 'info');
    echo $OUTPUT->footer();
    exit;
}

$adminids = array_keys(get_admins());
list($admincondition, $adminparams) = $DB->get_in_or_equal($adminids, SQL_PARAMS_NAMED, 'siteadmin', false);
$params = array_merge(
    ['cohortid' => $selectedcohort->id, 'guest' => 'guest', 'nologin' => 'nologin'],
    $adminparams
);
$where = 'cm.cohortid = :cohortid AND u.deleted = 0 AND u.username <> :guest AND u.auth <> :nologin'
    . ' AND u.id ' . $admincondition;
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
               FROM {cohort_members} cm
               JOIN {user} u ON u.id = cm.userid
              WHERE {$where}";
$total = $DB->count_records_sql($countsql, $params);

$sql = "SELECT u.id, u.username, u.firstname, u.lastname, u.email, u.suspended
          FROM {cohort_members} cm
          JOIN {user} u ON u.id = cm.userid
         WHERE {$where}
      ORDER BY u.lastname ASC, u.firstname ASC, u.username ASC";
$users = $DB->get_records_sql($sql, $params, $page * $perpage, $perpage);

echo $OUTPUT->heading(format_string($selectedcohort->name), 3);
if (!$users) {
    echo $OUTPUT->notification(get_string('learnerdirectoryempty', 'local_onlineinstitute'), 'info');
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
        $fullname = fullname($user);
        $status = empty($user->suspended)
            ? get_string('accountstatus_active', 'local_onlineinstitute')
            : get_string('accountstatus_suspended', 'local_onlineinstitute');
        $table->data[] = [
            html_writer::link($profileurl, s($fullname)),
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
        new moodle_url('/local/onlineinstitute/learners.php', [
            'cohortid' => $cohortid,
            'search' => $search,
        ])
    );
}
echo $OUTPUT->footer();
