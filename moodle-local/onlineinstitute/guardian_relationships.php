<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');

$systemcontext = context_system::instance();
require_login();
require_capability('local/onlineinstitute:manageguardians', $systemcontext);
require_capability('moodle/user:viewdetails', $systemcontext);

$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/onlineinstitute/guardian_relationships.php', ['page' => $page]));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('guardianrelationships', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('guardianrelationships', 'local_onlineinstitute'));

$notice = '';
$noticeclass = 'info';
$action = optional_param('action', '', PARAM_ALPHA);
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 50;

if ($action === 'add') {
    require_sesskey();

    $guardianusername = trim(optional_param('guardianusername', '', PARAM_USERNAME));
    $learnerusername = trim(optional_param('learnerusername', '', PARAM_USERNAME));
    $relationship = optional_param('relationship', 'guardian', PARAM_ALPHA);
    $allowedrelationships = ['father', 'mother', 'guardian', 'legalguardian', 'other'];

    if ($guardianusername === '' || $learnerusername === '') {
        $notice = get_string('guardianrelationshipmissingusers', 'local_onlineinstitute');
        $noticeclass = 'error';
    } else if (!in_array($relationship, $allowedrelationships, true)) {
        $notice = get_string('guardianrelationshipinvalidtype', 'local_onlineinstitute');
        $noticeclass = 'error';
    } else {
        $guardian = $DB->get_record('user', [
            'username' => $guardianusername,
            'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0,
        ]);
        $learner = $DB->get_record('user', [
            'username' => $learnerusername,
            'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0,
        ]);

        if (!$guardian || !$learner) {
            $notice = get_string('guardianrelationshipusernotfound', 'local_onlineinstitute');
            $noticeclass = 'error';
        } else if ($guardian->id === $learner->id) {
            $notice = get_string('guardianrelationshipsameuser', 'local_onlineinstitute');
            $noticeclass = 'error';
        } else if ($guardian->suspended || $learner->suspended ||
                $guardian->auth === 'nologin' || $learner->auth === 'nologin' ||
                $guardian->id === (int)$CFG->siteguest || $learner->id === (int)$CFG->siteguest ||
                is_siteadmin($guardian) || is_siteadmin($learner)) {
            $notice = get_string('guardianrelationshipineligibleuser', 'local_onlineinstitute');
            $noticeclass = 'error';
        } else if ($DB->record_exists('local_oi_guardian', [
            'guardianid' => $guardian->id,
            'learnerid' => $learner->id,
        ])) {
            $notice = get_string('guardianrelationshipexists', 'local_onlineinstitute');
            $noticeclass = 'error';
        } else {
            $now = time();
            $DB->insert_record('local_oi_guardian', (object)[
                'guardianid' => $guardian->id,
                'learnerid' => $learner->id,
                'relationship' => $relationship,
                'verificationstatus' => 'pending',
                'verifiedby' => 0,
                'timeverified' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'createdby' => $USER->id,
            ]);
            $notice = get_string('guardianrelationshipadded', 'local_onlineinstitute');
            $noticeclass = 'success';
        }
    }
} else if ($action === 'verify' || $action === 'reject') {
    require_sesskey();
    $id = required_param('id', PARAM_INT);
    $relationshiprecord = $DB->get_record('local_oi_guardian', ['id' => $id], '*', MUST_EXIST);
    $relationshiprecord->verificationstatus = ($action === 'verify') ? 'verified' : 'rejected';
    $relationshiprecord->verifiedby = $USER->id;
    $relationshiprecord->timeverified = time();
    $relationshiprecord->timemodified = time();
    $DB->update_record('local_oi_guardian', $relationshiprecord);
    $notice = ($action === 'verify')
        ? get_string('guardianrelationshipverified', 'local_onlineinstitute')
        : get_string('guardianrelationshiprejected', 'local_onlineinstitute');
    $noticeclass = ($action === 'verify') ? 'success' : 'warning';
} else if ($action === 'delete') {
    require_sesskey();
    $id = required_param('id', PARAM_INT);
    if ($DB->record_exists('local_oi_guardian', ['id' => $id])) {
        $DB->delete_records('local_oi_guardian', ['id' => $id]);
        $notice = get_string('guardianrelationshipdeleted', 'local_onlineinstitute');
        $noticeclass = 'success';
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('guardianrelationships', 'local_onlineinstitute'));
echo $OUTPUT->notification(get_string('guardianrelationshipwarning', 'local_onlineinstitute'), 'warning');

if ($notice !== '') {
    echo $OUTPUT->notification($notice, $noticeclass);
}

echo $OUTPUT->heading(get_string('guardianrelationshipadd', 'local_onlineinstitute'), 3);
echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => $PAGE->url,
    'class' => 'mb-4',
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'add']);

echo html_writer::start_div('mb-3');
echo html_writer::tag('label', get_string('guardianusername', 'local_onlineinstitute'), ['for' => 'guardianusername', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'guardianusername',
    'id' => 'guardianusername',
    'class' => 'form-control',
    'maxlength' => 100,
    'required' => 'required',
    'autocomplete' => 'off',
]);
echo html_writer::end_div();

echo html_writer::start_div('mb-3');
echo html_writer::tag('label', get_string('learnerusername', 'local_onlineinstitute'), ['for' => 'learnerusername', 'class' => 'form-label']);
echo html_writer::empty_tag('input', [
    'type' => 'text',
    'name' => 'learnerusername',
    'id' => 'learnerusername',
    'class' => 'form-control',
    'maxlength' => 100,
    'required' => 'required',
    'autocomplete' => 'off',
]);
echo html_writer::end_div();

