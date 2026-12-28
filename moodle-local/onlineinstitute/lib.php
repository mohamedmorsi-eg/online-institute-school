<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/**
 * Add self-service navigation items for verified guardians, learners, and teachers.
 *
 * @param global_navigation $navigation
 */
function local_onlineinstitute_extend_navigation(global_navigation $navigation): void {
    global $DB, $USER;

    if (!isloggedin() || isguestuser()) {
        return;
    }

    $hasverifiedlearners = $DB->record_exists('local_oi_guardian', [
        'guardianid' => $USER->id,
        'verificationstatus' => 'verified',
    ]);

    if ($hasverifiedlearners) {
        $navigation->add(
            get_string('guardianportal', 'local_onlineinstitute'),
            new moodle_url('/local/onlineinstitute/guardian_portal.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_onlineinstitute_guardian_portal'
        );
    }

    $params = [
        'contextlevel' => CONTEXT_COURSE,
        'roleshortname' => 'oi_learner',
        'siteid' => SITEID,
        'categoryprefix' => $DB->sql_like_escape('OI-') . '%',
        'enrolenabled' => ENROL_INSTANCE_ENABLED,
        'userenabled' => ENROL_USER_ACTIVE,
        'userid' => $USER->id,
        'nowstart' => time(),
        'nowend' => time(),
    ];
    $haslearnercourses = $DB->record_exists_sql(
        "SELECT 1
           FROM {role_assignments} ra
           JOIN {context} ctx
             ON ctx.id = ra.contextid
            AND ctx.contextlevel = :contextlevel
           JOIN {role} r
             ON r.id = ra.roleid
            AND r.shortname = :roleshortname
           JOIN {course} c
             ON c.id = ctx.instanceid
            AND c.visible = 1
            AND c.id <> :siteid
           JOIN {course_categories} cat
             ON cat.id = c.category
            AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
           JOIN {enrol} e
             ON e.courseid = c.id
            AND e.status = :enrolenabled
           JOIN {user_enrolments} ue
             ON ue.enrolid = e.id
            AND ue.userid = ra.userid
            AND ue.status = :userenabled
          WHERE ra.userid = :userid
            AND ue.timestart <= :nowstart
            AND (ue.timeend = 0 OR ue.timeend > :nowend)",
        $params
    );

    if ($haslearnercourses) {
        $navigation->add(
            get_string('learnerportal', 'local_onlineinstitute'),
            new moodle_url('/local/onlineinstitute/learner_portal.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_onlineinstitute_learner_portal'
        );
    }

    $params['roleshortname'] = 'oi_teacher';
    $params['categoryprefix'] = $DB->sql_like_escape('OI-') . '%';
    $hasteachercourses = $DB->record_exists_sql(
        "SELECT 1
           FROM {role_assignments} ra
           JOIN {context} ctx
             ON ctx.id = ra.contextid
            AND ctx.contextlevel = :contextlevel
           JOIN {role} r
             ON r.id = ra.roleid
            AND r.shortname = :roleshortname
           JOIN {course} c
             ON c.id = ctx.instanceid
            AND c.visible = 1
            AND c.id <> :siteid
           JOIN {course_categories} cat
             ON cat.id = c.category
            AND " . $DB->sql_like('cat.idnumber', ':categoryprefix') . "
           JOIN {enrol} e
             ON e.courseid = c.id
            AND e.status = :enrolenabled
           JOIN {user_enrolments} ue
             ON ue.enrolid = e.id
            AND ue.userid = ra.userid
            AND ue.status = :userenabled
          WHERE ra.userid = :userid
            AND ue.timestart <= :nowstart
            AND (ue.timeend = 0 OR ue.timeend > :nowend)",
        $params
    );

    if ($hasteachercourses) {
        $navigation->add(
            get_string('teacherportal', 'local_onlineinstitute'),
            new moodle_url('/local/onlineinstitute/teacher_portal.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_onlineinstitute_teacher_portal'
        );
    }
}
