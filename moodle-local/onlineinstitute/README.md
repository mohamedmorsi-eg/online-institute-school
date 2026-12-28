# local_onlineinstitute

Site-level administration plugin for the Online Institute Moodle installation.

Current responsibilities:
- Academic year and current-term settings.
- Separate system-context capabilities for learner, teacher, guardian, and academic-report administration.
- An authenticated initial dashboard linking to Moodle's native user, course, and cohort administration tools.
- Read-only academic category audit and carefully reviewed category reconciliation CLI tools.

The plugin currently does not maintain a custom learner/guardian relationship table, create school-specific user roles, enrol learners, or provide dedicated user-registration workflows. These must be implemented with Moodle APIs and an appropriate privacy provider before collecting real learner data.

All schema changes must be versioned and accompanied by upgrade steps and privacy-provider coverage. Do not change Moodle core.
