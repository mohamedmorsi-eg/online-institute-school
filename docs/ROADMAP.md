# Delivery roadmap

## Gate 0 — decisions and safeguards
- Confirm target countries, privacy obligations, child/guardian policy, and legal operating model.
- Confirm the exact Egyptian curriculum, grade naming, academic-year model, and exam context.
- Pin a supported Moodle release and its PHP/database requirements.
- Define pilot acceptance criteria and data classification.

## Gate 1 — reproducible development
- Configure Codespaces and Docker supporting services.
- Install pinned Moodle from the official source.
- Configure moodledata outside the web root, cron, Arabic language pack, RTL, and email.
- Document a clean rebuild.

## Gate 2 — custom school experience
- Build the Arabic-first RTL theme and responsive design system.
- Create role-specific dashboards for administration, teacher, student, and parent.
- Verify mobile and low-bandwidth usability.

## Gate 3 — academic operations
- Academic years, terms, stages (KG, primary, preparatory, secondary), grades, subjects, classes.
- Teacher assignment, enrolment, groups, timetable, attendance, imports/exports, audit trail.

## Gate 4 — teaching and assessment
- Course content, assignments, quizzes, question bank, gradebook.
- BigBlueButton integration, scheduling, authorized access, attendance, recordings.
- Test browser/device compatibility and concurrency.

## Gate 5 — parent, communication, reports, subscriptions
- Verified guardian-child relationships and least-privilege parent portal.
- Internal communications and moderation.
- Academic/attendance reports.
- Payment-provider selection after target-country and merchant eligibility review.

## Gate 6 — security, operations, pilot
- Threat model, permission matrix, consent and retention workflows.
- TLS, secrets management, backups, restore drill, monitoring, load tests.
- Accessibility and Arabic content QA.
- Pilot with synthetic data, then a limited consented cohort.

## Release principle
Ship in controlled increments. Real student data, production BBB credentials, and real payment collection remain disabled until the relevant security, privacy, and operational gates pass.
