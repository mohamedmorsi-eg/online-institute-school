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

## Demo setup
1. Copy `.env.example` to `.env` and set local-only passwords.
2. Run `docker compose -f infra/dev/compose.yaml up -d`.
3. This starts MariaDB, Adminer, and Mailpit only; it does not install Moodle.
4. Follow [Development setup](docs/DEVELOPMENT.md) before installing the selected Moodle release.

Use synthetic test accounts only. Do not place real student data, payment details, production credentials, or private class recordings in Codespaces.

## First release scope
Administration, teachers, students, parent/guardian portal, academic structure, timetable, courses, live classes, recordings, assignments, assessments, reports, internal communication, and subscription workflows. Features will be released in tested stages; "full scope" does not mean bypassing security or acceptance testing.

## Grade cohort membership import

A preview-first CLI accepts a CSV with the exact header `cohort_idnumber,username`. It validates every row against existing system-level Online Institute cohorts and active local Moodle accounts before writing anything. Run without `--apply` to preview; pass `--apply` only after reviewing the result. It never creates users or cohorts, removes memberships, or changes course enrolments. See `moodle-local/onlineinstitute/cli/import_grade_cohort_members.php`.

## Cohort-to-course enrolment mapping

The `provision_cohort_course_enrolments.php` CLI accepts a CSV with the exact header `course_shortname,cohort_idnumber,role_shortname`. It validates all courses, locally managed system cohorts, roles, and course-level cohort-enrolment permissions before making changes. The default is a read-only preview. With `--apply`, it creates only missing Moodle cohort-enrolment instances through Moodle's cohort enrolment plugin API; that can enrol existing cohort members in the mapped courses. Existing instances are left unchanged. Review the mapping and preview output carefully before applying. See `moodle-local/onlineinstitute/cli/provision_cohort_course_enrolments.php`.

## Read-only cohort enrolment audit

After deploying the plugin update, run `php local/onlineinstitute/cli/audit_cohort_course_enrolments.php` to review every Moodle cohort-enrolment instance, its course/cohort/role, enabled status, cohort member count, and active course-enrolment count. It flags missing cohorts/roles, non-system or externally managed cohorts, and disabled instances. The command is read-only and requires a site administrator. Counts are per instance, so the same user may appear in multiple totals. See `moodle-local/onlineinstitute/cli/audit_cohort_course_enrolments.php`.
