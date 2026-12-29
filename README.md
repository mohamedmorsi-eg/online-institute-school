# Online Institute — Egyptian Curriculum Virtual School

A Moodle-based online school for Egyptian learners living abroad.

## Approved technical direction
- LMS core: Moodle
- Experience: custom Arabic-first RTL theme
- Live classes: BigBlueButton integration
- Development/demo: GitHub Codespaces + Docker
- Production: separately managed cloud/VPS (Codespaces is not production hosting)

## Repository boundary
This repository contains project-specific documentation, infrastructure scaffolding, and (as they are implemented) custom Moodle plugins and theme. Moodle core is maintained upstream and must not be copied into or patched directly in this repository.

## Planned structure
```
.
├── .devcontainer/
├── .github/workflows/
├── docs/
│   ├── decisions/
│   ├── ARCHITECTURE.md
│   ├── ROADMAP.md
│   └── SECURITY-PRIVACY.md
├── infra/dev/
├── moodle-local/onlineinstitute/
└── moodle-theme/onlineinstitute/
```

## Production readiness

Use [the production-readiness checklist](docs/GO-LIVE-CHECKLIST.md) as a release gate. It records the hosting, backup, security, privacy, academic, integration, and acceptance evidence required before real learner data or payments are introduced. The project is not production-ready while the documented runtime and acceptance checks remain open.

## Demo setup
1. Copy `.env.example` to `.env` and set local-only passwords.
2. Run `docker compose -f infra/dev/compose.yaml up -d`.
3. This starts MariaDB, Adminer, and Mailpit only; it does not install Moodle.
4. Follow [Development setup](docs/DEVELOPMENT.md) before installing the selected Moodle release.

Use synthetic test accounts only. Do not place real student data, payment details, production credentials, or private class recordings in Codespaces.

## First release scope
Administration, teachers, students, parent/guardian portal, academic structure, timetable, courses, live classes, recordings, assignments, assessments, reports, internal communication, and subscription workflows. Features will be released in tested stages; "full scope" does not mean bypassing security or acceptance testing.

## Grade cohort membership import

A preview-first CLI accepts a CSV with the exact header `cohort_idnumber,username`. It validates every row against existing system-level Online Institute cohorts and active local Moodle accounts before writing anything. Deleted, suspended, guest, no-login, and site-administrator accounts are rejected. Run without `--apply` to preview; pass `--apply` only after reviewing the result. It never creates users or cohorts, removes memberships, or changes course enrolments. See `moodle-local/onlineinstitute/cli/import_grade_cohort_members.php`.

## Cohort-to-course enrolment mapping

The `provision_cohort_course_enrolments.php` CLI accepts a CSV with the exact header `course_shortname,cohort_idnumber,role_shortname`. It validates all courses, locally managed system cohorts, roles, and course-level cohort-enrolment permissions before making changes. The default is a read-only preview. With `--apply`, it creates only missing Moodle cohort-enrolment instances through Moodle's cohort enrolment plugin API; that can enrol existing cohort members in the mapped courses. Existing instances are left unchanged. Review the mapping and preview output carefully before applying. See `moodle-local/onlineinstitute/cli/provision_cohort_course_enrolments.php`.

## Read-only grade cohort audit

Run `php local/onlineinstitute/cli/audit_grade_cohorts.php` to check the 14 expected Online Institute system-level grade cohorts. It reports missing cohorts, duplicate idnumbers, name mismatches, and cohorts managed by another component. The command is read-only and does not create cohorts or change memberships. The consolidated `bash scripts/audit-moodle-foundation.sh` wrapper includes this check.

## Read-only cohort enrolment audit

After deploying the plugin update, run `php local/onlineinstitute/cli/audit_cohort_course_enrolments.php` to review every Moodle cohort-enrolment instance, its course/cohort/role, enabled status, cohort member count, and active course-enrolment count. It flags missing cohorts/roles, non-system or externally managed cohorts, and disabled instances. The command is read-only and requires a site administrator. Counts are per instance, so the same user may appear in multiple totals. See `moodle-local/onlineinstitute/cli/audit_cohort_course_enrolments.php`.

## Individual learner/teacher course enrolment

The `enrol_users.php` CLI accepts a UTF-8 CSV with the exact header `course_shortname,username,role_shortname`. It only accepts active local Moodle accounts, excludes deleted/suspended/guest/no-login/site-administrator accounts, and permits only the Online Institute roles `oi_learner` and `oi_teacher`. Each course must already have an enabled manual enrolment instance and the configured permissions. Default mode validates and previews only; `--apply` adds enrolments through Moodle's manual enrolment plugin API. Existing enrolments through that manual instance are left unchanged. It never creates accounts or enrolment instances, changes existing enrolments, or unenrols users.

Example CSV:

```csv
course_shortname,username,role_shortname
KG1-AR,synthetic_learner_001,oi_learner
KG1-AR,synthetic_teacher_001,oi_teacher
```

Preview and apply only after checking the output:

