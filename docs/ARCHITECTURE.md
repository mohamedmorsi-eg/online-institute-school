# Architecture

## System context
```text
Learner / Teacher / Parent / Admin
               |
       Custom Arabic RTL theme
               |
          Moodle LMS
        /     |       \
   Core LMS  School plugins  Theme
       |          |
       |     Parent / reports / messaging /
       |     school-specific workflows
       |
 BigBlueButton integration ---- separately operated BBB server
       |
 Moodle file APIs / controlled recording access
       |
 Object storage (production design)

 Moodle application ---- MariaDB
          |
    SMTP provider (Mailpit in demo)
```

## Rules
1. Never patch Moodle core for school-specific behavior.
2. Implement custom behavior as Moodle plugins and theme components.
3. Use Moodle roles, capabilities, contexts, enrolments, groups, gradebook, and APIs.
4. Parent access must be scoped to a verified guardian-child relationship.
5. BigBlueButton is a separate service; Moodle is the authenticated entry point.
6. Store large recordings outside the application container and define retention rules.
7. Keep secrets server-side and out of source control.
8. Fail safely if BBB is unavailable; never expose reusable meeting secrets or unrestricted join URLs.

## Planned custom components
- `local_onlineinstitute`: school administration and academic workflows.
- `theme_onlineinstitute`: Arabic-first RTL experience and role dashboards.
- Additional parent, reporting, messaging, and payment integrations only where native Moodle functionality is insufficient.
