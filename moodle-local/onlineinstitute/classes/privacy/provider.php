<?php
// This file is part of Moodle - http://moodle.org/.

namespace local_onlineinstitute\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\plugin\provider as plugin_provider;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for Online Institute guardian-to-learner relationships.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
        \core_privacy\local\metadata\provider,
        plugin_provider,
        \core_privacy\local\request\core_userlist_provider {

    /**
     * Describe personal data stored in guardian relationships.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'local_oi_guardian',
            [
                'guardianid' => 'privacy:metadata:local_oi_guardian:guardianid',
                'learnerid' => 'privacy:metadata:local_oi_guardian:learnerid',
                'relationship' => 'privacy:metadata:local_oi_guardian:relationship',
                'verificationstatus' => 'privacy:metadata:local_oi_guardian:verificationstatus',
                'verifiedby' => 'privacy:metadata:local_oi_guardian:verifiedby',
                'timeverified' => 'privacy:metadata:local_oi_guardian:timeverified',
                'timecreated' => 'privacy:metadata:local_oi_guardian:timecreated',
                'timemodified' => 'privacy:metadata:local_oi_guardian:timemodified',
                'createdby' => 'privacy:metadata:local_oi_guardian:createdby',
            ],
            'privacy:metadata:local_oi_guardian'
        );
        return $collection;
    }

    /**
     * Find the system context containing data about a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        $systemcontext = \context_system::instance();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.id = :contextid
                   AND EXISTS (
                       SELECT 1
                         FROM {local_oi_guardian} rel
                        WHERE rel.guardianid = :guardianid
                           OR rel.learnerid = :learnerid
                           OR rel.createdby = :createdby
                           OR rel.verifiedby = :verifiedby
                   )";
        $params = [
            'contextid' => $systemcontext->id,
            'guardianid' => $userid,
            'learnerid' => $userid,
            'createdby' => $userid,
            'verifiedby' => $userid,
        ];
        $contextlist->add_from_sql($sql, $params);
        return $contextlist;
    }

    /**
     * Export all guardian relationships involving the requested user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }

            $records = $DB->get_records_select(
                'local_oi_guardian',
                'guardianid = :guardianid OR learnerid = :learnerid OR createdby = :createdby OR verifiedby = :verifiedby',
                [
                    'guardianid' => $userid,
                    'learnerid' => $userid,
                    'createdby' => $userid,
                    'verifiedby' => $userid,
                ],
                'id ASC'
            );
            if ($records) {
                writer::with_context($context)->export_data(
                    [get_string('guardianrelationships', 'local_onlineinstitute')],
                    (object)['relationships' => array_values($records)]
                );
            }
        }
    }

    /**
     * Delete all relationship data in the specified context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('local_oi_guardian');
        }
    }

    /**
     * Delete relationship data about the requested user.
     *
     * A guardian or learner is a party to the relationship, so those rows are
     * deleted. A creator or verifier is only an audit actor; their identifiers
     * are anonymised while the relationship itself is retained.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }

            $DB->delete_records_select(
                'local_oi_guardian',
                'guardianid = :guardianid OR learnerid = :learnerid',
                [
                    'guardianid' => $userid,
                    'learnerid' => $userid,
                ]
            );

            $DB->set_field('local_oi_guardian', 'createdby', 0, ['createdby' => $userid]);
            $DB->set_field('local_oi_guardian', 'verifiedby', 0, ['verifiedby' => $userid]);
        }
    }

    /**
     * Add all users with relationship data to the system-context user list.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }

        $sql = "SELECT guardianid AS userid FROM {local_oi_guardian}
                UNION
                SELECT learnerid AS userid FROM {local_oi_guardian}
                UNION
                SELECT createdby AS userid FROM {local_oi_guardian}
                UNION
                SELECT verifiedby AS userid FROM {local_oi_guardian} WHERE verifiedby > 0";
        $userlist->add_from_sql('userid', $sql, []);
    }

    /**
     * Delete relationship data about approved users in the system context.
     *
     * Relationships involving an approved guardian or learner are deleted.
     * Creator and verifier references on all remaining relationships are
     * anonymised instead of deleting relationships belonging to other users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }

        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }

        [$guardianinsql, $guardianparams] = $DB->get_in_or_equal(
            $userids,
            SQL_PARAMS_NAMED,
            'guardianid'
        );
        [$learnerinsql, $learnerparams] = $DB->get_in_or_equal(
            $userids,
            SQL_PARAMS_NAMED,
            'learnerid'
        );

        $DB->delete_records_select(
            'local_oi_guardian',
            "guardianid {$guardianinsql} OR learnerid {$learnerinsql}",
            $guardianparams + $learnerparams
        );

        [$creatorinsql, $creatorparams] = $DB->get_in_or_equal(
            $userids,
            SQL_PARAMS_NAMED,
            'creatorid'
        );
        $DB->set_field_select(
            'local_oi_guardian',
            'createdby',
            0,
            "createdby {$creatorinsql}",
            $creatorparams
        );

        [$verifierinsql, $verifierparams] = $DB->get_in_or_equal(
            $userids,
            SQL_PARAMS_NAMED,
            'verifierid'
        );
        $DB->set_field_select(
            'local_oi_guardian',
            'verifiedby',
            0,
            "verifiedby {$verifierinsql}",
            $verifierparams
        );
    }

}
