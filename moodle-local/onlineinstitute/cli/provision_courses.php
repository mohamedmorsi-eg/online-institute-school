<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Preview-first creation of Online Institute course shells from a CSV file.
 *
 * CSV columns: category_idnumber,course_shortname,course_fullname,course_idnumber,summary
 * The command creates missing courses only. Existing courses are never modified
 * or deleted, and the entire input is validated before any course is created.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');

list($options, $unrecognized) = cli_get_params([
    'file' => '',
    'apply' => false,
    'help' => false,
], [
    'f' => 'file',
    'a' => 'apply',
    'h' => 'help',
]);

$usage = "Preview-first creation of course shells from a CSV file.\n\n"
    . "Usage: php provision_courses.php --file=/absolute/path/courses.csv [--apply]\n"
    . "CSV header: category_idnumber,course_shortname,course_fullname,course_idnumber,summary\n"
    . "Use an empty course_idnumber or summary when not required.\n"
    . "New courses use the Topics format with six sections.\n"
    . "Without --apply, the command validates and previews only.\n"
    . "Existing courses are never changed or deleted.\n";

if ($options['help']) {
    cli_writeln($usage);
    exit(0);
}
if ($unrecognized) {
    cli_error('Unknown options: ' . implode(', ', $unrecognized) . "\n" . $usage);
}
if (empty($options['file'])) {
    cli_error('The --file option is required.\n' . $usage);
}

$filepath = realpath($options['file']);
if ($filepath === false || !is_file($filepath) || !is_readable($filepath)) {
    cli_error('CSV file does not exist or is not readable.');
}

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\core\session\manager::set_user(reset($admins));

$systemcontext = context_system::instance();
require_capability('moodle/site:config', $systemcontext);

$handle = fopen($filepath, 'rb');
if ($handle === false) {
    cli_error('Unable to open the CSV file.');
}
$header = fgetcsv($handle);
if (!is_array($header)) {
    fclose($handle);
    cli_error('The CSV file is empty or has no header.');
}
$header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
$header = array_map(static function($value) {
    return trim((string)$value);
}, $header);
if ($header !== ['category_idnumber', 'course_shortname', 'course_fullname', 'course_idnumber', 'summary']) {
    fclose($handle);
    cli_error('CSV header must be exactly: category_idnumber,course_shortname,course_fullname,course_idnumber,summary');
}

$rows = [];
$seen = [];
$seenidnumbers = [];
$errors = [];
$line = 1;
while (($columns = fgetcsv($handle)) !== false) {
    $line++;
    if ($columns === [null] || $columns === []) {
        continue;
    }
    if (count($columns) !== 5) {
        $errors[] = 'Line ' . $line . ': expected exactly five columns.';
        continue;
    }

    $categorykey = trim((string)$columns[0]);
    $shortname = trim((string)$columns[1]);
    $fullname = trim((string)$columns[2]);
    $idnumber = trim((string)$columns[3]);
    $summary = trim((string)$columns[4]);

    if ($categorykey === '' || $shortname === '' || $fullname === '') {
        $errors[] = 'Line ' . $line . ': category idnumber, course shortname, and course fullname are required.';
        continue;
    }
    if (core_text::strlen($shortname) > 100 || core_text::strlen($fullname) > 254) {
        $errors[] = 'Line ' . $line . ': course shortname or fullname exceeds Moodle field limits.';
        continue;
    }
    if (core_text::strlen($idnumber) > 100) {
        $errors[] = 'Line ' . $line . ': course idnumber exceeds 100 characters.';
        continue;
    }

    $key = core_text::strtolower($shortname);
    if (isset($seen[$key])) {
        $errors[] = 'Line ' . $line . ': duplicate course shortname in the CSV.';
        continue;
    }
    $seen[$key] = true;
    if ($idnumber !== '') {
        $idnumberkey = core_text::strtolower($idnumber);
        if (isset($seenidnumbers[$idnumberkey])) {
            $errors[] = 'Line ' . $line . ': duplicate course idnumber in the CSV.';
            continue;
        }
        $seenidnumbers[$idnumberkey] = true;
    }

    $rows[] = [
        'line' => $line,
        'categoryidnumber' => $categorykey,
        'shortname' => $shortname,
        'fullname' => $fullname,
        'idnumber' => $idnumber,
        'summary' => $summary,
    ];
}
fclose($handle);

if (!$rows && !$errors) {
    cli_error('The CSV contains no course rows.');
}

$categories = core_course_category::get_all(['returnhidden' => true]);
$categoriesbyidnumber = [];
foreach ($categories as $category) {
    if ($category->idnumber !== '') {
        $categoriesbyidnumber[$category->idnumber][] = $category;
    }
}

