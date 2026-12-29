# Implementation status

The Online Institute Moodle local plugin and theme are under active development. Repository code and automated checks do not by themselves establish that every feature is deployed, configured, or operational in Moodle.

## Current verification boundary

- The development branch head at this status refresh is `5708d8eae897fd8eda7abae1782297b669df846b`.
- GitHub Actions runs [52510914536](https://github.com/mohamedmorsi-eg/online-institute-school/actions/runs/52510914536) (push) and [52510918238](https://github.com/mohamedmorsi-eg/online-institute-school/actions/runs/52510918238) (pull request) completed successfully for that exact commit. Its `lint` job passed PHP syntax, tooling syntax, XMLDB XML, shell syntax, and Arabic/English language-key parity checks.
- The current development plugin release is `0.5.32` (version code `2026122926`).
- The five Online Institute privacy provider PHPUnit tests were executed on the Moodle 5.3.2 development instance on 2026-12-29: 5 tests passed, 15 assertions, 0 errors, 0 failures. PHPUnit 11 reported deprecated DocBlock metadata; the test class has since been migrated to PHPUnit attributes, and the suite must be rerun to confirm the notice is gone.
- Runtime testing of the remaining pages/SQL, synthetic-account permission tests, complete learner/teacher/guardian journeys, and production deployment remain outstanding.
- The theme has not been selected as the site theme; it requires visual review first.
- Attendance is now installed and upgraded in the development Moodle database (plugin version `2026111201`); its 40-test upstream PHPUnit suite passes, with 49 PHPUnit deprecations. Attendance permissions, privacy behaviour, and real activity workflows still require dedicated runtime acceptance tests. BigBlueButton still requires installation/configuration and end-to-end testing.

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

- Attendance uses the pinned upstream `mod_attendance` integration. Source installation and Moodle database upgrade are complete in the development instance; the plugin schema check and integration audit pass. Its 40-test upstream PHPUnit suite passes (106 assertions, 49 deprecations). Permissions, privacy, and activity workflow acceptance remain pending.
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

The Attendance plugin source is installed under Moodle's public web root and its database upgrade completed successfully on 2026-12-29. The schema check reports `Database structure is ok`; the Online Institute Attendance integration audit reports matching source/expected/database version `2026111201`, visibility enabled, and zero issues. The upstream PHPUnit suite passes 40 tests and 106 assertions with 49 deprecations. This does not yet establish that a real attendance activity has been created or that teacher/learner permissions, privacy, exports, and complete attendance workflows have passed acceptance testing.

The PHPUnit privacy test class metadata has been migrated from DocBlock annotations to PHPUnit 11 attributes to address the observed deprecation. A clean rerun is pending.


## Attendance development installation and test update (2026-12-29)

The pinned upstream Attendance activity was installed into the Moodle 5.3.2 development instance and its Moodle database upgrade completed successfully. The pre-upgrade database backup was verified before the upgrade. Post-upgrade checks confirmed the Moodle database schema is valid and the Online Institute integration audit found matching plugin source, expected, and database versions (`2026111201`), the activity module visible, and zero integration issues. The complete upstream Attendance PHPUnit suite ran on PHP 8.3.38 / PHPUnit 11.5.56: 40 tests, 106 assertions, exit code 0, no test failures or errors, and 49 PHPUnit deprecations. The deprecations are technical debt to review; they do not represent failed assertions. No attendance activity instance or real learner/teacher test accounts were created. Permission, privacy, teacher/learner workflow, export, and retention acceptance testing remain open. The earlier preflight statement that Attendance source was absent is superseded by this update.

The Codespaces disk diagnostic reported a 32 GB overlay with 6.5 GB used (22%) and 24 GB available; the workspace occupied 856 MB, Docker images 3.492 GB, and local volumes 341.9 MB. This is a point-in-time environment measurement, not a statement about GitHub plan quotas or monthly Codespaces usage.


## Teacher directory and guardian label hardening (0.5.30)

The teacher directory course selector is now restricted to visible courses whose direct category idnumber begins with `OI-`, so assignments in unrelated or hidden courses are not exposed through the institute teacher directory. The guardian relationship registry now provides both Arabic and English language keys for the `legalguardian` relationship value, matching the key generated by the renderer. These changes require Moodle runtime page verification; repository CI checks syntax and language-key parity only.


## Guardian registry pagination (0.5.31)

The manager-only guardian relationship registry now paginates its listing at 50 rows per page, using a separate count query and Moodle paging bar. This limits per-request row retrieval for larger registries. Add, verify, reject, and delete actions continue to require the existing manager capability and Moodle session key. Verify pagination boundaries and that actions preserve the selected page in Moodle runtime tests.

## Live classroom integration hardening (2026-12-29)

The BN Experience installer was corrected to detect Moodle 5.3's `public/` webroot and install under the configured webroot's `mod/bigbluebuttonbn/extension/bnx` directory. It still pins the reviewed extension commit and refuses to overwrite an unexpected existing directory. This change fixes source deployment path detection only; it does not install/configure a BBB server.

A dedicated `docs/LIVE-CLASS-ACCEPTANCE.md` now defines the live-class architecture, temporary-server requirements, security boundaries, migration plan, and teacher/learner acceptance matrix. The first release gate requires a real teacher and learner browser session with two-way audio, camera, presentation/whiteboard, screen sharing, role enforcement, and reconnection. Recording, concurrency, privacy, and outage tests are additional pilot gates.

The branch does not yet have evidence of a configured external BBB endpoint or a successful live-media session. Codespaces is suitable for Moodle development but its documented port forwarding is TCP-only; BBB's current firewall guidance includes UDP media and TURN paths. A separately reachable BBB service is therefore required for live-media acceptance. Do not treat a green repository CI run or Moodle's server-connection check as proof that classroom media works.

## Role-aware live classroom portal (2026-12-29)

Release 0.5.32 adds a shared Moodle course-module based live-class listing to the teacher and learner portals. It enumerates only BigBlueButton activities that Moodle marks user-visible for the current user and links through Moodle's native course-module URL. This deliberately delegates enrolment, availability restrictions, hidden activity handling, and activity-level access checks to Moodle core instead of building a parallel join endpoint.

The portal does not create BBB meetings or activities, configure a BBB server, or establish media connectivity. A teacher must first add the Moodle BigBlueButton activity to the intended course, and the site administrator must configure a reachable BBB server URL and shared secret. A live browser session with synthetic teacher and learner accounts remains mandatory before acceptance.


## Live-class workflow boundary clarification (0.5.32)

The teacher portal currently lists the teacher's institute courses and any BigBlueButton activities Moodle marks visible to that teacher. The learner portal similarly lists only activities visible to the learner. The timetable management page remains a manager-capability workflow that creates ordinary Moodle calendar lesson events; it does not create a BigBlueButton activity, associate an event with a meeting, or grant teachers permission to manage the institute timetable. Consequently, a scheduled calendar event is not yet a joinable live class. Until a dedicated teacher-authorized workflow is implemented and runtime-tested, an authorized teacher must add the BigBlueButton activity through Moodle's course activity interface, and the site administrator must configure the external BBB endpoint and secret. This distinction prevents the timetable from being represented as a functioning classroom when it is not.

The latest CI evidence is repository-level only. It does not prove that the local Codespace has pulled release 0.5.32, that the BNX extension is installed, or that a BBB server is configured. The end-to-end acceptance matrix in `docs/LIVE-CLASS-ACCEPTANCE.md` remains the release gate.


## Isolated live-class fixture automation (2026-12-29)

Release 0.5.33 adds `cli/provision_live_class_test.php`, a preview-first Moodle CLI command for the approved synthetic live-class fixture. It targets only the dedicated category `OI-TEST-LIVE-CLASS`, course `OI-LIVE-CLASS-TEST`, and explicitly marked accounts `oi_live_teacher` / `oi_live_student`. It validates the existing `oi_teacher` and `oi_learner` role archetypes without changing role definitions or capabilities, and uses Moodle's manual enrolment API for the isolated course.

The command defaults to read-only preview; record creation requires `--apply`. Existing username/idnumber collisions, unexpected course/category details, unrelated course enrolments, and missing private credentials cause a hard stop rather than overwrite. Generated passwords are stored outside the repository in Moodle's dataroot with mode 0600 and are never printed. The script does not create a BigBlueButton activity, configure a BBB endpoint, or claim media acceptance.

Repository source has been committed, but the script has not yet been executed in the Moodle container. PHP lint/CI and the preview/apply runtime results must be checked before treating the fixture as provisioned. The live-room activity and external BBB server configuration remain separate steps.


## Zero-cost BigBlueButton pilot option verified (2026-12-29)

The Moodle 5.3 BigBlueButton setup guide links directly to the Blindside Networks registration portal for free credentials. The portal currently lists its Free tier at $0, one concurrent session, five users per session, and a 30-minute session limit; it does not list recordings and restricts webcam visibility to the moderator. This is suitable only for a small proof-of-function, not the intended full-class production service. Reconfirm the limits at signup because provider terms can change. The project owner must complete provider registration and enter the URL/shared secret privately in Moodle; neither value belongs in Git or chat.

Sources: https://docs.moodle.org/503/en/BigBlueButton and https://registration-portal.blindsidenetworks.com/tiers
