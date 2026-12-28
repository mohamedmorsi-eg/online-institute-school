# Development setup

## Prerequisites
- GitHub Codespaces or local Docker + Docker Compose
- Git
- PHP version and extensions required by the exact Moodle release selected
- Node.js only if required by the selected theme build tooling

## Start supporting services
```bash
cp .env.example .env
# Edit .env and set unique local-only passwords.
docker compose -f infra/dev/compose.yaml up -d
docker compose -f infra/dev/compose.yaml ps
```

Adminer is exposed on port 8081 and Mailpit UI on port 8025.

## Install Moodle
1. Verify the official Moodle release requirements.
2. Pin an exact stable Moodle tag/commit and record it in `docs/decisions/ADR-002-moodle-version.md`.
3. Obtain Moodle from the official `moodle/moodle` repository or official release package.
4. Configure the web root and a separate `moodledata` directory outside the web root.
5. Configure MariaDB using local values from `.env`.
6. Set the site URL to the Codespaces forwarded HTTPS URL for demo testing.
7. Configure and verify Moodle cron.
8. Install Arabic language pack and verify RTL.
9. Create synthetic test accounts only.

Do not expose demo Moodle with real student data. Codespaces is for development and demos, not production hosting.

## Plugin/theme development
Pin the Moodle release before implementing plugin APIs. Follow Moodle coding style, access API, capability checks, privacy API, upgrade steps, and PHPUnit/Behat conventions.
