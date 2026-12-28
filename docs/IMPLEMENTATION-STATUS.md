# Online Institute implementation status

Last updated: 2026-12-28

## Confirmed in the current development instance

- Moodle 5.3.2 installed and admin login works.
- Arabic language pack installed and the site interface is switched to Arabic.
- Site name and description configured.
- Main academic categories created manually: foundation (KG1/KG2), primary, preparatory, and secondary.
- Grade subcategories created manually.
- A first Arabic KG1 course exists with six sections:
  1. Course introduction and objectives
  2. Curriculum
  3. Lessons
  4. Videos and learning resources
  5. Assignments and practice
  6. Tests and assessment

These are user-reported state; the repository automation has not yet inspected the live Moodle database.

## Added in the automation branch

- local_onlineinstitute foundation plugin with Arabic/English strings, a management capability, a current academic-year setting, and a null privacy provider.
- theme_onlineinstitute foundation theme inheriting from Boost.
- Deployment scripts to copy custom code into the existing Moodle source, run Moodle's upgrade CLI, and purge caches.

## Not yet implemented or verified

- Automated reconciliation of the existing manually-created categories and course.
- Final custom visual design and full RTL/mobile accessibility QA.
- Dedicated parent/guardian relationship model and scoped parent portal.
- School-specific teacher/student workflows and role-capability matrix.
- Academic-year/term automation, enrolments, timetable, attendance, reporting, and messaging.
- BigBlueButton production integration, recording retention/access controls.
- Payment provider integration.
- Production hosting, backups, monitoring, load/security testing, and legal/privacy review.

## Safety and deployment boundary

- Do not delete or recreate the existing Moodle database or Docker volumes.
- Do not use real student data, real payment credentials, or production BBB credentials in Codespaces.
- The deployment script does not select the new theme automatically; theme selection remains a deliberate admin action after visual review.
- A successful CLI upgrade only confirms Moodle accepted the plugin/theme code; it does not mean the full school platform is complete.
