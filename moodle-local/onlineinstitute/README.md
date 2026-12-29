# Online Institute local plugin

This Moodle local plugin provides the administration foundation and school-specific workflows for Online Institute. It is under development and is not production-ready.

## Current release

Version `0.5.31` (version code `2026122925`), targeting Moodle 5.3.2.

## Important verification note

Successful repository syntax/schema checks do not prove that pages, SQL, capabilities, privacy APIs, or external integrations work in a running Moodle site. Use synthetic accounts and data until runtime and security testing is complete.

## Guardian portal scope

The guardian portal lists courses only when both conditions are met:
- The learner belongs to an institute-managed grade cohort with an idnumber beginning `OI-COHORT-`.
- The course's direct category idnumber begins with `OI-`.

This prevents a cohort enrolment instance attached to an unrelated course category from appearing in the guardian portal. The portal remains read-only and displays course completion state only. Verify this with synthetic in-scope and out-of-scope courses before using real family data.

## Academic report

The academic report is aggregate-only and read-only. It limits courses to direct categories with idnumbers beginning `OI-`, and separately shows eligible active cohort membership count independent of course enrolment. It excludes deleted, suspended, guest, `nologin`, and site-administrator accounts from learner counts. Validate the SQL and counts on Moodle 5.3.2 with synthetic records.

## Deployment and runtime testing

Deploy through the repository's reviewed deployment script from the development branch, then run Moodle upgrade and cache purge as documented in the root README and go-live checklist. Never commit the `.env` file or service credentials. Do not select the custom theme before visual review. Do not enable Attendance or BigBlueButton for real classes until external service setup, permissions, privacy, and end-to-end tests are complete.

## Guardian relationship privacy deletion

When a data subject is a guardian or learner in a relationship, deleting that user's data removes the relationship row. When the user is only the staff member who created or verified the relationship, the provider anonymises the corresponding `createdby` or `verifiedby` reference and preserves the relationship between the guardian and learner. Regression tests cover creator anonymisation, verifier anonymisation, and deletion for a guardian party.

These tests passed in the Moodle 5.3.2 development environment on 2026-12-29: 5 tests, 15 assertions, zero errors and failures. PHPUnit reported one deprecation notice that remains to be investigated. Repository CI checks syntax and schema but does not execute Moodle PHPUnit tests.


The privacy regression suite also covers bulk approved-user deletion: relationships involving approved guardian/learner parties are removed, while rows belonging to other families remain and approved creator/verifier references are anonymised. Run the plugin PHPUnit tests in the Moodle 5.3.2 test environment; syntax CI alone does not execute them.


## Latest development verification (2026-12-29)

The read-only Moodle foundation audits found all 14 expected grade categories and 14 expected grade cohorts, with no reported structural or relationship-integrity issues. Only KG1 Arabic currently has a course shell; the other 13 grade categories are empty. The KG1 cohort has no members or active enrolments, and no guardian relationship or timetable event records currently exist. Attendance is installed and upgraded in the development Moodle 5.3.2 instance; its schema and integration audits pass, and the upstream suite passes 40 tests / 106 assertions with 49 PHPUnit deprecations. The privacy PHPUnit suite previously passed 5 tests / 15 assertions; rerun it after the latest code changes. Teacher directory and guardian label hardening in 0.5.30 still require runtime page checks.


## 0.5.30 hardening

- The teacher directory now offers only visible courses in categories whose idnumber begins with `OI-`. Role assignments in unrelated or hidden courses are not exposed through this institute directory.
- The guardian relationship label for the `legalguardian` relationship type now has matching Arabic and English language keys. Previously, rendering a recorded legal-guardian relationship could request a missing language string.
- These changes are covered by repository syntax and language-key parity CI; they still require runtime page checks on Moodle 5.3.2.


## 0.5.31 registry pagination

The guardian relationship registry now loads at most 50 relationship rows per page and uses Moodle's paging bar. The total is counted separately, so a large registry no longer requires rendering every relationship in one request. Existing add/review/delete operations remain protected by Moodle session keys and the manager capability. Runtime pagination and action-retention checks are still required.
