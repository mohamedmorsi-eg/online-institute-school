<?php
// This file is part of Moodle - http://moodle.org/.

/**
 * Read-only integrity audit for guardian-to-learner relationships.
 *
 * @package    local_onlineinstitute
 * @copyright  2026 Online Institute
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

$admins = get_admins();
if (empty($admins)) {
    cli_error('No Moodle administrator account is available.');
}
\core\session\manager::set_user(reset($admins));
require_capability('moodle/site:config', context_system::instance());

$siteadminids = array_map('intval', array_keys($admins));
$adminlookup = array_fill_keys($siteadminids, true);
$allowedrelationships = ['father', 'mother', 'guardian', 'legalguardian', 'other'];

$sql = "SELECT rel.id, rel.guardianid, rel.learnerid, rel.relationship, rel.verificationstatus,
               rel.verifiedby, rel.timeverified, rel.createdby,
               g.deleted AS guardiandeleted, g.suspended AS guardiansuspended,
               g.auth AS guardianauth, g.mnethostid AS guardianhost,
               l.deleted AS learnerdeleted, l.suspended AS learnersuspended,
               l.auth AS learnerauth, l.mnethostid AS learnerhost,
               creator.deleted AS creatordeleted, verifier.deleted AS verifierdeleted
          FROM {local_oi_guardian} rel
          LEFT JOIN {user} g ON g.id = rel.guardianid
          LEFT JOIN {user} l ON l.id = rel.learnerid
          LEFT JOIN {user} creator ON creator.id = rel.createdby
          LEFT JOIN {user} verifier ON verifier.id = rel.verifiedby AND rel.verifiedby > 0
      ORDER BY rel.id ASC";
$records = $DB->get_records_sql($sql);

cli_writeln('Online Institute guardian relationship audit (READ ONLY)');
cli_writeln('=======================================================');

$issues = 0;
foreach ($records as $record) {
    $problems = [];

    if ($record->guardiandeleted === null || $record->learnerdeleted === null || $record->creatordeleted === null) {
        $problems[] = 'missing-user-reference';
    } else {
        if ((int)$record->guardianid === (int)$record->learnerid) {
            $problems[] = 'self-relationship';
        }
        if ((int)$record->guardiandeleted !== 0 || (int)$record->guardiansuspended !== 0 ||
                $record->guardianauth === 'nologin' || (int)$record->guardianhost !== (int)$CFG->mnet_localhost_id ||
                (int)$record->guardianid === (int)$CFG->siteguest || isset($adminlookup[(int)$record->guardianid])) {
            $problems[] = 'ineligible-guardian-account';
        }
        if ((int)$record->learnerdeleted !== 0 || (int)$record->learnersuspended !== 0 ||
                $record->learnerauth === 'nologin' || (int)$record->learnerhost !== (int)$CFG->mnet_localhost_id ||
                (int)$record->learnerid === (int)$CFG->siteguest || isset($adminlookup[(int)$record->learnerid])) {
            $problems[] = 'ineligible-learner-account';
        }
        if ((int)$record->creatordeleted !== 0) {
            $problems[] = 'deleted-creator-account';
        }
    }

    if (!in_array($record->verificationstatus, ['pending', 'verified', 'rejected'], true)) {
        $problems[] = 'invalid-verification-status';
    } else if ($record->verificationstatus === 'pending') {
        if ((int)$record->verifiedby !== 0 || (int)$record->timeverified !== 0) {
            $problems[] = 'pending-record-has-review-metadata';
        }
    } else if ((int)$record->verifiedby <= 0 || (int)$record->timeverified <= 0 ||
            $record->verifierdeleted === null || (int)$record->verifierdeleted !== 0) {
        $problems[] = 'invalid-review-audit-fields';
    }

    if (!in_array($record->relationship, $allowedrelationships, true)) {
        $problems[] = 'invalid-relationship-type';
    }

    if ($problems) {
        $issues++;
        cli_writeln('[ISSUE] Relationship ID ' . $record->id . ': ' . implode(', ', $problems));
    }
}

cli_writeln('');
cli_writeln('Relationships checked: ' . count($records));
cli_writeln('Relationships with issues: ' . $issues);
cli_writeln('No Moodle records were created, changed, or deleted.');

exit($issues > 0 ? 1 : 0);
