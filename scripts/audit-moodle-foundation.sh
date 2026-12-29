#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$ROOT/.env"
COMPOSE_FILE="$ROOT/infra/dev/compose.yaml"

if [[ ! -f "$ENV_FILE" ]]; then
  echo "ERROR: $ENV_FILE is missing. Create it from .env.example; do not share its contents." >&2
  exit 1
fi

if [[ ! -f "$COMPOSE_FILE" ]]; then
  echo "ERROR: Docker Compose file not found: $COMPOSE_FILE" >&2
  exit 1
fi

echo "Running read-only Online Institute Moodle audits..."
echo "No Moodle records will be created, updated, hidden, or deleted."

docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" --profile moodle exec -T moodle sh -lc '
  set -e
  echo
  echo "=== Academic category audit ==="
  php local/onlineinstitute/cli/audit_academic_structure.php
  echo
  echo "=== Course catalogue audit ==="
  php local/onlineinstitute/cli/audit_course_catalog.php
  echo
  echo "=== Grade cohort audit ==="
  php local/onlineinstitute/cli/audit_grade_cohorts.php
  echo
  echo "=== Cohort-to-course enrolment audit ==="
  php local/onlineinstitute/cli/audit_cohort_course_enrolments.php
  echo
  echo "=== Guardian relationship integrity audit ==="
  php local/onlineinstitute/cli/audit_guardian_relationships.php
  echo
  echo "=== Timetable event integrity audit ==="
  php local/onlineinstitute/cli/audit_timetable_events.php
'

echo
echo "All read-only audits completed successfully."
