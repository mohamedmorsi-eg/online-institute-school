# ADR-001: Platform foundation

- Status: Accepted
- LMS: Moodle.
- UX: custom Arabic-first RTL theme.
- Live classroom: BigBlueButton integration.
- Development: GitHub Codespaces and Docker supporting services.
- Production: separate cloud/VPS infrastructure, not Codespaces.
- Rationale: reuse mature LMS capabilities and isolate school-specific code from Moodle core.
- Consequences: pin Moodle version; verify plugin compatibility; operate BBB separately; implement scoped guardian access.