$validated = [];
foreach ($rows as $row) {
    $matches = $categoriesbyidnumber[$row['categoryidnumber']] ?? [];
    if (count($matches) !== 1) {
        $errors[] = 'Line ' . $row['line'] . ': category idnumber ' . $row['categoryidnumber']
            . ' must identify exactly one existing category; found ' . count($matches) . '.';
        continue;
    }
    $category = reset($matches);
    $categorycontext = context_coursecat::instance($category->id);
    if (!has_capability('moodle/course:create', $categorycontext)) {
        $errors[] = 'Line ' . $row['line'] . ': course creation is not permitted in category '
            . $row['categoryidnumber'] . '.';
        continue;
    }

    $existing = $DB->get_record_select('course', 'LOWER(shortname) = :shortname', [
        'shortname' => core_text::strtolower($row['shortname']),
    ]);
    if ($existing) {
        if ((int)$existing->category === (int)$category->id &&
                $existing->fullname === $row['fullname'] &&
                $existing->idnumber === $row['idnumber']) {
            $row['existing'] = true;
            $row['category'] = $category;
            $validated[] = $row;
            continue;
        }
        $errors[] = 'Line ' . $row['line'] . ': course shortname ' . $row['shortname']
            . ' already exists with different course details; it was not changed.';
        continue;
    }

    if ($row['idnumber'] !== '' && $DB->record_exists_select('course', 'LOWER(idnumber) = :idnumber', [
        'idnumber' => core_text::strtolower($row['idnumber']),
    ])) {
        $errors[] = 'Line ' . $row['line'] . ': course idnumber ' . $row['idnumber']
            . ' is already in use.';
        continue;
    }

    $row['existing'] = false;
    $row['category'] = $category;
    $validated[] = $row;
}

if ($errors) {
    cli_writeln('Validation failed; no courses were created:');
    foreach ($errors as $error) {
        cli_writeln(' - ' . $error);
    }
    exit(1);
}

$createcount = 0;
$existingcount = 0;
foreach ($validated as $row) {
    if ($row['existing']) {
        $existingcount++;
        cli_writeln('EXISTS (unchanged): ' . $row['shortname'] . ' -> ' . $row['category']->name);
    } else {
        $createcount++;
        cli_writeln('CREATE: ' . $row['shortname'] . ' -> ' . $row['category']->name);
    }
}
cli_writeln('Rows validated: ' . count($validated));
cli_writeln('New courses: ' . $createcount);
cli_writeln('Already present (unchanged): ' . $existingcount);

if (empty($options['apply'])) {
    cli_writeln('PREVIEW ONLY: no changes made. Re-run with --apply only after reviewing the output.');
    exit(0);
}

try {
    $transaction = $DB->start_delegated_transaction();
    $created = 0;
    foreach ($validated as $row) {
        if ($row['existing']) {
            continue;
        }
        $course = (object)[
            'category' => $row['category']->id,
            'fullname' => $row['fullname'],
            'shortname' => $row['shortname'],
            'idnumber' => $row['idnumber'],
            'summary' => $row['summary'],
            'summaryformat' => FORMAT_PLAIN,
            'format' => 'topics',
            'numsections' => 6,
            'visible' => 1,
        ];
        $newcourse = create_course($course);
        $sectionnames = [
            1 => 'التعريف بالمادة وأهدافها',
            2 => 'المنهج الدراسي',
            3 => 'الدروس التعليمية',
            4 => 'الفيديوهات والمواد المرفقة',
            5 => 'الواجبات والتدريبات',
            6 => 'الاختبارات والتقييمات',
        ];
        $sections = $DB->get_records('course_sections', ['course' => $newcourse->id], 'section ASC');
        $sectionsbynumber = [];
        foreach ($sections as $section) {
            $sectionsbynumber[(int)$section->section] = $section;
        }
        foreach ($sectionnames as $sectionnumber => $sectionname) {
            if (!isset($sectionsbynumber[$sectionnumber])) {
                throw new RuntimeException('New course ' . $newcourse->shortname .
                    ' is missing expected section ' . $sectionnumber . '.');
            }
            course_update_section($newcourse, $sectionsbynumber[$sectionnumber], ['name' => $sectionname]);
        }
        $created++;
    }
    $transaction->allow_commit();
    cli_writeln('Completed. New courses created: ' . $created . '.');
    cli_writeln('Existing courses were not modified or deleted.');
} catch (Throwable $e) {
    cli_error('Course creation failed; database transaction rolled back: ' . $e->getMessage());
}
