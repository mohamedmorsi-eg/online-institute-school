<?php
// This file is part of Moodle - http://moodle.org/.

namespace local_onlineinstitute\privacy;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Privacy provider tests for Online Institute guardian relationships.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Tests for the Online Institute privacy provider.
 */
#[Group('local_onlineinstitute')]
#[CoversClass(provider::class)]
final class provider_test extends \advanced_testcase {

    /**
     * Create a relationship row for privacy tests.
     *
     * @param int $guardianid
     * @param int $learnerid
     * @param int $createdby
     * @param int $verifiedby
     * @return int
     */
    private function create_relationship(
        int $guardianid,
        int $learnerid,
        int $createdby,
        int $verifiedby
    ): int {
        global $DB;

        $now = time();
        return (int)$DB->insert_record('local_oi_guardian', (object)[
            'guardianid' => $guardianid,
            'learnerid' => $learnerid,
            'relationship' => 'guardian',
            'verificationstatus' => 'verified',
            'verifiedby' => $verifiedby,
            'timeverified' => $now,
            'timecreated' => $now,
            'timemodified' => $now,
            'createdby' => $createdby,
        ]);
    }

    /**
     * Build an approved system-context request for one user.
     *
     * @param stdClass $user
     * @return \core_privacy\local\request\approved_contextlist
     */
    private function approved_system_contextlist(\stdClass $user): \core_privacy\local\request\approved_contextlist {
        return new \core_privacy\local\request\approved_contextlist(
            $user,
            'local_onlineinstitute',
            [\context_system::instance()->id]
        );
    }

    /**
     * Deleting a record creator must anonymise the actor, not erase the family link.
     */
    public function test_delete_data_for_user_anonymises_creator_and_preserves_relationship(): void {
        global $DB;

        $this->resetAfterTest();
        $guardian = $this->getDataGenerator()->create_user();
        $learner = $this->getDataGenerator()->create_user();
        $creator = $this->getDataGenerator()->create_user();
        $verifier = $this->getDataGenerator()->create_user();
        $id = $this->create_relationship($guardian->id, $learner->id, $creator->id, $verifier->id);

        \local_onlineinstitute\privacy\provider::delete_data_for_user(
            $this->approved_system_contextlist($creator)
        );

        $record = $DB->get_record('local_oi_guardian', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame(0, (int)$record->createdby);
        $this->assertSame((int)$verifier->id, (int)$record->verifiedby);
        $this->assertSame((int)$guardian->id, (int)$record->guardianid);
        $this->assertSame((int)$learner->id, (int)$record->learnerid);
    }

    /**
     * Deleting a verifier must anonymise the actor, not erase the family link.
     */
    public function test_delete_data_for_user_anonymises_verifier_and_preserves_relationship(): void {
        global $DB;

        $this->resetAfterTest();
        $guardian = $this->getDataGenerator()->create_user();
        $learner = $this->getDataGenerator()->create_user();
        $creator = $this->getDataGenerator()->create_user();
        $verifier = $this->getDataGenerator()->create_user();
        $id = $this->create_relationship($guardian->id, $learner->id, $creator->id, $verifier->id);

        \local_onlineinstitute\privacy\provider::delete_data_for_user(
            $this->approved_system_contextlist($verifier)
        );

        $record = $DB->get_record('local_oi_guardian', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame((int)$creator->id, (int)$record->createdby);
        $this->assertSame(0, (int)$record->verifiedby);
        $this->assertSame((int)$guardian->id, (int)$record->guardianid);
        $this->assertSame((int)$learner->id, (int)$record->learnerid);
    }

    /**
     * Deleting a guardian who is a party to the relationship removes that link.
     */
    public function test_delete_data_for_user_removes_relationship_for_guardian_party(): void {
        global $DB;

        $this->resetAfterTest();
        $guardian = $this->getDataGenerator()->create_user();
        $learner = $this->getDataGenerator()->create_user();
        $creator = $this->getDataGenerator()->create_user();
        $verifier = $this->getDataGenerator()->create_user();
        $id = $this->create_relationship($guardian->id, $learner->id, $creator->id, $verifier->id);

        \local_onlineinstitute\privacy\provider::delete_data_for_user(
            $this->approved_system_contextlist($guardian)
        );

        $this->assertFalse($DB->record_exists('local_oi_guardian', ['id' => $id]));
    }

    /**
     * Bulk deletion removes relationships for parties and anonymises audit actors.
     */
    public function test_delete_data_for_users_preserves_relationships_without_deleted_parties(): void {
        global $DB;

        $this->resetAfterTest();
        $guardian = $this->getDataGenerator()->create_user();
        $learner = $this->getDataGenerator()->create_user();
        $creator = $this->getDataGenerator()->create_user();
        $verifier = $this->getDataGenerator()->create_user();
        $otherguardian = $this->getDataGenerator()->create_user();
        $otherlearner = $this->getDataGenerator()->create_user();

        $partyrelationshipid = $this->create_relationship(
            $guardian->id,
            $learner->id,
            $creator->id,
            $verifier->id
        );
        $auditrelationshipid = $this->create_relationship(
            $otherguardian->id,
            $otherlearner->id,
            $creator->id,
            $verifier->id
        );

        $approveduserlist = new \core_privacy\local\request\approved_userlist(
            \context_system::instance(),
            'local_onlineinstitute',
            [$guardian->id, $creator->id, $verifier->id]
        );
        \local_onlineinstitute\privacy\provider::delete_data_for_users($approveduserlist);

        $this->assertFalse($DB->record_exists('local_oi_guardian', ['id' => $partyrelationshipid]));
        $auditrecord = $DB->get_record(
            'local_oi_guardian',
            ['id' => $auditrelationshipid],
            '*',
            MUST_EXIST
        );
        $this->assertSame(0, (int)$auditrecord->createdby);
        $this->assertSame(0, (int)$auditrecord->verifiedby);
        $this->assertSame((int)$otherguardian->id, (int)$auditrecord->guardianid);
        $this->assertSame((int)$otherlearner->id, (int)$auditrecord->learnerid);
    }


    /**
     * Deleting a learner who is a party to the relationship removes that link.
     */
    public function test_delete_data_for_user_removes_relationship_for_learner_party(): void {
        global $DB;

        $this->resetAfterTest();
        $guardian = $this->getDataGenerator()->create_user();
        $learner = $this->getDataGenerator()->create_user();
        $creator = $this->getDataGenerator()->create_user();
        $verifier = $this->getDataGenerator()->create_user();
        $id = $this->create_relationship($guardian->id, $learner->id, $creator->id, $verifier->id);

        \local_onlineinstitute\privacy\provider::delete_data_for_user(
            $this->approved_system_contextlist($learner)
        );

        $this->assertFalse($DB->record_exists('local_oi_guardian', ['id' => $id]));
    }

}
