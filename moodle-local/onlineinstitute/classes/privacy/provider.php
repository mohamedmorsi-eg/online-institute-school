<?php
// This file is part of Moodle - http://moodle.org/.

namespace local_onlineinstitute\privacy;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider for the Online Institute foundation plugin.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\null_provider {
    /**
     * Explain why this plugin does not store personal data.
     *
     * @return string
     */
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
