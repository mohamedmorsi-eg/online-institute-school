<?php
// This file is part of Moodle - http://moodle.org/.

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\core\session\manager::set_user(reset($admins));

/**
 * Find or create a category without duplicating an existing category.
 *
 * Existing categories are matched by exact name and parent. If an existing
 * category has no idnumber, the stable project idnumber is added.
 *
 * @param string $name
 * @param string $idnumber
 * @param int $parentid
 * @param array $categories
 * @return core_course_category
 */
function oi_ensure_category(string $name, string $idnumber, int $parentid, array &$categories): core_course_category {
    $matches = [];
    foreach ($categories as $category) {
        if ($category->name === $name && (int)$category->parent === $parentid) {
            $matches[] = $category;
        }
    }

    if (count($matches) > 1) {
        throw new moodle_exception('Multiple categories match "' . $name . '" under parent ' . $parentid .
            '. Resolve the duplicate manually; no category was created.');
    }

    if (count($matches) === 1) {
        $category = reset($matches);
        if ($category->idnumber !== '' && $category->idnumber !== $idnumber) {
            throw new moodle_exception('Category "' . $name . '" already has a different idnumber: ' .
                $category->idnumber . '. No changes were made.');
        }
        if ($category->idnumber === '') {
            $category->update((object)['idnumber' => $idnumber]);
            $category = core_course_category::get($category->id, MUST_EXIST, true);
            $categories[$category->id] = $category;
            cli_writeln('Updated idnumber: ' . $name . ' [' . $idnumber . ']');
        } else {
            cli_writeln('Already exists: ' . $name);
        }
        return $category;
    }

    $category = core_course_category::create((object)[
        'name' => $name,
        'idnumber' => $idnumber,
        'parent' => $parentid,
        'visible' => 1,
    ]);
    $categories[$category->id] = $category;
    cli_writeln('Created: ' . $name . ' [' . $idnumber . ']');
    return $category;
}

try {
    $categories = core_course_category::get_all(['returnhidden' => true]);

    $structure = [
        [
            'name' => 'مرحلة التأسيس',
            'idnumber' => 'OI-STAGE-KG',
            'children' => [
                ['name' => 'KG1', 'idnumber' => 'OI-KG1'],
                ['name' => 'KG2', 'idnumber' => 'OI-KG2'],
            ],
        ],
        [
            'name' => 'المرحلة الابتدائية',
            'idnumber' => 'OI-STAGE-PRIMARY',
            'children' => [
                ['name' => 'الصف الأول الابتدائي', 'idnumber' => 'OI-PRI-01'],
                ['name' => 'الصف الثاني الابتدائي', 'idnumber' => 'OI-PRI-02'],
                ['name' => 'الصف الثالث الابتدائي', 'idnumber' => 'OI-PRI-03'],
                ['name' => 'الصف الرابع الابتدائي', 'idnumber' => 'OI-PRI-04'],
                ['name' => 'الصف الخامس الابتدائي', 'idnumber' => 'OI-PRI-05'],
                ['name' => 'الصف السادس الابتدائي', 'idnumber' => 'OI-PRI-06'],
            ],
        ],
        [
            'name' => 'المرحلة الإعدادية',
            'idnumber' => 'OI-STAGE-PREP',
            'children' => [
                ['name' => 'الصف الأول الإعدادي', 'idnumber' => 'OI-PREP-01'],
                ['name' => 'الصف الثاني الإعدادي', 'idnumber' => 'OI-PREP-02'],
                ['name' => 'الصف الثالث الإعدادي', 'idnumber' => 'OI-PREP-03'],
            ],
        ],
        [
            'name' => 'المرحلة الثانوية',
            'idnumber' => 'OI-STAGE-SECONDARY',
            'children' => [
                ['name' => 'الصف الأول الثانوي', 'idnumber' => 'OI-SEC-01'],
                ['name' => 'الصف الثاني الثانوي', 'idnumber' => 'OI-SEC-02'],
                ['name' => 'الصف الثالث الثانوي', 'idnumber' => 'OI-SEC-03'],
            ],
        ],
    ];

    foreach ($structure as $stage) {
        $parent = oi_ensure_category($stage['name'], $stage['idnumber'], 0, $categories);
        foreach ($stage['children'] as $grade) {
            oi_ensure_category($grade['name'], $grade['idnumber'], (int)$parent->id, $categories);
        }
    }

    cli_writeln('');
    cli_writeln('Academic category reconciliation completed.');
    cli_writeln('Existing courses and course content were not modified.');
} catch (Throwable $e) {
    cli_error($e->getMessage());
}