```bash
php local/onlineinstitute/cli/enrol_users.php --file=/absolute/path/enrolments.csv
php local/onlineinstitute/cli/enrol_users.php --file=/absolute/path/enrolments.csv --apply
```

## Learner directory

The authenticated `learners.php` page provides a read-only, paginated directory of members in the institute-managed grade cohorts. Access requires the Online Institute learner-management capability plus Moodle cohort-view and user-profile-view capabilities. Managers select a grade cohort and can search by username, first/last name, or email. Site-administrator, guest, deleted, and no-login accounts are excluded. The page does not create accounts, change cohort membership, enrol users, or edit profiles. It is not a substitute for a dedicated learner onboarding workflow, and it must be runtime-tested with synthetic accounts before use.

## Teacher directory

The authenticated `teachers.php` page lists users assigned the `oi_teacher` role directly in existing course contexts. Managers select a course and can search by username, first/last name, or email. Results are paginated and read-only; the page does not assign roles, enrol users, create accounts, or edit profiles. It excludes site administrators, guest, deleted, and no-login accounts. Runtime permission and privacy testing with synthetic accounts is required before use.

## Course shell provisioning

The `provision_courses.php` CLI accepts a CSV with the exact header `category_idnumber,course_shortname,course_fullname,course_idnumber,summary`. It validates the complete file and previews missing courses by default. Only pass `--apply` after reviewing the preview. New courses use the Topics format and the six standard Arabic course sections. Existing courses are never changed or deleted. Full instructions are in `docs/IMPLEMENTATION-STATUS.md`.

## One-command read-only Moodle audits

After deploying the custom plugin files, run `bash scripts/audit-moodle-foundation.sh` from the repository root. It runs the academic-category, course-catalogue, and cohort-to-course enrolment audits inside the Moodle container. The command is read-only and stops if an audit reports a problem.

## Aggregate academic progress reports

The Online Institute plugin includes a capability-gated, read-only academic report at `/local/onlineinstitute/reports.php`. It summarises active enrolments and course completion for a selected institute grade cohort, without listing learner identities or individual results. Completion rates are only meaningful when Moodle course completion tracking is enabled. Runtime verification against synthetic Moodle data is still required.

## Guardian relationship registry

After deploying the plugin update, users with `local/onlineinstitute:manageguardians` and `moodle/user:viewdetails` can open `/local/onlineinstitute/guardian_relationships.php` from the account gateway. The page records guardian/learner links using existing local Moodle usernames, prevents duplicate pairs, and permits multiple guardians and learners per relationship network. New links remain pending until a manager separately marks them verified or rejected; reviewer and review time are recorded. This review marker does not grant portal access. It does not create accounts or grant guardians access to learner data. Verify identity, legal authority, and consent under institute policy before approving a relationship. The plugin Privacy API describes, exports, and deletes relationship data for either linked account.

Run `php local/onlineinstitute/cli/audit_guardian_relationships.php` for a read-only integrity check. It reports relationship IDs and issue codes without exposing names or changing data. The consolidated `bash scripts/audit-moodle-foundation.sh` wrapper includes this audit.

## Scoped guardian portal

Guardians with at least one verified relationship see a Guardian Portal item in Moodle navigation. The page uses the logged-in guardian account and only shows active linked learners, their visible courses connected through Online Institute grade cohorts, and a basic course-completion state. It does not show grades, submissions, messages, or unrelated courses. Relationship verification is a manual administrative marker, not legal proof or a stored consent record. Complete the institute's consent/authority process and runtime security tests before using real family data.

## Initial timetable management

The manager-only `/local/onlineinstitute/schedule.php` page creates one-off lesson events in Moodle's native course calendar. It supports a title, optional plain-text notes, date, start time, and duration from 15 to 240 minutes, and rejects overlapping institute lesson times in the same course. The page is limited to visible courses under institute categories with `OI-` category idnumbers. Course participants see calendar events according to Moodle's own course-calendar permissions. Managers can remove only the plugin's own lesson events. Recurring schedules, conflict detection, teacher/room allocation, and attendance are not implemented yet; runtime and timezone testing are pending.

Run `php local/onlineinstitute/cli/audit_timetable_events.php` for a read-only check of missing course references, out-of-scope courses, invalid event durations, and overlapping institute lesson events. The consolidated foundation audit wrapper includes this check.

## Attendance activity integration

The project uses the maintained upstream Moodle `mod_attendance` activity instead of duplicating attendance storage in the local plugin. The pinned Moodle 5.3-compatible stable release is `2026111201` (commit `77b6d766b86711f134c0f5aef9457c5c12bf430f`). Install its source into the local Moodle checkout with:

```bash
bash scripts/install-attendance-plugin.sh
```

