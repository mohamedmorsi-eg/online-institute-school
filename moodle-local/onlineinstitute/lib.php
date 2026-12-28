<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

/**
 * Add a guardian portal navigation item only for users with verified links.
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

    if (!$hasverifiedlearners) {
        return;
    }

    $navigation->add(
        get_string('guardianportal', 'local_onlineinstitute'),
        new moodle_url('/local/onlineinstitute/guardian_portal.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_onlineinstitute_guardian_portal'
    );
}
