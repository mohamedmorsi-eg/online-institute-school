# Implementation status

The Online Institute Moodle local plugin and theme are under active development. Repository code and automated checks do not by themselves establish that a feature is deployed, configured, or operational in Moodle.

## Current verification boundary

- The latest repository workflow at commit `17f610ea053aa0128f261cb9e232b2eed9232bc4` completed successfully for the configured automated checks.
- A follow-up guardian-portal scope fix is committed after that run; its own CI result is pending.
- The current development plugin release is `0.5.24` (version code `2026122918`).
- Moodle runtime testing, synthetic-account permission tests, privacy lifecycle tests, and production deployment remain outstanding.
- The theme has not been selected as the site theme; it requires visual review first.
- Attendance and BigBlueButton integrations still require installation/configuration and end-to-end testing.

## Guardian portal course-scope hardening (0.5.24)

The guardian portal now requires both an institute-managed grade cohort idnumber (`OI-COHORT-`) and an institute-managed course category idnumber (`OI-`) before showing a learner's active course and completion state. This closes a scope gap where an institute cohort enrolment could otherwise expose a course outside the institute's category scope. The change is read-only and does not modify enrolments or course records. Repository read-back confirms the category join and prefix filter are present. Run Moodle runtime tests with synthetic guardian, learner, cohort, and both in-scope/out-of-scope courses before using real family data.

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
