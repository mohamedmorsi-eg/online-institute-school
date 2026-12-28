# Online Institute implementation status

Last updated: 2026-12-29

## Confirmed in the current development instance

- Moodle 5.3.2 installed and admin login works.
- Arabic language pack installed and the site interface is switched to Arabic.
- Site name and description configured.
- Main academic categories created manually: foundation (KG1/KG2), primary, preparatory, and secondary.
- Grade subcategories created manually.
- A first Arabic KG1 course exists with six sections: introduction/objectives, curriculum, lessons, videos/resources, assignments/practice, and tests/assessment.
- On 2026-12-29, the user ran `scripts/apply-moodle-customizations.sh` successfully in Codespaces. The script copied the plugin/theme files, Moodle 5.3.2 reported no pending upgrade, and cache purge completed. The new theme remains installed but not selected. This is user-reported deployment evidence; plugin pages and CLI workflows have not yet been runtime-tested.
- The successful deployment above predates the latest course-provisioning, audit, dashboard-label, and bulk-upload changes added to the development branch. Those newer files still need to be redeployed together before the final runtime test pass.

These are user-reported state; repository automation has not independently inspected the live Moodle database.

## Added in the automation branch

- local_onlineinstitute foundation plugin with Arabic/English strings, management capabilities, academic-year/current-term settings, optional support contact settings, and Moodle Privacy API metadata/export/deletion support for guardian relationship records.
- theme_onlineinstitute starter theme inheriting from Boost, with initial responsive styling. Final branding, RTL and accessibility review remain pending.
- Deployment scripts to copy custom code into Moodle, run the Moodle upgrade CLI, and purge caches.
- Read-only academic category audit and repeatable category reconciliation commands.
- Authenticated management dashboard with aggregate counts for non-deleted accounts, courses, course categories, and cohorts, plus links to Moodle's native user, course, cohort, and role administration pages. The counts are read-only and do not expose individual user records.
- Read-only, paginated learner directory for institute-managed grade cohorts, with grade selection and username/name/email search; requires dedicated institute and Moodle viewing capabilities and does not modify accounts or memberships.
- Read-only, paginated teacher directory based on direct course-context assignments of the `oi_teacher` role, with course selection and username/name/email search; it does not modify roles, enrolments, or accounts.
- Repeatable provision_roles.php command defining course-level learner and teacher role templates using Moodle's student and editingteacher archetypes. It does not assign users, enrol anyone, or overwrite existing roles.
- Repeatable provision_grade_cohorts.php command defining one system cohort for each of the 14 grades. It creates missing cohorts only, stops on ambiguous conflicts, and does not add members or configure enrolment.
- Preview-first CSV import of grade cohort memberships. It validates the full file before adding users to existing locally managed system cohorts, excludes deleted/suspended/guest/no-login/site-administrator accounts, and never removes memberships or configures course enrolment.
- Preview-first cohort-to-course mapping CLI. It validates all rows and creates only missing Moodle cohort-enrolment instances through the enrolment plugin API when explicitly run with `--apply`.
- Read-only cohort enrolment audit CLI reporting course/cohort/role mappings, instance status, cohort member counts, active course-enrolment counts, and missing or non-local references. It does not modify Moodle records.
- Preview-first individual enrolment CLI for existing local learner/teacher accounts, using the Moodle manual enrolment plugin API and only the Online Institute learner/teacher roles. It requires an existing enabled manual enrolment instance and an explicit `--apply` flag.
- Preview-first course-shell provisioning CLI. It resolves existing categories by stable idnumber, validates the complete CSV before writes, creates missing six-section Topics courses only with `--apply`, and leaves existing courses untouched.
- Read-only academic progress report page. It aggregates active enrolments and completed-course counts for a selected institute grade cohort, only shows courses linked through cohort enrolment, and is gated by `local/onlineinstitute:viewacademicreports`. It does not expose learner names or individual records.
- Learner self-service portal at `/local/onlineinstitute/learner_portal.php`. It lists only visible courses where the logged-in account has an active enrolment and the `oi_learner` course role, with course completion state and a course link. It does not expose grades or other learners' data.
- Manager-only timetable management page using Moodle Calendar course events for institute-managed courses, with date/time validation, same-course lesson overlap prevention, and a read-only event integrity audit.
- Initial guardian-to-learner relationship registry with a dedicated database table, manager-only add/list/delete page, local-account eligibility checks, duplicate prevention, and Moodle Privacy API metadata/export/deletion support for both linked users and the creating administrator.

