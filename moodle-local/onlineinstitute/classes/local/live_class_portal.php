<?php
// This file is part of Moodle - http://moodle.org/.

namespace local_onlineinstitute\\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Renders live BigBlueButton activities and teacher creation shortcuts.
 *
 * @package local_onlineinstitute
 */
class live_class_portal {
    /**
     * List visible BigBlueButton activities and permitted creation links.
     *
     * @param array $courses Course records keyed by course ID.
     * @return string HTML fragment.
     */
    public static function render(array $courses): string {
        global $OUTPUT, $USER;

        $rows = [];
        foreach ($courses as $course) {
            $coursecontext = \\context_course::instance((int)$course->id);
            $cancreate = has_capability('moodle/course:manageactivities', $coursecontext);
            $modinfo = get_fast_modinfo((int)$course->id, (int)$USER->id);
            $activities = [];

            foreach ($modinfo->get_cms() as $cm) {
                if ($cm->modname !== 'bigbluebuttonbn' || !$cm->uservisible || !$cm->url) {
                    continue;
                }

                $activities[] = [
                    format_string($cm->name),
                    \\html_writer::link(
                        $cm->url,
                        get_string('liveclassopen', 'local_onlineinstitute'),
                        ['class' => 'btn btn-primary btn-sm']
                    ),
                ];
            }

            $createaction = '';
            if ($cancreate) {
                // Moodle's native activity form enforces module availability and capabilities.
                $createurl = new \\moodle_url('/course/modedit.php', [
                    'add' => 'bigbluebuttonbn',
                    'course' => (int)$course->id,
                    'section' => 0,
                    'return' => 0,
                ]);
                $createaction = \\html_writer::link(
                    $createurl,
                    get_string('liveclasscreate', 'local_onlineinstitute'),
                    ['class' => 'btn btn-success btn-sm']
                );
            }

            if (!$activities) {
                $rows[] = [
                    format_string($course->fullname),
                    get_string('liveclassesnocourseactivity', 'local_onlineinstitute'),
                    $createaction,
                ];
                continue;
            }

            foreach ($activities as [$activityname, $joinaction]) {
                $actions = $joinaction;
                if ($createaction !== '') {
                    $actions .= ' ' . $createaction;
                }
                $rows[] = [
                    format_string($course->fullname),
                    $activityname,
                    $actions,
                ];
            }
        }

        if (!$rows) {
            return $OUTPUT->notification(
                get_string('liveclassesnone', 'local_onlineinstitute'),
                'info'
            );
        }

        $table = new \\html_table();
        $table->attributes['class'] = 'generaltable table table-striped';
        $table->head = [
            get_string('course'),
            get_string('liveclassesactivity', 'local_onlineinstitute'),
            get_string('actions'),
        ];
        $table->data = $rows;

        return \\html_writer::table($table);
    }
}
