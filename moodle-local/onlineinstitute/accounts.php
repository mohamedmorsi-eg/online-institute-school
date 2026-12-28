<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');

$systemcontext = context_system::instance();
require_login();
require_any_capability([
    'local/onlineinstitute:managelearners',
    'local/onlineinstitute:manageteachers',
    'local/onlineinstitute:manageguardians',
], $systemcontext);

$canmanagelearners = has_capability('local/onlineinstitute:managelearners', $systemcontext);
$canmanageteachers = has_capability('local/onlineinstitute:manageteachers', $systemcontext);
$canmanageguardians = has_capability('local/onlineinstitute:manageguardians', $systemcontext);
$cancreateusers = has_capability('moodle/user:create', $systemcontext);
$canuploadusers = has_capability('moodle/site:uploadusers', $systemcontext);
$canviewusers = has_capability('moodle/user:viewdetails', $systemcontext);

$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/onlineinstitute/accounts.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('accountmanagement', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('accountmanagement', 'local_onlineinstitute'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('accountmanagementintro', 'local_onlineinstitute'));

$sections = [];
if ($canmanagelearners) {
    $sections[] = [
        'title' => get_string('learneraccounts', 'local_onlineinstitute'),
        'description' => get_string('learneraccounts_desc', 'local_onlineinstitute'),
    ];
}
if ($canmanageteachers) {
    $sections[] = [
        'title' => get_string('teacheraccounts', 'local_onlineinstitute'),
        'description' => get_string('teacheraccounts_desc', 'local_onlineinstitute'),
    ];
}
if ($canmanageguardians) {
    $sections[] = [
        'title' => get_string('guardianaccounts', 'local_onlineinstitute'),
        'description' => get_string('guardianaccounts_desc', 'local_onlineinstitute'),
    ];
}

echo html_writer::start_div('row');
foreach ($sections as $section) {
    echo html_writer::start_div('col-12 col-md-6 col-lg-4 mb-3');
    echo html_writer::start_div('card h-100');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('h3', s($section['title']), ['class' => 'card-title h5']);
    echo html_writer::tag('p', s($section['description']), ['class' => 'card-text']);
    echo html_writer::end_div();
    echo html_writer::end_div();
    echo html_writer::end_div();
}
echo html_writer::end_div();

echo $OUTPUT->notification(get_string('accountworkflow_notice', 'local_onlineinstitute'), 'info');

$actions = [];
if ($cancreateusers) {
    $actions[] = [
        'label' => get_string('createaccount', 'local_onlineinstitute'),
        'url' => new moodle_url('/user/editadvanced.php', ['id' => -1]),
    ];
}
if ($canuploadusers) {
    $actions[] = [
        'label' => get_string('uploadusers', 'local_onlineinstitute'),
        'url' => new moodle_url('/admin/tool/uploaduser/index.php'),
    ];
}
if ($canmanagelearners && $canviewusers && has_capability('moodle/cohort:view', $systemcontext)) {
    $actions[] = [
        'label' => get_string('learnerdirectory', 'local_onlineinstitute'),
        'url' => new moodle_url('/local/onlineinstitute/learners.php'),
    ];
}
if ($canmanageguardians && $canviewusers) {
    $actions[] = [
        'label' => get_string('guardianrelationships', 'local_onlineinstitute'),
        'url' => new moodle_url('/local/onlineinstitute/guardian_relationships.php'),
    ];
}
if ($canmanageteachers && $canviewusers) {
    $actions[] = [
        'label' => get_string('teacherdirectory', 'local_onlineinstitute'),
        'url' => new moodle_url('/local/onlineinstitute/teachers.php'),
    ];
}
if (has_capability('local/onlineinstitute:manageschedule', $systemcontext)) {
    $actions[] = [
        'label' => get_string('schedulemanagement', 'local_onlineinstitute'),
        'url' => new moodle_url('/local/onlineinstitute/schedule.php'),
    ];
}
if ($canviewusers) {
    $actions[] = [
        'label' => get_string('browseaccounts', 'local_onlineinstitute'),
        'url' => new moodle_url('/admin/user.php'),
    ];
}
if (has_capability('moodle/cohort:manage', $systemcontext)) {
    $actions[] = [
        'label' => get_string('managecohorts', 'local_onlineinstitute'),
        'url' => new moodle_url('/cohort/index.php'),
    ];
}

if ($actions) {
    echo $OUTPUT->heading(get_string('accounttools', 'local_onlineinstitute'), 3);
    echo html_writer::start_div('list-group mb-4');
    foreach ($actions as $action) {
        echo html_writer::link($action['url'], s($action['label']), [
            'class' => 'list-group-item list-group-item-action',
        ]);
    }
    echo html_writer::end_div();
}

echo $OUTPUT->footer();