## Not yet implemented or verified

- The category audit, category reconciliation, role provisioning, grade cohort provisioning, cohort membership import, and cohort-to-course mapping commands have not been run against the live development database.
- The new read-only cohort enrolment audit has passed repository syntax/CI checks but still needs to be run against the development Moodle database.
- The individual learner/teacher enrolment CLI has passed repository PHP syntax checks; it still needs runtime testing with synthetic accounts in the development Moodle database.
- Dedicated account creation and management workflows for learners and teachers; the learner portal and directories are read-only, and account creation still uses Moodle core tools.
- Full consent-evidence capture and legal-authority workflow remain unimplemented. A scoped guardian portal now exists for learners with administratively verified relationships; it shows cohort-linked courses and completion status only, not grades, messages, or submissions. Relationship runtime, privacy export/deletion, and permission tests remain pending.
- A reviewed role-capability matrix and end-to-end enrolment acceptance tests.
- Attendance runtime integration and setup, recurring weekly timetable automation, academic-year/term automation, and messaging. A pinned installer script is provided for the upstream Attendance activity plugin release supporting Moodle 5.3, but it has not been run or installed in the development Moodle instance. The timetable module currently creates one-off course calendar events; it does not yet generate recurring lesson series or capture attendance. The new academic report is an initial aggregate enrolment/completion summary, not a full assessment or gradebook report.
- BigBlueButton server credentials/configuration, BN Experience installation/activation (installer provided), recording retention/access controls, and end-to-end session testing.
- Payment provider integration.
- Final custom visual design and RTL/mobile accessibility QA.
- Production hosting, backups, monitoring, load/security testing, and legal/privacy review.

## Safety and deployment boundary

- Do not delete or recreate the existing Moodle database or Docker volumes.
- Do not use real student data, real payment credentials, or production BBB credentials in Codespaces.
- The deployment script does not select the new theme automatically; theme selection remains a deliberate admin action after visual review.
- A successful CLI upgrade or syntax check does not mean the full school platform is complete.
- Codespaces is a development environment, not production hosting.

## Read-only academic structure audit

Run this first after deploying the plugin. It reports missing/duplicate categories without changing records:

```bash
php local/onlineinstitute/cli/audit_academic_structure.php
```

## Academic category reconciliation

Review the audit output and exact category names before running:

```bash
php local/onlineinstitute/cli/provision_academic_structure.php
```

The script matches exact Arabic name and parent, adds stable idnumbers, and creates missing categories. It does not delete categories or modify courses.

## Learner and teacher role templates

After deployment, provision the role definitions:

```bash
php local/onlineinstitute/cli/provision_roles.php
```

The command creates only missing role definitions and leaves existing permissions unchanged. Review roles in Moodle before assigning them to users in course contexts.

## Account administration gateway

An initial authenticated `accounts.php` gateway was added. It displays learner, teacher, and guardian sections according to the corresponding Online Institute system capabilities and shows Moodle core account creation/listing/cohort tools only when the current user has the matching Moodle capabilities. This is navigation to native Moodle tools, not a custom account workflow. It still requires runtime permission testing in the development Moodle instance.

## Grade cohort provisioning

After reviewing the existing system cohorts, run:

```bash
php local/onlineinstitute/cli/provision_grade_cohorts.php
```

The command creates 14 grade-level system cohorts with stable idnumbers. It is safe to rerun, leaves matching existing cohorts untouched, and stops rather than duplicating a same-name cohort with an unexpected idnumber. It does not assign students or teachers to cohorts and does not link cohorts to courses.

