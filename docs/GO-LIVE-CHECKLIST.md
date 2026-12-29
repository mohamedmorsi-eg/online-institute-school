# Online Institute production-readiness checklist

This checklist is a release gate, not a declaration that the platform is production-ready. Check an item only after its evidence has been reviewed and retained. Codespaces is a development environment and must not host real learner records.

## 1. Hosting and deployment

- [ ] Select a separately managed production host; document owner, support contact, region, capacity, and renewal terms.
- [ ] Configure a production hostname, valid TLS certificate, HTTPS redirects, trusted reverse-proxy settings, and secure cookies.
- [ ] Keep Moodle core on a supported upstream release and record the exact Moodle, PHP, database, plugin, and theme versions.
- [ ] Deploy from a reviewed immutable Git commit. Do not deploy an unreviewed feature branch or merge the current draft PR solely because CI is green.
- [ ] Store production secrets in the hosting secret manager. Never commit them, put them in CSV files, or paste them into chat/issues.
- [ ] Configure Moodle cron using the supported CLI scheduler and verify scheduled-task completion and failure alerts.
- [ ] Configure outbound email, sender-domain authentication, bounce handling, and password-reset delivery.
- [ ] Configure durable Moodle data storage with capacity monitoring; do not rely on ephemeral container filesystems.

## 2. Backup and recovery

- [ ] Define backup frequency and retention for both the Moodle database and Moodle data directory.
- [ ] Encrypt backups at rest and in transit; restrict backup access separately from normal application access.
- [ ] Document recovery-point and recovery-time objectives approved by the institute.
- [ ] Perform a restore drill into an isolated environment and verify login, courses, files, enrolments, calendar events, and plugin data.
- [ ] Document who can authorize a restore and how the restored site is returned to service.
- [ ] Verify that backups do not silently expire or fail; alert on the last successful backup age.

## 3. Security and privacy

- [ ] Complete a role/capability matrix for administrators, managers, teachers, learners, and guardians; test both allowed and denied actions.
- [ ] Review Moodle security notifications and apply supported security updates on a documented schedule.
- [ ] Enforce least privilege, MFA for privileged accounts where available, unique administrator accounts, and a documented offboarding process.
- [ ] Review privacy notices, lawful basis/consent requirements, guardian identity and authority verification, data-subject requests, retention, and deletion procedures with qualified local counsel.
- [ ] Test Moodle Privacy API export/deletion for guardian relationships and all other installed plugins that store personal data.
- [ ] Define incident response, breach escalation, audit-log retention, and access-review procedures.
- [ ] Confirm that error pages, logs, analytics, and support tooling do not expose passwords, tokens, private learner details, or session data.

## 4. Academic operations

- [ ] Approve the academic-year, term, grade, subject, and course naming/idnumber conventions.
- [ ] Reconcile all grade categories, courses, cohort definitions, cohort memberships, and course enrolment mappings using the read-only audit commands.
- [ ] Validate the complete course catalogue and all six standard course sections with academic owners.
- [ ] Create synthetic learner, teacher, and guardian accounts and test onboarding, enrolment, suspension, role changes, and offboarding.
- [ ] Confirm course completion tracking and assessment/gradebook policies before publishing reports.
- [ ] Validate calendar time zones, lesson visibility, teacher schedules, and the policy for group-specific lessons.
- [ ] Review Arabic RTL layout, mobile accessibility, keyboard navigation, contrast, and screen-reader labels with representative users.

## 5. Attendance and live classes

- [x] Install the pinned Attendance plugin in the development Moodle instance and record its exact version; this does not authorize production use.
- [ ] Run the Attendance preflight audit after Moodle upgrade; test teacher permissions, learner self-marking policy, corrections, exports, privacy, and retention.
- [ ] Provision a separately hosted BigBlueButton service and configure its URL/shared secret outside source control.
- [ ] Test teacher/moderator and learner joins, concurrency, bandwidth, recordings, download permissions, retention, and deletion.
- [ ] Document fallback procedures for service outages and learners with limited connectivity.

## 6. Payments and communications

- [ ] Select a payment provider that supports the institute's operating jurisdictions and currencies; complete legal, tax, refund, and chargeback review.
- [ ] Keep payment card data outside Moodle; use the provider's hosted/tokenized flow and verify signed webhook events.
- [ ] Test payment success, failure, duplicate notifications, refunds, subscription expiry, cancellation, and reconciliation in provider sandbox mode.
- [ ] Define internal messaging, moderation, safeguarding, abuse reporting, and retention policies before enabling learner-to-learner or learner-to-teacher messaging.

## 7. Acceptance evidence and release decision

- [ ] Run repository CI on the exact release commit and retain the run URL.
- [ ] Deploy that exact commit to a staging Moodle instance and complete database upgrade/cache purge.
- [ ] Run all read-only foundation audits and the optional integration audits relevant to the release.
- [ ] Complete end-to-end tests using synthetic accounts for each role and representative grade/course.
- [ ] Test backup restore, email delivery, cron, load, accessibility, security, and privacy workflows.
- [ ] Record defects, owners, severity, and accepted risks; block release on unresolved critical/high-severity issues.
- [ ] Obtain explicit sign-off from academic operations, platform administration, privacy/security, and the release owner.

## Current known release blockers

The repository currently documents initial management pages, learner/teacher/guardian starter portals, academic provisioning/audits, one-off timetable events, and optional Attendance/BigBlueButton installers. Moodle runtime and permission/privacy acceptance tests remain outstanding; Attendance is installed and database-upgraded in the development instance, with its upstream PHPUnit suite passing 40 tests (49 deprecations); permission, privacy, and real activity acceptance tests remain open. BNX and a live BigBlueButton server are not confirmed configured, and no payment provider is configured. The current pull request is still draft. Therefore this checklist must remain open until evidence is completed in a separate staging/production environment.