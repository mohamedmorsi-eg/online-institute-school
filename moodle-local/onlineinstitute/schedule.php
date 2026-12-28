<?php
// This file is part of Moodle - http://moodle.org/.

require('../../config.php');
require_once($CFG->dirroot . '/calendar/lib.php');

$systemcontext = context_system::instance();
require_login();
require_capability('local/onlineinstitute:manageschedule', $systemcontext);

$PAGE->set_context($systemcontext);
$PAGE->set_url(new moodle_url('/local/onlineinstitute/schedule.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('schedulemanagement', 'local_onlineinstitute'));
$PAGE->set_heading(get_string('schedulemanagement', 'local_onlineinstitute'));

$notice = '';
$noticeclass = 'info';
$selectedcourseid = optional_param('courseid', 0, PARAM_INT);

$courses = $DB->get_records_sql(
    "SELECT c.id, c.fullname, c.shortname
       FROM {course} c
       JOIN {course_categories} cat ON cat.id = c.category
      WHERE c.id <> :siteid
        AND c.visible = 1
        AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
   ORDER BY cat.sortorder ASC, c.fullname ASC",
    [
        'siteid' => SITEID,
        'categoryprefix' => $DB->sql_like_escape('OI-') . '%',
    ]
);

$courseoptions = [0 => get_string('selectacourse')];
foreach ($courses as $course) {
    $courseoptions[$course->id] = format_string($course->fullname) . ' (' . s($course->shortname) . ')';
}

if ($selectedcourseid && !isset($courses[$selectedcourseid])) {
    $selectedcourseid = 0;
}

$action = optional_param('action', '', PARAM_ALPHA);
if ($action === 'add') {
    require_sesskey();

    $courseid = required_param('courseid', PARAM_INT);
    $name = trim(required_param('name', PARAM_TEXT));
    $description = trim(optional_param('description', '', PARAM_TEXT));
    $date = required_param('date', PARAM_RAW_TRIMMED);
    $starttime = required_param('starttime', PARAM_RAW_TRIMMED);
    $duration = required_param('duration', PARAM_INT);

    if (!isset($courses[$courseid])) {
        $notice = get_string('scheduleinvalidcourse', 'local_onlineinstitute');
        $noticeclass = 'error';
    } else if ($name === '' || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date) ||
            !preg_match('/^\\d{2}:\\d{2}$/', $starttime) || $duration < 15 || $duration > 240) {
        $notice = get_string('scheduleinvaliddetails', 'local_onlineinstitute');
        $noticeclass = 'error';
    } else {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        [$hour, $minute] = array_map('intval', explode(':', $starttime));
        if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59) {
            $notice = get_string('scheduleinvaliddetails', 'local_onlineinstitute');
            $noticeclass = 'error';
        } else {
            $timestart = make_timestamp($year, $month, $day, $hour, $minute);
            if ($timestart < time() - 60) {
                $notice = get_string('schedulepastdate', 'local_onlineinstitute');
                $noticeclass = 'error';
            } else {
                $eventend = $timestart + ($duration * MINSECS);
                $hasoverlap = $DB->record_exists_sql(
                    "SELECT 1
                       FROM {event}
                      WHERE component = :component
                        AND eventtype = :eventtype
                        AND courseid = :courseid
                        AND timestart < :eventend
                        AND (timestart + timeduration) > :eventstart",
                    [
                        'component' => 'local_onlineinstitute',
                        'eventtype' => 'lesson',
                        'courseid' => $courseid,
                        'eventend' => $eventend,
                        'eventstart' => $timestart,
                    ]
                );

                if ($hasoverlap) {
                    $notice = get_string('scheduleoverlap', 'local_onlineinstitute');
                    $noticeclass = 'error';
                } else {
                    $event = (object)[
                    'name' => $name,
                    'description' => $description,
                    'format' => FORMAT_PLAIN,
                    'courseid' => $courseid,
                    'groupid' => 0,
                    'userid' => 0,
                    'modulename' => '',
                    'instance' => 0,
                    'eventtype' => 'lesson',
                    'type' => CALENDAR_EVENT_TYPE_STANDARD,
                    'timestart' => $timestart,
                    'timeduration' => $duration * MINSECS,
                    'visible' => 1,
                    'component' => 'local_onlineinstitute',
                ];
                $created = calendar_event::create($event, false);
                    if ($created) {
                        $notice = get_string('schedulecreated', 'local_onlineinstitute');
                        $noticeclass = 'success';
                        $selectedcourseid = $courseid;
                    } else {
                        $notice = get_string('schedulecreatefailed', 'local_onlineinstitute');
                        $noticeclass = 'error';
                    }
                }
            }
        }
    }
} else if ($action === 'delete') {
    require_sesskey();
    $eventid = required_param('id', PARAM_INT);
    $eventrecord = $DB->get_record('event', ['id' => $eventid], '*', MUST_EXIST);
    if ($eventrecord->component !== 'local_onlineinstitute' || $eventrecord->eventtype !== 'lesson' ||
            !isset($courses[$eventrecord->courseid])) {
        throw new moodle_exception('scheduleeventnotmanaged', 'local_onlineinstitute');
    }
    $calendarEvent = calendar_event::load($eventid);
    if ($calendarEvent && $calendarEvent->delete()) {
        $notice = get_string('scheduledeleted', 'local_onlineinstitute');
        $noticeclass = 'success';
        $selectedcourseid = (int)$eventrecord->courseid;
    } else {
        $notice = get_string('scheduledeletefailed', 'local_onlineinstitute');
        $noticeclass = 'error';
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('schedulemanagement', 'local_onlineinstitute'));
echo $OUTPUT->notification(get_string('scheduleprivacy', 'local_onlineinstitute'), 'info');

if ($notice !== '') {
    echo $OUTPUT->notification($notice, $noticeclass);
}

if (!$courses) {
    echo $OUTPUT->notification(get_string('schedulenocourses', 'local_onlineinstitute'), 'warning');
    echo $OUTPUT->footer();
    exit;
}

echo $OUTPUT->heading(get_string('scheduleaddlesson', 'local_onlineinstitute'), 3);
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url, 'class' => 'mb-4']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'add']);