## Grade cohort membership import (preview-first)

The `import_grade_cohort_members.php` CLI accepts a UTF-8 CSV with the exact header `cohort_idnumber,username`. It only accepts existing system-level cohorts and active local Moodle accounts, rejects unknown/external cohorts and malformed or duplicate rows, and validates the full input before any write. The default is a read-only preview; `--apply` is required to add memberships. Existing memberships are left unchanged. The command never creates accounts/cohorts, removes memberships, or configures course enrolment. It has repository syntax/CI coverage only until run and reviewed in the development Moodle instance.

Example CSV:

```csv
cohort_idnumber,username
OI-COHORT-KG1,synthetic_learner_001
OI-COHORT-PRI-01,synthetic_learner_002
```

Preview and then apply only after checking the counts:

```bash
php local/onlineinstitute/cli/import_grade_cohort_members.php --file=/absolute/path/members.csv
php local/onlineinstitute/cli/import_grade_cohort_members.php --file=/absolute/path/members.csv --apply
```

## Cohort-to-course enrolment mapping (preview-first)

The `provision_cohort_course_enrolments.php` CLI accepts a CSV with the exact header `course_shortname,cohort_idnumber,role_shortname`, resolves existing non-site courses, system-level locally managed cohorts, and roles, and checks course-level cohort-enrolment configuration capabilities. Default mode is read-only preview; `--apply` creates only missing cohort enrolment instances through Moodle's enrolment plugin API. Creating an instance may enrol current cohort members. Existing instances are not updated or deleted. This has repository syntax/CI coverage only until runtime-tested in the development Moodle instance.

Example mapping:

```csv
course_shortname,cohort_idnumber,role_shortname
KG1-AR,OI-COHORT-KG1,oi_learner
```

Preview first, then apply only after reviewing every proposed mapping:

```bash
php local/onlineinstitute/cli/provision_cohort_course_enrolments.php --file=/absolute/path/course-cohorts.csv
php local/onlineinstitute/cli/provision_cohort_course_enrolments.php --file=/absolute/path/course-cohorts.csv --apply
```

## Individual learner/teacher enrolment (preview-first)

The `enrol_users.php` CLI accepts a UTF-8 CSV with the exact header `course_shortname,username,role_shortname`. It permits only `oi_learner` and `oi_teacher`, rejects inactive, deleted, guest, no-login, non-local, and site-administrator accounts, and requires an existing enabled manual enrolment instance plus course enrolment permissions. The default is a read-only preview; `--apply` is required to add users through Moodle's manual enrolment plugin API. Existing enrolments on that instance are unchanged. It never creates accounts or enrolment instances, changes existing enrolments, or unenrols users.

Example:

```csv
course_shortname,username,role_shortname
KG1-AR,synthetic_learner_001,oi_learner
KG1-AR,synthetic_teacher_001,oi_teacher
```

Preview and then apply only after reviewing the output:

```bash
php local/onlineinstitute/cli/enrol_users.php --file=/absolute/path/enrolments.csv
php local/onlineinstitute/cli/enrol_users.php --file=/absolute/path/enrolments.csv --apply
```

## Cohort enrolment audit (read-only)

After deploying the plugin update, run:

```bash
php local/onlineinstitute/cli/audit_cohort_course_enrolments.php
```

The command reports each cohort enrolment instance with its course, cohort, role, enabled/disabled state, current cohort membership count, and active user-enrolment count. It flags missing cohort or role references, non-system/external cohorts, and disabled instances. It is strictly read-only and requires site configuration capability. Counts are per instance and may include the same user more than once. Repository CI validates syntax and localization parity only; this does not replace runtime testing against the development Moodle database.

## Learner directory (read-only)

