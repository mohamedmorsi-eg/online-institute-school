<?php
// This file is part of Moodle - http://moodle.org/.

defined('MOODLE_INTERNAL') || die();

$THEME->name = 'onlineinstitute';
$THEME->parents = ['boost'];
$THEME->sheets = ['onlineinstitute'];
$THEME->editor_sheets = [];
$THEME->scss = static function($theme) {
    return theme_boost_get_main_scss_content($theme);
};
$THEME->layouts = theme_boost_get_default_layouts();
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->haseditswitch = true;
$THEME->yuicssmodules = [];