The script refuses to overwrite an existing attendance plugin directory and verifies the pinned commit and plugin metadata. It does not run the Moodle upgrade. After it succeeds, run the Moodle CLI upgrade and cache purge using the commands in `docs/IMPLEMENTATION-STATUS.md`. The pinned activity is installed and upgraded in the development Moodle 5.3.2 instance. Its upstream PHPUnit suite passes 40 tests and 106 assertions (exit code 0); 49 PHPUnit deprecations remain for review. The Moodle schema and Online Institute integration audit pass. This is not yet acceptance of a real attendance activity workflow: review attendance statuses, teacher permissions, student self-marking, privacy, exports, and retention with synthetic accounts before real use.

Upstream: https://marketplace.moodle.com/plugins/mod_attendance

## BigBlueButton live classes

Moodle 5.3 includes the base BigBlueButton activity in core on new installs. It requires a separately hosted BigBlueButton service and administrator-configured server URL/shared secret; Moodle/Codespaces does not itself provide a BBB server. The optional BN Experience extension 1.3.1 is stable for Moodle 5.3 and is pinned to commit `1c35d28a66476e228d51811d345027e9e251f1f7`.

Install the extension source with:

```bash
bash scripts/install-bbb-experience.sh
```

The script will not overwrite an existing extension and validates the pinned source metadata. Then run Moodle CLI upgrade and cache purge inside the Moodle container and enable BNX under Site administration > Plugins > BigBlueButton > Manage BigBlueButton extension plugins. Configure the server URL and shared secret separately in Moodle; never commit the shared secret.

The extension is not yet confirmed installed or runtime-tested in the development Moodle instance, and no live BBB server credentials have been configured. The installer detects Moodle 5.3's `public/` webroot and refuses to overwrite an unexpected extension directory. A separately reachable BBB service is required for real media; Codespaces TCP forwarding is not a substitute for the UDP media paths. Follow [the live-classroom acceptance plan](docs/LIVE-CLASS-ACCEPTANCE.md) and [implementation status](docs/IMPLEMENTATION-STATUS.md).

Official references: https://docs.moodle.org/503/en/BigBlueButtonBN and https://marketplace.moodle.com/plugins/bbbext_bnx

## Learner self-service portal

Enrolled learners with the `oi_learner` course role see a Learner Portal navigation item only when they have an active enrolment in a visible course whose category idnumber begins with `OI-`. The page uses the same institute-category scope, shows whether course completion tracking is disabled/in progress/completed, and links to each course. It does not expose grades or other learners' information. This is a read-only starter portal and requires runtime permission testing with synthetic accounts before use.


## Teacher self-service portal

Teachers actively enrolled with the `oi_teacher` role in visible institute courses see a Teacher Portal navigation item. The page lists only those courses and up to 50 upcoming visible one-off lesson events created by the institute scheduler in those courses. It does not expose learner records, grades, or submissions. This is a read-only starter page; runtime SQL, role, calendar visibility, and navigation checks with synthetic teacher accounts are still required.


Learners now also see up to 50 upcoming visible one-off institute lesson events from their currently enrolled institute courses in the Learner Portal. For privacy, the list currently includes course-wide events only (`groupid = 0`); group-specific lessons are intentionally omitted until group-membership-aware filtering is implemented. The list does not expose other course participants. Runtime visibility and timezone checks remain pending.


## Attendance integration preflight audit (read-only)

After installing the pinned Attendance source and running Moodle's upgrade, run:

```bash
php local/onlineinstitute/cli/audit_attendance_integration.php
```

The audit checks that `mod/attendance` exists, its source metadata matches the reviewed version `2026111201`, the database plugin version matches the source version, and the Attendance activity module is enabled. It is intentionally separate from the general foundation audit because Attendance is an optional external integration. The command is read-only and does not install, upgrade, enable, or configure the activity. A non-zero exit indicates a missing or mismatched prerequisite that needs administrator review.


## Academic report scope

The aggregate academic report is restricted to courses in institute-managed categories whose idnumber begins with `OI-`. External or unrelated courses linked to a cohort are excluded. Validate this behaviour in staging with synthetic data before operational use.


The academic progress report additionally excludes deleted, suspended, guest, and `nologin` Moodle accounts from its active-enrolment and completion totals. This is a read-only reporting filter; Moodle runtime verification with synthetic records is still required.


Academic progress totals exclude site-administrator accounts as well as deleted, suspended, guest, and `nologin` accounts. The query uses Moodle's administrator list at runtime; validate with synthetic staging records before relying on the totals.


Academic reports now show eligible active learner cohort size separately from active course enrolments, so grade membership is not confused with course participation. The cohort count excludes deleted, suspended, guest, `nologin`, and site-administrator accounts; runtime verification remains pending.


## Run Online Institute PHPUnit tests

Configure the isolated PHPUnit prefix and dataroot in the local Moodle `config.php` as described in [Development setup](docs/DEVELOPMENT.md), deploy the latest plugin files, then run:

```bash
bash scripts/run-onlineinstitute-phpunit.sh
```

The runner verifies that PHPUnit uses a separate table prefix and data directory before initializing the test database and running the plugin privacy tests. Never point PHPUnit at production data.