The `learners.php` page lists members of existing system-level cohorts whose idnumbers begin with `OI-COHORT-`. It requires `local/onlineinstitute:managelearners`, `moodle/cohort:view`, and `moodle/user:viewdetails`. Select a grade cohort to view its members; search supports username, first name, last name, and email. Results are paginated. Site-administrator, guest, deleted, and no-login accounts are excluded. The page is read-only and does not create accounts, edit profiles, change cohort membership, or enrol users. Runtime permission and privacy checks with synthetic accounts are still required.

## Teacher directory (read-only)

The `teachers.php` page lists users directly assigned the `oi_teacher` role in course contexts. It requires `local/onlineinstitute:manageteachers` and `moodle/user:viewdetails`. Select a course to view its assigned teachers; search supports username, first name, last name, and email. Results are paginated. Site-administrator, guest, deleted, and no-login accounts are excluded. It does not assign roles, enrol users, create accounts, or edit profiles. Runtime permission and privacy testing with synthetic accounts remains required.

## Course shell provisioning (preview-first)

The `provision_courses.php` CLI accepts a UTF-8 CSV with the exact header:

```csv
category_idnumber,course_shortname,course_fullname,course_idnumber,summary
OI-KG1,KG1-MATH,الرياضيات – KG1,OI-COURSE-KG1-MATH,مقرر الرياضيات للصف KG1
```

Use the stable grade category idnumbers established by `provision_academic_structure.php` (for example `OI-KG1`, `OI-PRI-01`, `OI-PREP-01`, and `OI-SEC-01`). The example row is illustrative; confirm the subject/course naming and idnumber before using it. The summary may be empty. New courses use the Topics format with six sections and are created visible. The six sections are named with the standard Arabic structure: التعريف بالمادة وأهدافها، المنهج الدراسي، الدروس التعليمية، الفيديوهات والمواد المرفقة، الواجبات والتدريبات، والاختبارات والتقييمات.

The default mode is read-only preview. It validates every row, category, permission, course shortname, and optional course idnumber before creating anything. Existing courses with matching shortname/category/fullname/idnumber are reported unchanged; conflicting shortnames or duplicate identifiers stop the entire batch. Apply only after reviewing the preview:

```bash
php local/onlineinstitute/cli/provision_courses.php --file=/absolute/path/courses.csv
php local/onlineinstitute/cli/provision_courses.php --file=/absolute/path/courses.csv --apply
```

This command creates course shells only. It does not create users, assign roles, enrol learners, add learning materials, or modify/delete existing courses. Repository syntax checks do not replace runtime testing in the development Moodle instance.

## Course catalogue audit (read-only)

After deploying the latest plugin files, run:

```bash
php local/onlineinstitute/cli/audit_course_catalog.php
```

The command checks for the 14 expected grade-category idnumbers and lists each category's existing courses, including shortname, fullname, idnumber, format, and visibility. It flags missing or duplicate grade categories and empty grade categories for review. It is strictly read-only: it does not create courses, change course settings, enrol users, or modify content.

## One-command read-only foundation audit

After deploying the latest plugin and theme files, run from the repository root:

```bash
bash scripts/audit-moodle-foundation.sh
```

The wrapper runs the academic-category, course-catalogue, and cohort-to-course enrolment audits inside the Moodle container. All three are read-only. A non-zero result stops the wrapper and identifies the audit that needs attention. It does not provision missing records or modify the database.

## Bulk account creation through Moodle core

The account gateway now displays Moodle's native bulk user upload page only when the current user has the system-level `moodle/site:uploadusers` capability. Moodle's built-in upload workflow supports CSV-based user creation and optional course/cohort enrolment fields. Review Moodle's preview carefully and use the default add-new-only behaviour unless a separately reviewed update policy is required. This is an integration with Moodle core, not a custom account-creation workflow. Do not upload real learner records until privacy, access, and account recovery processes are approved.

## Academic progress report (aggregate, read-only)

The management dashboard displays an academic reports link only to users with `local/onlineinstitute:viewacademicreports`. Open `/local/onlineinstitute/reports.php`, choose one of the institute's system-level grade cohorts, and review its cohort-linked courses, active enrolments, completed learners, and completion rate where course completion tracking is enabled.

