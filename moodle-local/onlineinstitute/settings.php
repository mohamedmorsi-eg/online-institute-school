<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig || has_capability('local/onlineinstitute:manage', context_system::instance())) {
    $settings = new admin_settingpage(
        'local_onlineinstitute',
        get_string('settings', 'local_onlineinstitute')
    );

    $ADMIN->add('localplugins', $settings);\n\n    $ADMIN->add('localplugins', new admin_externalpage(\n        'local_onlineinstitute_dashboard',\n        get_string('dashboard', 'local_onlineinstitute'),\n        new moodle_url('/local/onlineinstitute/index.php'),\n        'local/onlineinstitute:manage'\n    ));

    $settings->add(new admin_setting_heading(
        'local_onlineinstitute/academicheading',
        get_string('academicsettings', 'local_onlineinstitute'),
        get_string('academicsettings_desc', 'local_onlineinstitute')
    ));

    $settings->add(new admin_setting_configtext(
        'local_onlineinstitute/academicyear',
        get_string('academicyear', 'local_onlineinstitute'),
        get_string('academicyear_desc', 'local_onlineinstitute'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configselect(
        'local_onlineinstitute/currentterm',
        get_string('currentterm', 'local_onlineinstitute'),
        get_string('currentterm_desc', 'local_onlineinstitute'),
        'first',
        [
            'first' => get_string('term_first', 'local_onlineinstitute'),
            'second' => get_string('term_second', 'local_onlineinstitute'),
            'summer' => get_string('term_summer', 'local_onlineinstitute'),
        ]
    ));

    $settings->add(new admin_setting_heading(
        'local_onlineinstitute/contactheading',
        get_string('contactsettings', 'local_onlineinstitute'),
        get_string('contactsettings_desc', 'local_onlineinstitute')
    ));

    $settings->add(new admin_setting_configtext(
        'local_onlineinstitute/supportemail',
        get_string('supportemail', 'local_onlineinstitute'),
        get_string('supportemail_desc', 'local_onlineinstitute'),
        '',
        PARAM_EMAIL
    ));

    $settings->add(new admin_setting_configtext(
        'local_onlineinstitute/supportphone',
        get_string('supportphone', 'local_onlineinstitute'),
        get_string('supportphone_desc', 'local_onlineinstitute'),
        '',
        PARAM_TEXT
    ));
}
