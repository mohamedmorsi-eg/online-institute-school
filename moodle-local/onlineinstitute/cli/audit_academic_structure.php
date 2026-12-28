<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only audit of the Online Institute academic category structure.
 *
 * This script never creates, updates, hides, or deletes Moodle records.
 *
 * @package local_onlineinstitute
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\\core\\session\\manager::set_user(reset($admins));

$expected = [
    'مرحلة التأسيس' => ['KG1', 'KG2'],
    'المرحلة الابتدائية' => [
        'الصف الأول الابتدائي',
        'الصف الثاني الابتدائي',
        'الصف الثالث الابتدائي',
        'الصف الرابع الابتدائي',
        'الصف الخامس الابتدائي',
        'الصف السادس الابتدائي',
    ],
    'المرحلة الإعدادية' => [
        'الصف الأول الإعدادي',
        'الصف الثاني الإعدادي',
        'الصف الثالث الإعدادي',
    ],
    'المرحلة الثانوية' => [
        'الصف الأول الثانوي',
        'الصف الثاني الثانوي',
        'الصف الثالث الثانوي',
    ],
];

$categories = core_course_category::get_all(['returnhidden' => true]);
$byparentandname = [];
foreach ($categories as $category) {
    $key = (int)$category->parent . ':' . $category->name;
    $byparentandname[$key][] = $category;
}

$issues = 0;
$checked = 0;
cli_writeln('Online Institute academic structure audit (READ ONLY)');
cli_writeln('====================================================');

foreach ($expected as $stagename => $grades) {
    $checked++;
    $stagekey = '0:' . $stagename;
    $stagematches = $byparentandname[$stagekey] ?? [];

    if (count($stagematches) === 0) {
        cli_writeln('[MISSING STAGE] ' . $stagename);
        $issues++;
        continue;
    }
    if (count($stagematches) > 1) {
        cli_writeln('[DUPLICATE STAGE] ' . $stagename . ' (' . count($stagematches) . ')');
        $issues++;
        continue;
    }

    $stage = reset($stagematches);
    cli_writeln('[OK STAGE] ' . $stagename . ' (id=' . $stage->id . ')');

    foreach ($grades as $gradename) {
        $checked++;
        $key = (int)$stage->id . ':' . $gradename;
        $matches = $byparentandname[$key] ?? [];

        if (count($matches) === 0) {
            cli_writeln('  [MISSING GRADE] ' . $gradename);
            $issues++;
        } else if (count($matches) > 1) {
            cli_writeln('  [DUPLICATE GRADE] ' . $gradename . ' (' . count($matches) . ')');
            $issues++;
        } else {
            $grade = reset($matches);
            cli_writeln('  [OK GRADE] ' . $gradename . ' (id=' . $grade->id . ')');
        }
    }
}

cli_writeln('----------------------------------------------------');
cli_writeln('Categories checked: ' . $checked);
cli_writeln('Issues found: ' . $issues);
cli_writeln('No data was changed.');

if ($issues > 0) {
    exit(1);
}
exit(0);