$relationshipoptions = [
    'father' => get_string('guardianrelationship_father', 'local_onlineinstitute'),
    'mother' => get_string('guardianrelationship_mother', 'local_onlineinstitute'),
    'guardian' => get_string('guardianrelationship_guardian', 'local_onlineinstitute'),
    'legalguardian' => get_string('guardianrelationship_legal', 'local_onlineinstitute'),
    'other' => get_string('guardianrelationship_other', 'local_onlineinstitute'),
];
echo html_writer::start_div('mb-3');
echo html_writer::tag('label', get_string('guardianrelationshiptype', 'local_onlineinstitute'), ['for' => 'relationship', 'class' => 'form-label']);
echo html_writer::select($relationshipoptions, 'relationship', 'guardian', false, ['id' => 'relationship', 'class' => 'form-select']);
echo html_writer::end_div();

echo html_writer::tag('button', get_string('guardianrelationshipsave', 'local_onlineinstitute'), [
    'type' => 'submit',
    'class' => 'btn btn-primary',
]);
echo html_writer::end_tag('form');

$sql = "SELECT rel.id, rel.relationship, rel.verificationstatus, rel.verifiedby, rel.timeverified, rel.timecreated,
               v.username AS verifierusername, v.firstname AS verifierfirstname, v.lastname AS verifierlastname,
               g.username AS guardianusername, g.firstname AS guardianfirstname, g.lastname AS guardianlastname,
               l.username AS learnerusername, l.firstname AS learnerfirstname, l.lastname AS learnerlastname
          FROM {local_oi_guardian} rel
          JOIN {user} g ON g.id = rel.guardianid
          JOIN {user} l ON l.id = rel.learnerid
     LEFT JOIN {user} v ON v.id = rel.verifiedby
      ORDER BY l.lastname ASC, l.firstname ASC, g.lastname ASC, g.firstname ASC";
$countsql = "SELECT COUNT(1)
                 FROM {local_oi_guardian} rel
                 JOIN {user} g ON g.id = rel.guardianid
                 JOIN {user} l ON l.id = rel.learnerid";
$totalrelationships = $DB->count_records_sql($countsql);
$relationships = $DB->get_records_sql($sql, [], $page * $perpage, $perpage);

echo $OUTPUT->heading(get_string('guardianrelationshiplist', 'local_onlineinstitute'), 3);
if (!$relationships) {
    echo $OUTPUT->notification(get_string('guardianrelationshipempty', 'local_onlineinstitute'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('guardianusername', 'local_onlineinstitute'),
        get_string('learnerusername', 'local_onlineinstitute'),
        get_string('guardianrelationshiptype', 'local_onlineinstitute'),
        get_string('guardianrelationshipverification', 'local_onlineinstitute'),
        get_string('actions'),
    ];
    $table->attributes['class'] = 'generaltable table table-striped';
    foreach ($relationships as $relationshiprecord) {
        $guardianname = fullname((object)[
            'firstname' => $relationshiprecord->guardianfirstname,
            'lastname' => $relationshiprecord->guardianlastname,
        ]);
        $learnername = fullname((object)[
            'firstname' => $relationshiprecord->learnerfirstname,
            'lastname' => $relationshiprecord->learnerlastname,
        ]);
        $deleteurl = new moodle_url($PAGE->url, [
            'action' => 'delete',
            'id' => $relationshiprecord->id,
            'sesskey' => sesskey(),
        ]);
        $delete = $OUTPUT->single_button(
            $deleteurl,
            get_string('delete'),
            'post',
            ['class' => 'btn btn-secondary']
        );

        $statuslabel = get_string(
            'guardianrelationshipstatus_' . $relationshiprecord->verificationstatus,
            'local_onlineinstitute'
        );
        if ((int)$relationshiprecord->verifiedby > 0 && $relationshiprecord->timeverified > 0) {
            $verifiername = fullname((object)[
                'firstname' => $relationshiprecord->verifierfirstname,
                'lastname' => $relationshiprecord->verifierlastname,
            ]);
            $statuslabel .= html_writer::tag(
                'div',
                s($verifiername) . ' (' . s($relationshiprecord->verifierusername) . ') — ' .
                    userdate($relationshiprecord->timeverified),
                ['class' => 'small text-muted']
            );
        }

        $actionbuttons = [];
        if ($relationshiprecord->verificationstatus !== 'verified') {
            $verifyurl = new moodle_url($PAGE->url, [
                'action' => 'verify',
                'id' => $relationshiprecord->id,
                'sesskey' => sesskey(),
            ]);
            $actionbuttons[] = $OUTPUT->single_button(
                $verifyurl,
                get_string('guardianrelationshipverify', 'local_onlineinstitute'),
                'post',
                ['class' => 'btn btn-success']
            );
        }
        if ($relationshiprecord->verificationstatus !== 'rejected') {
            $rejecturl = new moodle_url($PAGE->url, [
                'action' => 'reject',
                'id' => $relationshiprecord->id,
                'sesskey' => sesskey(),
            ]);
            $actionbuttons[] = $OUTPUT->single_button(
                $rejecturl,
                get_string('guardianrelationshipreject', 'local_onlineinstitute'),
                'post',
                ['class' => 'btn btn-warning']
            );
        }
        $actionbuttons[] = $delete;
        $table->data[] = [
            s($guardianname) . ' (' . s($relationshiprecord->guardianusername) . ')',
            s($learnername) . ' (' . s($relationshiprecord->learnerusername) . ')',
            get_string('guardianrelationship_' . $relationshiprecord->relationship, 'local_onlineinstitute'),
            $statuslabel,
            implode(' ', $actionbuttons),
        ];
    }
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar(
        $totalrelationships,
        $page,
        $perpage,
        new moodle_url('/local/onlineinstitute/guardian_relationships.php')
    );
}

echo $OUTPUT->footer();