$fields = [
    html_writer::tag('label', get_string('course'), ['for' => 'courseid', 'class' => 'form-label']) .
        html_writer::select($courseoptions, 'courseid', $selectedcourseid, false, ['id' => 'courseid', 'class' => 'form-select', 'required' => 'required']),
    html_writer::tag('label', get_string('schedulelessonname', 'local_onlineinstitute'), ['for' => 'name', 'class' => 'form-label']) .
        html_writer::empty_tag('input', ['type' => 'text', 'name' => 'name', 'id' => 'name', 'class' => 'form-control', 'maxlength' => 255, 'required' => 'required']),
    html_writer::tag('label', get_string('schedulelessondescription', 'local_onlineinstitute'), ['for' => 'description', 'class' => 'form-label']) .
        html_writer::tag('textarea', '', ['name' => 'description', 'id' => 'description', 'class' => 'form-control', 'rows' => 3, 'maxlength' => 2000]),
    html_writer::tag('label', get_string('scheduledate', 'local_onlineinstitute'), ['for' => 'date', 'class' => 'form-label']) .
        html_writer::empty_tag('input', ['type' => 'date', 'name' => 'date', 'id' => 'date', 'class' => 'form-control', 'required' => 'required']),
    html_writer::tag('label', get_string('scheduletime', 'local_onlineinstitute'), ['for' => 'starttime', 'class' => 'form-label']) .
        html_writer::empty_tag('input', ['type' => 'time', 'name' => 'starttime', 'id' => 'starttime', 'class' => 'form-control', 'required' => 'required']),
    html_writer::tag('label', get_string('scheduleduration', 'local_onlineinstitute'), ['for' => 'duration', 'class' => 'form-label']) .
        html_writer::select([15 => '15', 30 => '30', 45 => '45', 60 => '60', 90 => '90', 120 => '120', 180 => '180', 240 => '240'], 'duration', 60, false, ['id' => 'duration', 'class' => 'form-select']),
];
foreach ($fields as $field) {
    echo html_writer::div($field, 'mb-3');
}
echo html_writer::tag('button', get_string('schedulecreate', 'local_onlineinstitute'), ['type' => 'submit', 'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');

echo $OUTPUT->heading(get_string('scheduleexistinglessons', 'local_onlineinstitute'), 3);
$params = [
    'component' => 'local_onlineinstitute',
    'eventtype' => 'lesson',
    'now' => time() - DAYSECS,
    'categoryprefix' => $DB->sql_like_escape('OI-') . '%',
];
$sql = "SELECT e.id, e.name, e.description, e.timestart, e.timeduration, c.fullname, c.shortname
          FROM {event} e
          JOIN {course} c ON c.id = e.courseid
          JOIN {course_categories} cat ON cat.id = c.category
         WHERE e.component = :component
           AND e.eventtype = :eventtype
           AND e.timestart >= :now
           AND " . $DB->sql_like('cat.idnumber', ':categoryprefix');
if ($selectedcourseid) {
    $sql .= " AND e.courseid = :courseid";
    $params['courseid'] = $selectedcourseid;
}
$sql .= " ORDER BY e.timestart ASC";
$events = $DB->get_records_sql($sql, $params);

if (!$events) {
    echo $OUTPUT->notification(get_string('scheduleempty', 'local_onlineinstitute'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('course'),
        get_string('schedulelessonname', 'local_onlineinstitute'),
        get_string('scheduledate', 'local_onlineinstitute'),
        get_string('scheduletime', 'local_onlineinstitute'),
        get_string('scheduleduration', 'local_onlineinstitute'),
        get_string('actions'),
    ];
    $table->attributes['class'] = 'generaltable table table-striped';
    foreach ($events as $eventrecord) {
        $deleteurl = new moodle_url($PAGE->url, [
            'action' => 'delete',
            'id' => $eventrecord->id,
            'sesskey' => sesskey(),
        ]);
        $deletebutton = $OUTPUT->single_button($deleteurl, get_string('delete'), 'post');
        $table->data[] = [
            format_string($eventrecord->fullname) . ' (' . s($eventrecord->shortname) . ')',
            format_string($eventrecord->name),
            userdate($eventrecord->timestart, get_string('strftimedate')),
            userdate($eventrecord->timestart, get_string('strftimetime')),
            format_time($eventrecord->timeduration),
            $deletebutton,
        ];
    }
    echo html_writer::table($table);
}

echo html_writer::tag('p', html_writer::link(
    new moodle_url('/calendar/view.php', ['view' => 'upcoming']),
    get_string('scheduleopencalendar', 'local_onlineinstitute')
));
echo $OUTPUT->footer();
