<?php
// This file is part of Moodle - http://moodle.org/.

namespace local_onlineinstitute\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Renders live BigBlueButton activities available to the current course user.
 *
 * @package local_onlineinstitute
 */
class live_class_portal {
    /**
     * List visible BigBlueButton activities from the supplied course records.
     *
     * Uses Moodle course-module visibility and URL APIs so availability,
     * enrolment and activity access remain enforced by Moodle itself.
     *
     * @param array $courses Course records keyed by course ID.
     * @return string HTML fragment.
     */
    public static function render(array $courses): string {
        global $OUTPUT, $USER;

        $rows = [];
        foreach ($courses as $course) {
            $modinfo = get_fast_modinfo((int)$course->id, (int)$USER->id);
            foreach ($modinfo->get_cms() as $cm) {
                if ($cm->modname !== 'bigbluebuttonbn' || !$cm->uservisible) {
                    continue;
                }

                $url = $cm->url;
                if (!$url) {
                    continue;
                }

                $rows[] = [
                    format_string($course->fullname),
                    format_string($cm->name),
                    \html_writer::link(
                        $url,
                        get_string('liveclassopen', 'local_onlineinstitute'),
                        ['class' => 'btn btn-primary btn-sm']
                    ),
                ];
            }
        }

        if (!$rows) {
            return $OUTPUT->notification(
                get_string('liveclassesnone', 'local_onlineinstitute'),
                'info'
            );
        }

        $table = new \html_table();
        $table->attributes['class'] = 'generaltable table table-striped';
        $table->head = [
            get_string('course'),
            get_string('liveclassesactivity', 'local_onlineinstitute'),
            get_string('actions'),
        ];
        $table->data = $rows;

        return \html_writer::table($table);
    }
}
