<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Reconcile the Online Institute category tree while preserving existing IDs.
 *
 * Known legacy category idnumbers are explicitly mapped to the new stable
 * project idnumbers. Existing categories are renamed/re-keyed in place;
 * courses and course content remain attached to the same category IDs.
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
\core\session\manager::set_user(reset($admins));

/**
 * Find a category by target/legacy idnumber or exact target name and parent.
 *
 * @param array $categories
 * @param string $name
 * @param string $targetidnumber
 * @param array $legacyidnumbers
 * @param int $parentid
 * @return core_course_category|null
 */
function oi_find_category(array $categories, string $name, string $targetidnumber,
        array $legacyidnumbers, int $parentid): ?core_course_category {
    $matches = [];
    foreach ($categories as $category) {
        $byidnumber = $category->idnumber === $targetidnumber ||
            in_array($category->idnumber, $legacyidnumbers, true);
        $byname = $category->name === $name && (int)$category->parent === $parentid;
        if ($byidnumber || $byname) {
            $matches[$category->id] = $category;
        }
    }
    if (count($matches) > 1) {
        throw new RuntimeException('Multiple categories match target "' . $name .
            '" / "' . $targetidnumber . '". No changes were made.');
    }
    return $matches ? reset($matches) : null;
}

/**
 * Check whether another category already owns a target idnumber or sibling name.
 *
 * @param array $categories
 * @param int $ownid
 * @param string $name
 * @param string $idnumber
 * @param int $parentid
 * @return void
 */
function oi_check_category_conflicts(array $categories, int $ownid, string $name,
        string $idnumber, int $parentid): void {
    foreach ($categories as $category) {
        if ((int)$category->id === $ownid) {
            continue;
        }
        if ($category->idnumber === $idnumber) {
            throw new RuntimeException('Target idnumber "' . $idnumber .
                '" is already used by category id ' . $category->id . '. No changes were made.');
        }
        if ((int)$category->parent === $parentid && $category->name === $name) {
            throw new RuntimeException('Target category name "' . $name .
                '" already exists under parent ' . $parentid . '. No changes were made.');
        }
    }
}

/**
 * Update a matched category in place, or create it if genuinely absent.
 *
 * @param array $categories
 * @param string $name
 * @param string $idnumber
 * @param array $legacyidnumbers
 * @param int $parentid
 * @return core_course_category
 */
function oi_reconcile_category(array &$categories, string $name, string $idnumber,
        array $legacyidnumbers, int $parentid): core_course_category {
    $category = oi_find_category($categories, $name, $idnumber, $legacyidnumbers, $parentid);
    $ownid = $category ? (int)$category->id : 0;
    oi_check_category_conflicts($categories, $ownid, $name, $idnumber, $parentid);

    if ($category) {
        if ((int)$category->parent !== $parentid) {
            throw new RuntimeException('Category "' . $name . '" (id=' . $category->id .
                ') has an unexpected parent. No changes were made.');
        }
        if ($category->name !== $name || $category->idnumber !== $idnumber) {
            $category->update((object)[
                'name' => $name,
                'idnumber' => $idnumber,
            ]);
            $category = core_course_category::get($category->id, MUST_EXIST, true);
            $categories[$category->id] = $category;
            cli_writeln('Updated existing category id=' . $category->id .
                ': ' . $name . ' [' . $idnumber . ']');
        } else {
            cli_writeln('Already correct: ' . $name . ' [' . $idnumber . ']');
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
    cli_writeln('Created missing category: ' . $name . ' [' . $idnumber . ']');
    return $category;
}

$structure = [
    [
        'name' => 'مرحلة التأسيس',
        'idnumber' => 'OI-STAGE-KG',
        'legacy' => ['K.G'],
        'children' => [
            ['name' => 'KG1', 'idnumber' => 'OI-KG1', 'legacy' => ['KG-1']],
            ['name' => 'KG2', 'idnumber' => 'OI-KG2', 'legacy' => ['KG-2']],
        ],
    ],
    [
        'name' => 'المرحلة الابتدائية',
        'idnumber' => 'OI-STAGE-PRIMARY',
        'legacy' => ['PRIMARY'],
        'children' => [
            ['name' => 'الصف الأول', 'idnumber' => 'OI-PRI-01', 'legacy' => ['PRIM-1']],
            ['name' => 'الصف الثاني', 'idnumber' => 'OI-PRI-02', 'legacy' => ['PRIM-2']],
            ['name' => 'الصف الثالث', 'idnumber' => 'OI-PRI-03', 'legacy' => ['PRIM-3']],
            ['name' => 'الصف الرابع', 'idnumber' => 'OI-PRI-04', 'legacy' => ['PRIM-4']],
            ['name' => 'الصف الخامس', 'idnumber' => 'OI-PRI-05', 'legacy' => ['PRIM-5']],
            ['name' => 'الصف السادس', 'idnumber' => 'OI-PRI-06', 'legacy' => ['PRIM-6']],
        ],
    ],
    [
        'name' => 'المرحلة الإعدادية',
        'idnumber' => 'OI-STAGE-PREP',
        'legacy' => ['PREPARATORY'],
        'children' => [
            ['name' => 'الصف الأول', 'idnumber' => 'OI-PREP-01', 'legacy' => ['PREP-1']],
            ['name' => 'الصف الثاني', 'idnumber' => 'OI-PREP-02', 'legacy' => ['PREP-2']],
            ['name' => 'الصف الثالث', 'idnumber' => 'OI-PREP-03', 'legacy' => ['PREP-3']],
        ],
    ],
    [
        'name' => 'المرحلة الثانوية',
        'idnumber' => 'OI-STAGE-SECONDARY',
        'legacy' => ['SECONDARY'],
        'children' => [
            ['name' => 'الصف الأول', 'idnumber' => 'OI-SEC-01', 'legacy' => ['SECO-1']],
            ['name' => 'الصف الثاني', 'idnumber' => 'OI-SEC-02', 'legacy' => ['SECO-2']],
            ['name' => 'الصف الثالث', 'idnumber' => 'OI-SEC-03', 'legacy' => ['SECO-3']],
        ],
    ],
];

try {
    $categories = core_course_category::get_all(['returnhidden' => true]);
    $transaction = $DB->start_delegated_transaction();

    foreach ($structure as $stage) {
        $parent = oi_reconcile_category(
            $categories,
            $stage['name'],
            $stage['idnumber'],
            $stage['legacy'],
            0
        );
        foreach ($stage['children'] as $grade) {
            oi_reconcile_category(
                $categories,
                $grade['name'],
                $grade['idnumber'],
                $grade['legacy'],
                (int)$parent->id
            );
        }
    }

    $transaction->allow_commit();
    cli_writeln('');
    cli_writeln('Academic category reconciliation completed.');
    cli_writeln('Existing category IDs and course-to-category links were preserved.');
    cli_writeln('No courses, enrolments, cohorts, or course content were modified.');
} catch (Throwable $e) {
    if (isset($transaction)) {
        $transaction->rollback($e);
    }
    cli_error($e->getMessage());
}
