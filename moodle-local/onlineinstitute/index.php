<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');
admin_externalpage_setup('local_onlineinstitute_dashboard');
$PAGE->set_title(get_string('dashboard', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('dashboard', 'local_onlineinstitute'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('dashboardintro', 'local_onlineinstitute'));

$links = [
    [
        'title' => get_string('useradministration', 'local_onlineinstitute'),
        'description' => get_string('useradministration_desc', 'local_onlineinstitute'),
        'url' => new moodle_url('/admin/user.php'),
    ],
    [
        'title' => get_string('courseadministration', 'local_onlineinstitute'),
        'description' => get_string('courseadministration_desc', 'local_onlineinstitute'),
        'url' => new moodle_url('/course/management.php'),
    ],
    [
        'title' => get_string('cohortadministration', 'local_onlineinstitute'),
        'description' => get_string('cohortadministration_desc', 'local_onlineinstitute'),
        'url' => new moodle_url('/cohort/index.php'),
    ],
    [
        'title' => get_string('roleadministration', 'local_onlineinstitute'),
        'description' => get_string('roleadministration_desc', 'local_onlineinstitute'),
        'url' => new moodle_url('/admin/roles/manage.php'),
    ],
];

echo html_writer::start_tag('div', ['class' => 'row']);
foreach ($links as $link) {
    echo html_writer::start_tag('div', ['class' => 'col-12 col-md-6 col-lg-4 mb-3']);
    echo html_writer::start_tag('div', ['class' => 'card h-100']);
    echo html_writer::start_tag('div', ['class' => 'card-body']);
    echo html_writer::tag('h3', s($link['title']), ['class' => 'card-title h5']);
    echo html_writer::tag('p', s($link['description']), ['class' => 'card-text']);
    echo html_writer::link($link['url'], get_string('openmanagement', 'local_onlineinstitute'),
        ['class' => 'btn btn-primary']);
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
}
echo html_writer::end_tag('div');

echo $OUTPUT->notification(get_string('dashboardnotice', 'local_onlineinstitute'), 'info');
echo $OUTPUT->footer();
