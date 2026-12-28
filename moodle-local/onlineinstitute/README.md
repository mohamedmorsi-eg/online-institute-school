# Online Institute local plugin

This Moodle local plugin provides the administration foundation and school-specific workflows for Online Institute. It is under development and is not production-ready.

## Current release

Version `0.5.24` (version code `2026122918`), targeting Moodle 5.3.2.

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
