<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig || has_capability('local/onlineinstitute:manage', context_system::instance())) {
    $settings = new admin_settingpage(
        'local_onlineinstitute',
        get_string('settings', 'local_onlineinstitute')
    );

    $ADMIN->add('localplugins', $settings);

    $settings->add(new admin_setting_configtext(
        'local_onlineinstitute/academicyear',
        get_string('academicyear', 'local_onlineinstitute'),
        get_string('academicyear_desc', 'local_onlineinstitute'),
        '',
        PARAM_TEXT
    ));
}
