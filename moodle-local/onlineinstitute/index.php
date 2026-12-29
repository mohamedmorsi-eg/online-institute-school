<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');
admin_externalpage_setup('local_onlineinstitute_dashboard');
$PAGE->set_title(get_string('dashboard', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('dashboard', 'local_onlineinstitute'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('dashboardintro', 'local_onlineinstitute'));

// Aggregate counts only; no personal records are read or stored by this dashboard.
$statistics = [
    [
        'label' => get_string('stat_users', 'local_onlineinstitute'),
        'count' => $DB->count_records_select('user', 'deleted = :deleted', ['deleted' => 0]),
    ],
    [
        'label' => get_string('stat_courses', 'local_onlineinstitute'),
        'count' => $DB->count_records_select('course', 'id <> :siteid', ['siteid' => SITEID]),
    ],
    [
        'label' => get_string('stat_categories', 'local_onlineinstitute'),
        'count' => $DB->count_records('course_categories'),
    ],
    [
        'label' => get_string('stat_cohorts', 'local_onlineinstitute'),
        'count' => $DB->count_records('cohort'),
    ],
];

echo html_writer::start_tag('div', ['class' => 'row mb-4']);
foreach ($statistics as $statistic) {
    echo html_writer::start_tag('div', ['class' => 'col-6 col-lg-3 mb-3']);
    echo html_writer::start_tag('div', ['class' => 'card h-100']);
    echo html_writer::start_tag('div', ['class' => 'card-body text-center']);
    echo html_writer::tag('div', format_int($statistic['count']), ['class' => 'h2 mb-1']);
    echo html_writer::tag('div', s($statistic['label']), ['class' => 'text-muted']);
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
    echo html_writer::end_tag('div');
}
echo html_writer::end_tag('div');

$links = [
    [
        'title' => get_string('accountmanagement', 'local_onlineinstitute'),
        'description' => get_string('accountmanagement_desc', 'local_onlineinstitute'),
        'url' => new moodle_url('/local/onlineinstitute/accounts.php'),
    ],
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

if (has_capability('local/onlineinstitute:manageschedule', context_system::instance())) {
    $links[] = [
        'title' => get_string('schedulemanagement', 'local_onlineinstitute'),
        'description' => get_string('scheduleprivacy', 'local_onlineinstitute'),
        'url' => new moodle_url('/local/onlineinstitute/schedule.php'),
    ];
}

if (has_capability('local/onlineinstitute:viewacademicreports', context_system::instance())) {
    $links[] = [
        'title' => get_string('academicreports', 'local_onlineinstitute'),
        'description' => get_string('academicreportsintro', 'local_onlineinstitute'),
        'url' => new moodle_url('/local/onlineinstitute/reports.php'),
    ];
}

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
