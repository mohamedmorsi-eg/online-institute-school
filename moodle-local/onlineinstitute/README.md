# local_onlineinstitute

Site-level administration plugin for the Online Institute Moodle installation.

Current responsibilities:
- Academic year and current-term settings.
- Separate system-context capabilities for learner, teacher, guardian, and academic-report administration.
- An authenticated dashboard linking to Moodle's native user, course, cohort, and role administration tools.
- Read-only academic category audit and carefully reviewed category reconciliation CLI tools.
- Idempotent CLI provisioning of learner and teacher course-role templates based on Moodle's student and editing-teacher archetypes.

The role provisioning command creates only missing role definitions. Existing roles and permissions are left unchanged, and no user is assigned or enrolled. Guardian-to-learner relationships and dedicated guardian workflows are not implemented yet.

The plugin currently does not maintain a custom learner/guardian relationship table, create school-specific user accounts, enrol learners, or provide dedicated user-registration workflows. These must be implemented with Moodle APIs and an appropriate privacy provider before collecting real learner data.

All schema changes must be versioned and accompanied by upgrade steps and privacy-provider coverage. Do not change Moodle core.

## Provision course role templates

After deploying the plugin, run from the Moodle source directory:

```bash
php local/onlineinstitute/cli/provision_roles.php
```

The command is repeatable. It creates oi_learner and oi_teacher only when missing, and refuses to overwrite an existing role with a conflicting archetype. Review effective permissions in Moodle before assigning these roles to real course participants.


## Account administration gateway

The authenticated `accounts.php` page provides a capability-aware entry point for learner, teacher, and guardian account administration. It links to Moodle core account creation and listing tools only when the current user also has the corresponding Moodle capabilities. It does not create custom account types, assign roles, enrol users, or create guardian relationships. The separate management capabilities are intended to be granted deliberately to approved staff; the page must be tested with representative roles before production use.

## Development checks

Run the repository checks locally before opening or updating a pull request:

```bash
find moodle-local moodle-theme -type f -name '*.php' -print0 | xargs -0 -r -n1 php -l
bash -n scripts/*.sh
php scripts/check-language-parity.php
```

The language parity check detects missing or duplicate Arabic/English string keys in both custom plugins. It checks key parity, not translation quality.


## Provision grade cohorts

Create one system-level Moodle cohort for each of the 14 institute grades:

```bash
php local/onlineinstitute/cli/provision_grade_cohorts.php
```

The command creates missing cohorts only. It leaves existing cohorts unchanged, stops on ambiguous name/idnumber conflicts, and does not add users or configure course enrolment. Review the resulting cohorts in Moodle before using them in enrolment workflows.

## Provision course shells

Prepare a UTF-8 CSV with the exact header `category_idnumber,course_shortname,course_fullname,course_idnumber,summary`. Category idnumbers must already exist (run `provision_academic_structure.php` first). Preview before applying:

```bash
php local/onlineinstitute/cli/provision_courses.php --file=/absolute/path/courses.csv
php local/onlineinstitute/cli/provision_courses.php --file=/absolute/path/courses.csv --apply
```

The command creates missing courses only. New courses use the Topics format and the institute's six standard Arabic sections. It validates the entire CSV first, leaves matching existing courses unchanged, and stops on conflicting course identifiers. It does not enrol users or add course materials.

## Read-only audits

Run individual reports from the Moodle source directory:

```bash
php local/onlineinstitute/cli/audit_academic_structure.php
php local/onlineinstitute/cli/audit_course_catalog.php
php local/onlineinstitute/cli/audit_cohort_course_enrolments.php
```

All three reports are read-only. They inspect category structure, courses in the 14 grade categories, and cohort-to-course enrolment instances respectively.


## Attendance integration preflight audit (read-only)

After installing the pinned Attendance source and running Moodle's upgrade, run:

```bash
php local/onlineinstitute/cli/audit_attendance_integration.php
```

The audit checks that `mod/attendance` exists, its source metadata matches the reviewed version `2026111201`, the database plugin version matches the source version, and the Attendance activity module is enabled. It is intentionally separate from the general foundation audit because Attendance is an optional external integration. The command is read-only and does not install, upgrade, enable, or configure the activity. A non-zero exit indicates a missing or mismatched prerequisite that needs administrator review.


## Academic report course scope

The aggregate academic report includes only courses whose direct category idnumber starts with `OI-`. A cohort enrolment instance attached to a course outside the institute-managed category scope is intentionally omitted. Validate the report against synthetic cohorts and courses in staging; repository checks do not replace Moodle runtime testing.


## Academic report account eligibility

Report totals include active course enrolments for Moodle accounts that are not deleted or suspended and are neither the guest account nor configured with the `nologin` authentication method. These filters apply to the enrolment denominator and completion count. The report remains read-only; verify counts against synthetic staging records before use.


The academic report also excludes site-administrator accounts using Moodle's `get_admins()` list. These accounts are not included in either the active learner-enrolment denominator or completion totals. This is a reporting-only filter and does not change cohort membership or enrolments.


## Cohort-size context in academic reports

The academic report displays a separate count of eligible active learner accounts in the selected grade cohort, regardless of whether those accounts are enrolled in a course. The count excludes deleted, suspended, guest, `nologin`, and site-administrator accounts. Course enrolment totals remain separate. This is aggregate-only and read-only; validate with synthetic staging records.