The report reads Moodle's cohort enrolment, user enrolment, and course completion records. It displays aggregate counts only; it does not list learner names or individual results. Completion rates are not meaningful when completion tracking is disabled, and the page labels that state explicitly. It does not create or modify courses, enrolments, completion settings, or learner records. Runtime and permission tests with synthetic data remain pending.

## Guardian-to-learner relationship registry

The plugin now defines the `local_oi_guardian` table in `db/install.xml` and creates it on upgrade through `db/upgrade.php`. The manager-only page `/local/onlineinstitute/guardian_relationships.php` is linked from the account gateway for users with `local/onlineinstitute:manageguardians` and `moodle/user:viewdetails`.

An administrator can record a relationship by entering the local Moodle usernames of a guardian and learner and choosing a relationship type. The workflow rejects missing, identical, suspended, guest, no-login, and site-administrator accounts and prevents duplicate guardian/learner pairs. It supports multiple learners per guardian and multiple guardians per learner. It does not create accounts, infer legal authority, collect consent evidence, or grant portal/course/grade/message access. The administrator must independently verify identity, authority, and required consent before recording a relationship.

The privacy provider now describes all relationship and review fields and supports user-context discovery, data export, deletion for one user, deletion for all users in the system context, and deletion for approved user lists. A privacy deletion for either linked account removes the relationship row, which also removes that association from the other account. This requires privacy API runtime verification before production use.

A read-only `audit_guardian_relationships.php` CLI checks missing references, invalid account states, self-links, unsupported relationship types, and inconsistent verification/reviewer metadata. It is included in `scripts/audit-moodle-foundation.sh`.

## Guardian relationship integrity audit (read-only)

After deploying plugin version 0.5.9 or later, run:

```bash
php local/onlineinstitute/cli/audit_guardian_relationships.php
```

The report checks all stored relationships for missing account references, self-links, suspended/deleted/guest/no-login/non-local/site-administrator accounts, deleted creator accounts, and unsupported relationship types. It prints relationship IDs and issue codes only, not user names. It never changes records.

## Scoped guardian portal

Users with at least one administratively verified guardian relationship receive a Guardian Portal item in Moodle global navigation. The portal derives the guardian account from the authenticated Moodle session; it accepts no learner ID or username parameter. It lists only active, non-deleted learners linked to the current guardian through a relationship whose status is `verified`.

For each linked learner, it shows visible, active courses connected through institute grade-cohort enrolment and a basic completion state (completed, in progress, or tracking disabled). It does not expose grades, submissions, messages, private profile fields, or courses outside the institute cohort mapping. The portal does not store additional learner data. Consent evidence capture, legal-authority document handling, parent/learner dispute workflow, and runtime authorization testing remain outstanding. Do not enable this for real families until those governance and tests are complete.

## Initial timetable management (Moodle Calendar)

The manager-only page `/local/onlineinstitute/schedule.php` is gated by `local/onlineinstitute:manageschedule`. It lists visible courses under institute-managed categories whose category idnumbers begin with `OI-`, and allows a manager to add a one-off lesson event with title, optional plain-text description, date, start time, and duration (15–240 minutes). Events are created through Moodle's Calendar API as course-level standard events using component `local_onlineinstitute`; enrolled course participants see them through Moodle's normal calendar visibility rules.

The page can delete only events belonging to this plugin's lesson event type and a currently eligible institute course. It does not alter course enrolments or create a separate schedule database table. Recurring weekly schedules, teacher availability/conflict detection, room/online-meeting assignment, rescheduling workflows, and attendance capture are not included. Runtime tests against Moodle 5.3.2, timezone verification, and role visibility checks remain pending. Do not treat this as a complete timetable/attendance system yet.

## Timetable event integrity audit (read-only)

After deploying plugin version 0.5.13 or later, run:

```bash
php local/onlineinstitute/cli/audit_timetable_events.php
```

