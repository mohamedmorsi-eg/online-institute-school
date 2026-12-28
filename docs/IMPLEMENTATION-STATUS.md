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

- local_onlineinstitute foundation plugin with Arabic/English strings, a management capability, academic-year and current-term settings, optional support email/phone settings, and a null privacy provider.
- theme_onlineinstitute foundation theme inheriting from Boost, with an initial responsive stylesheet for navigation, cards, forms, buttons, and course sections. This is starter styling, not final brand/RTL accessibility QA.
- Deployment scripts to copy custom code into the existing Moodle source, run Moodle's upgrade CLI, and purge caches.

## Not yet implemented or verified

- A read-only academic structure audit CLI has been added. It reports missing/duplicate stage and grade categories without changing data; it has not yet been run against the live database.\n- Automated category reconciliation CLI has been added, but has not yet been run against the live database. It matches categories by exact Arabic name and parent, adds stable idnumbers, and creates missing categories; it does not change courses. Grade names are aligned with the existing short labels (for example, الصف الأول) under their respective stage parents to avoid parallel duplicates.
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


## Read-only academic structure audit\n\nRun this first after deploying the plugin to compare the live categories with the expected structure. It does not create, update, hide, or delete records:\n\n```bash\nphp local/onlineinstitute/cli/audit_academic_structure.php\n```\n\nReview its output before considering the reconciliation command below.\n\n## Category reconciliation command

After deploying the plugin, inspect the exact category names in Moodle before running the reconciliation command. Then run from the Moodle container:

```bash
php local/onlineinstitute/cli/provision_academic_structure.php
```

The script is designed to be repeatable and does not delete categories or modify courses. If a category name differs from the expected Arabic name, review the script's proposed structure before execution to avoid creating a parallel category.


## Management permission foundation (0.3.0)

The plugin now defines separate system-context capabilities for managing learners, teachers, and guardians, plus viewing academic reports. The Moodle Manager archetype is allowed these capabilities by default. This is permission groundwork only: it does not create custom roles, user accounts, guardian-to-learner links, enrolments, or management screens. Those workflows require implementation and verification against the running Moodle site before use.


## Initial management dashboard (0.4.0)

An authenticated management dashboard is available at `/local/onlineinstitute/index.php` and in the Local plugins administration area. It links to Moodle's native user, course, and cohort administration pages. Access is restricted to users with the plugin's system-level management capability. This is a navigation layer only: it does not create accounts, assign school-specific roles, enrol users, or establish guardian/learner relationships. The linked Moodle pages continue to enforce their own permissions.
