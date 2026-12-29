<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

// Child theme configuration runs before parent theme configuration.
require_once(__DIR__ . '/../boost/lib.php');

$THEME->name = 'onlineinstitute';
$THEME->parents = ['boost'];
$THEME->sheets = ['onlineinstitute'];
$THEME->editor_sheets = [];
$THEME->scss = static function($theme) {
    return theme_boost_get_main_scss_content($theme);
};
// Layouts are inherited from Boost; Moodle 5.3 does not expose a
// theme_boost_get_default_layouts() helper.
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->haseditswitch = true;
$THEME->yuicssmodules = [];