The audit checks institute timetable events for missing/invalid courses, courses outside institute-managed categories, invalid start times/durations, and overlapping institute lesson events in the same course. It prints event IDs and issue codes only. It does not change Moodle records and is included in the consolidated foundation audit wrapper.

## Attendance activity integration (external Moodle plugin)

Attendance is integrated by using the maintained upstream `mod_attendance` activity rather than introducing a second attendance database and privacy model in this local plugin. The Moodle Marketplace currently lists release `2026111201` as stable and supporting Moodle 5.3, with automated plugin test results reporting no problems. The repository tag resolves to pinned commit `77b6d766b86711f134c0f5aef9457c5c12bf430f`.

Install the pinned source into the local Moodle checkout:

```bash
bash scripts/install-attendance-plugin.sh
```

The installer refuses to overwrite an existing `mod/attendance` directory, checks out the exact commit, verifies the plugin component/version metadata, and does not run Moodle upgrade automatically. Then run the standard upgrade and cache purge inside the Moodle container:

```bash
docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle exec -T moodle php admin/cli/upgrade.php --non-interactive
docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle exec -T moodle php admin/cli/purge_caches.php
```

After installation, add an Attendance activity inside each relevant course and configure its sessions/status set according to the institute attendance policy. Review teacher capabilities and learner self-marking settings before enabling them. The upstream plugin supports present, absent, late, and excused statuses and provides attendance reports. This project has not yet installed, configured, or runtime-tested the external activity; no real attendance records should be entered until permissions, privacy, and retention policy are reviewed.

