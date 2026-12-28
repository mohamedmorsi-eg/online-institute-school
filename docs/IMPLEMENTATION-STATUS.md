# Implementation status

The Online Institute Moodle local plugin and theme are under active development. Repository code and automated checks do not by themselves establish that every feature is deployed, configured, or operational in Moodle.

## Current verification boundary

- The development branch head at this status refresh is `21a5ce84223b950816aae5edf51ee4adc5cbaf37`.
- GitHub Actions run [52409739257](https://github.com/mohamedmorsi-eg/online-institute-school/actions/runs/52409739257) completed successfully for that exact commit. Its `lint` job passed PHP syntax, tooling syntax, XMLDB XML, shell syntax, and Arabic/English language-key parity checks.
- The current development plugin release is `0.5.29` (version code `2026122923`).
- The five Online Institute privacy provider PHPUnit tests were executed on the Moodle 5.3.2 development instance on 2026-12-29: 5 tests passed, 15 assertions, 0 errors, 0 failures. PHPUnit 11 reported deprecated DocBlock metadata; the test class has since been migrated to PHPUnit attributes, and the suite must be rerun to confirm the notice is gone.
- Runtime testing of the remaining pages/SQL, synthetic-account permission tests, complete learner/teacher/guardian journeys, and production deployment remain outstanding.
- The theme has not been selected as the site theme; it requires visual review first.
- Attendance and BigBlueButton integrations still require installation/configuration and end-to-end testing.

## Development Moodle state verified on 2026-12-29

The following state was confirmed from commands run against the development Moodle instance:

- Academic structure: 18 categories audited with zero reported issues.
- Grade cohorts: all 14 expected Online Institute cohorts exist; the cohort audit reported zero missing cohorts and zero issues.
- Role templates: `oi_learner` and `oi_teacher` were provisioned. No users were assigned to either role by the provisioning command. Their inherited archetypes are `student` and `editingteacher`; the teacher archetype is broad and still requires a reviewed capability matrix and least-privilege runtime tests.
- Course catalogue: one course shell exists in the KG1 category: `KG1-AR` (Arabic, KG1). The remaining grade categories do not yet have approved course catalogues.
- Cohort enrolment: one enabled Moodle cohort-enrolment instance (instance ID `4`) connects `OI-COHORT-KG1` to `KG1-AR` using role `oi_learner`. The read-only audit reported zero cohort members and zero active course enrolments for this instance.
- Guardian relationships and timetable events: the audits reported zero records and zero integrity issues at the time of the audit.

These are development-instance observations, not production acceptance evidence. The cohort enrolment instance is ready to synchronize future members; no learner accounts or cohort memberships were created by this mapping operation.

## Guardian portal course-scope hardening (0.5.24)

The guardian portal requires both an institute-managed grade cohort idnumber (`OI-COHORT-`) and an institute-managed course category idnumber (`OI-`) before showing a learner's active course and completion state. This closes a scope gap where an institute cohort enrolment could otherwise expose a course outside the institute's category scope. The change is read-only and does not modify enrolments or course records. Run Moodle runtime tests with synthetic guardian, learner, cohort, and both in-scope/out-of-scope courses before using real family data.

## Academic report cohort-size context (0.5.23)

The selected grade report displays a separate aggregate count of eligible active learner accounts in the grade cohort, independent of course enrolment. It excludes deleted, suspended, guest, `nologin`, and site-administrator accounts. This helps distinguish grade-cohort membership from course enrolment totals; it does not expose learner identities or change records. Validate counts with synthetic Moodle data.

## Academic report administrator exclusion (0.5.22)

The aggregate academic report excludes site-administrator accounts from learner enrolment and completion totals, using Moodle's current administrator list. It also excludes deleted, suspended, guest, and `nologin` accounts. The report remains read-only. Validate SQL and counts in Moodle 5.3.2 with synthetic data.

## Academic report active-account filtering (0.5.21)

The aggregate academic report counts only active enrolments belonging to non-deleted, non-suspended Moodle accounts. Guest and `nologin` accounts are excluded from enrolment and completion totals.

## Academic report course scope (0.5.20)

The aggregate academic report includes only courses whose direct category idnumber begins with `OI-`. Cohort enrolment mappings outside the institute-managed category scope are omitted.

## Features requiring runtime verification

The repository includes Moodle plugin pages and CLI tools for academic structure, course shells, cohorts, enrolments, learner and teacher directories, guardian relationships and portal, timetable events, and aggregate reports. Treat these as implementation candidates until each is deployed to the development Moodle instance and tested with synthetic data and least-privilege accounts.

The one-off timetable is not a recurring timetable and does not yet provide teacher/room conflict detection or meeting assignment. The account gateway uses Moodle core workflows for bulk account upload; it is not a custom account lifecycle system. The guardian relationship registry records administrative review state but is not legal proof of guardianship or consent.

## External integrations

- Attendance uses the pinned upstream `mod_attendance` integration. Installation, upgrade, permissions, privacy, and attendance workflow testing remain pending.
- BigBlueButton uses Moodle's core activity and an optional BNX extension. A valid external server URL and secret are required; Codespaces does not host the meeting service. Installation/configuration and teacher/learner end-to-end testing remain pending.

## Release gate

Do not use real learner or guardian data and do not launch publicly until Moodle runtime tests, role and privacy checks, backup/restore verification, external service configuration, operational procedures, and the go-live checklist have been completed.

## Guardian relationship privacy deletion hardening (0.5.25)

The privacy provider now distinguishes relationship parties from audit actors. Deleting a guardian or learner removes relationship rows involving that person; deleting a staff member who only created or verified a relationship anonymises the corresponding actor reference and preserves the guardian-to-learner relationship. PHPUnit regression tests cover creator anonymisation, verifier anonymisation, and guardian-party deletion. These tests subsequently passed on the running Moodle 5.3.2 development environment (5 tests and 15 assertions across the complete privacy test class; see the current verification boundary).


## Timetable input validation correction (0.5.26)

The lesson scheduling form now uses valid PHP regular expressions for the ISO date (`YYYY-MM-DD`) and 24-hour time (`HH:MM`) inputs. The previous patterns were over-escaped and could reject correctly formatted values. Repository CI syntax checks do not exercise the form against Moodle; submit, timezone, overlap, and deletion behaviour still require runtime verification.


## Bulk privacy deletion regression coverage (0.5.27)

A fourth PHPUnit regression test exercises Moodle's approved-user-list deletion path with three approved users in one batch: a guardian party, a relationship creator, and a verifier. It asserts that the relationship involving the guardian is deleted, while an unrelated family relationship is retained and both audit-actor references are anonymised. The privacy PHPUnit suite has now been run successfully on Moodle 5.3.2; the latest result is recorded in the current verification boundary.


## Moodle PHPUnit execution path (0.5.28)

The privacy test class now follows Moodle's test discovery convention: the `provider_test.php` filename has a matching `provider_test` class in the `local_onlineinstitute\\privacy` namespace. A repository script now validates that Moodle has a separate PHPUnit table prefix and dataroot, initializes the isolated test environment, and runs the plugin privacy test file. This provides a repeatable runtime test command; the tests are not claimed as passed until that command has actually completed in the user's Moodle container.


## Learner-party privacy regression coverage (0.5.29)

The privacy provider test suite now checks deletion of both relationship parties independently: deleting a guardian or deleting a learner removes the corresponding relationship. This complements the creator/verifier anonymisation tests and the bulk approved-user-list test. Runtime execution completed successfully on the Moodle development container: 5 tests, 15 assertions, 0 errors, 0 failures, and 1 PHPUnit deprecation notice.


## Latest read-only foundation audit (2026-12-29)

The development Moodle audits reported 14/14 expected grade categories, 14/14 grade cohorts, one enabled cohort-to-course enrolment mapping for KG1 Arabic, and zero integrity issues in the academic structure, cohort mapping, guardian relationship, and timetable checks. The catalogue currently contains only one course shell (KG1 Arabic); the other 13 grade categories are empty. The KG1 cohort currently has zero members and zero active course enrolments. Guardian relationship and timetable event tables currently contain zero records. These are development-environment observations, not evidence of complete academic operations.

The Attendance preflight reports that the plugin source is absent from `mod/attendance`. A pinned installer script exists, but Attendance has not been installed or upgraded in Moodle. Do not enable it until its upstream release, permissions, privacy, and workflow are reviewed and tested.

The PHPUnit privacy test class metadata has been migrated from DocBlock annotations to PHPUnit 11 attributes to address the observed deprecation. A clean rerun is pending.