Upstream references: [Moodle Marketplace Attendance](https://marketplace.moodle.com/plugins/mod_attendance) and [maintainer repository](https://github.com/danmarsden/moodle-mod_attendance).

## BigBlueButton live-class integration

Moodle 5.3 includes the BigBlueButton activity module in core on new installations. The base activity is not a separate plugin that this project needs to download. The administrator must register for a BigBlueButton service and configure the server URL and shared secret in Moodle's BigBlueButton settings before teachers can add usable live-class activities. The service is external to Moodle; a working activity does not mean a BBB server is hosted by Codespaces.

The optional BigBlueButton BN Experience extension adds enhanced workflows. The Moodle Marketplace lists release `1.3.1` as stable and supporting Moodle 5.3. Its tag resolves to commit `1c35d28a66476e228d51811d345027e9e251f1f7`. Install its source into the core activity extension directory with:

```bash
bash scripts/install-bbb-experience.sh
```

The installer verifies the Moodle core activity exists, refuses to overwrite an existing BNX directory, checks out the exact commit, and validates component/release/version/Moodle support metadata. It does not install or configure a BBB server and does not run the Moodle upgrade.

After successful installation, run inside the Moodle container:

```bash
docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle exec -T moodle php admin/cli/upgrade.php --non-interactive
docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle exec -T moodle php admin/cli/purge_caches.php
```

Then enable BNX at Site administration > Plugins > BigBlueButton > Manage BigBlueButton extension plugins. Configure the BBB server URL and shared secret separately in the base BigBlueButton settings. Never commit the shared secret, put it in README files, or paste it into GitHub issues.

The free hosted tier documented by Moodle currently has restrictive limits (30 minutes per session, one concurrent session, five users per session, seven-day recording retention, and no recording downloads). Confirm current provider terms and capacity before planning real classes. The project has not yet installed BNX, configured a live server, tested teacher/student joins, or validated recording permissions/retention.

References: [Moodle 5.3 BigBlueButton documentation](https://docs.moodle.org/503/en/BigBlueButtonBN), [BNX Marketplace listing](https://marketplace.moodle.com/plugins/bbbext_bnx), [BNX 1.3.1 release](https://marketplace.moodle.com/plugins/bbbext_bnx/versions).


## Teacher self-service portal

The local plugin provides `/local/onlineinstitute/teacher_portal.php` for the signed-in teacher. Access is scoped to visible courses in institute categories (`OI-` category idnumber prefix) where the account has a direct course-context `oi_teacher` role assignment and an active enrolment. The page lists those courses and at most 50 upcoming visible lesson events belonging to those courses. It does not expose learner identities, grades, submissions, or other course data. Runtime verification of SQL portability, course role/enrolment combinations, calendar visibility, and navigation remains outstanding; use synthetic accounts only.


## Learner upcoming lesson list

The learner portal additionally lists up to 50 upcoming visible Moodle Calendar events tagged with the institute component and lesson event type, limited to course IDs already returned by the learner's active `oi_learner` enrolment query. It does not expose other participants. Runtime verification of calendar visibility, event timezones, and SQL portability remains pending.


## Learner portal scope and calendar privacy hardening

The learner portal and its navigation entry are now limited to visible courses whose direct course category idnumber begins with `OI-`, matching the institute-managed course scope used by the teacher portal. The upcoming lesson query excludes group-specific calendar events (`groupid` must be zero) until explicit group-membership-aware visibility is implemented; this prevents a learner from seeing a lesson intended for another group in the same course. This is a conservative visibility restriction and may omit legitimate group-only lessons. Plugin version is `0.5.17` (version code `2026122911`). These changes have repository CI coverage only when the updated workflow completes; Moodle runtime checks remain pending.


## Attendance integration preflight audit (read-only)

After installing the pinned Attendance source and running Moodle's upgrade, run:

```bash
php local/onlineinstitute/cli/audit_attendance_integration.php
```

The audit checks that `mod/attendance` exists, its source metadata matches the reviewed version `2026111201`, the database plugin version matches the source version, and the Attendance activity module is enabled. It is intentionally separate from the general foundation audit because Attendance is an optional external integration. The command is read-only and does not install, upgrade, enable, or configure the activity. A non-zero exit indicates a missing or mismatched prerequisite that needs administrator review.


The local plugin version is now `0.5.19` (version code `2026122913`). This release corrects the Arabic and English guardian-account descriptions so they reflect the relationship registry and review workflow that are already present. It also retains the standalone read-only Attendance integration preflight CLI. Repository checks do not establish that Attendance is installed in the development Moodle instance; run the audit there after the explicit installation and Moodle upgrade steps.


The academic reports query now restricts results to courses whose direct category idnumber begins with `OI-`, matching the institute-managed course scope used by the learner and teacher portals. This prevents a cohort-enrolment mapping from pulling unrelated courses into the institute report. Repository CI validates syntax; Moodle SQL/runtime behaviour still requires staging verification. The local plugin version is `0.5.20` (version code `2026122914`).


## Academic report active-account filtering (0.5.21)

The aggregate academic report now counts only active enrolments belonging to non-deleted, non-suspended Moodle accounts. Guest and `nologin` accounts are excluded from both the enrolment denominator and completion totals. This is an additional data-quality safeguard; it does not alter enrolments, cohort membership, or completion records. Validate the SQL and resulting counts on Moodle 5.3.2 with synthetic data before operational use. Plugin version: `0.5.21` (version code `2026122915`).


## Academic report administrator exclusion (0.5.22)

The aggregate academic report now also excludes site-administrator accounts from learner enrolment and completion totals, using Moodle's current administrator list. Together with the 0.5.21 account-state filters, this avoids counting deleted, suspended, guest, no-login, or site-administrator accounts as learners. The report remains read-only. Validate the resulting SQL and counts in Moodle 5.3.2 with synthetic data. Plugin version: `0.5.22` (version code `2026122916`).


## Academic report cohort-size context (0.5.23)

The selected grade report now displays a separate aggregate count of eligible active learner accounts in the grade cohort, independent of course enrolment. It excludes deleted, suspended, guest, `nologin`, and site-administrator accounts using the same eligibility rules as the course report. This helps distinguish grade-cohort membership from course enrolment totals; it does not expose learner identities or change records. Validate counts with synthetic Moodle data. Plugin version: `0.5.23` (version code `2026122917`).
