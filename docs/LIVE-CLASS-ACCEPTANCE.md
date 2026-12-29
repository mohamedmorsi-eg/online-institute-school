# Live classroom integration and acceptance plan

## Release objective

A teacher must be able to schedule and start a live lesson from an Online Institute Moodle course. Enrolled learners must be able to join that lesson with their own Moodle accounts. The actual BigBlueButton room must support two-way audio/video, presentation/whiteboard collaboration, and screen sharing on supported browsers and networks.

A visible Moodle activity or a successful API health check is not proof that a live class works. The release gate is the complete teacher-to-learner browser workflow below.

## Architecture boundary

- Moodle remains the system of record for accounts, course enrolment, roles, lesson metadata, and the authenticated entry point.
- Moodle's BigBlueButton activity (Moodle 5.3 core component) communicates with a separately operated BigBlueButton server.
- BigBlueButton handles real-time media and meeting collaboration. It is not hosted by the Moodle container.
- The optional BN Experience extension is an enhancement, not a replacement for the core activity or the BBB server.
- The BBB API shared secret is server-side configuration only. Never put it in Git, browser JavaScript, URLs shared with learners, screenshots, logs, or chat.
- Keep the Moodle application, database, Moodle data, BBB configuration, and recording storage documented as separate services with explicit backup and migration procedures. Production recordings need a durable storage and retention design.

## Development topology

Codespaces is approved for Moodle/plugin development and browser-accessible TCP services. GitHub documents Codespaces port forwarding as TCP forwarding. Current BigBlueButton firewall guidance requires TCP 80/443, TCP+UDP 3478 for TURN, and UDP 16384-32768 for real-time media. Therefore, do not assume a BBB server inside a Codespace can carry live audio/video through forwarded ports.

Use a separately reachable temporary BBB service for live-media acceptance. The service must provide:
- A stable HTTPS API endpoint reachable from the Moodle server.
- A matching shared secret delivered through a secure administrator-only channel.
- Public client reachability for the browser media endpoints and the required UDP/TURN paths.
- Explicitly documented limits for session duration, concurrency, recordings, and retention.

A free/demo endpoint may be used only if its current terms and limits are verified before the pilot. The Moodle 5.3 guide links to the [Blindside Networks registration portal](https://registration-portal.blindsidenetworks.com/tiers), whose current Free tier is listed at $0 with one concurrent session, five users, and 30 minutes per session; recordings are not included and only the moderator webcam is visible. This is sufficient for the first teacher/learner proof only, not a production class. It is a temporary integration test dependency, not a production availability commitment. If no suitable free endpoint is available, keep the BBB adapter and Moodle integration ready, and defer live-media acceptance until a compliant temporary server is provisioned. Do not substitute a fake meeting page or a TCP-only health check. Moodle's current 5.3 documentation describes the BBB free tier as limited to 30 minutes per session, one concurrent session, five users per session, recordings retained for seven days with no download, and only the moderator's webcam visible. That tier can prove a basic teacher/learner join and shared-board path, but it cannot certify a class experience with every learner webcam visible or the intended full class capacity. Re-check the provider's terms immediately before use because free-tier limits can change.

## Installation and configuration

1. Confirm Moodle 5.3 core contains `$CFG->dirroot/mod/bigbluebuttonbn`.
2. Run `bash scripts/install-bbb-experience.sh` only after reviewing the target directory. The installer pins BN Experience 1.3.1 to commit `1c35d28a66476e228d51811d345027e9e251f1f7`, detects the Moodle 5.3 `public/` webroot, and refuses to overwrite a different existing extension.
3. Run Moodle's CLI upgrade and cache purge in the development container.
4. Enable BNX only after Moodle lists it as installed and compatible. The core activity can be tested independently; BNX is not a prerequisite for the first live-room proof.
5. Configure the BBB HTTPS URL and shared secret in Moodle's supported BigBlueButton administration settings. Do not commit secrets or place them in project configuration files.
6. Verify server connectivity using Moodle's own connection check. Record only pass/fail, endpoint hostname, date, and server software version; never record the shared secret.
7. Create synthetic teacher and learner accounts with least-privilege course roles. Do not use real learner data for acceptance.

## Required end-to-end acceptance matrix

| ID | Actor / scenario | Required evidence | Gate |
|---|---|---|---|
| LC-01 | Administrator configures BBB | Moodle reports valid server connection; secret is not exposed to learners or browser assets | Required |
| LC-02 | Teacher creates a room in an institute course | Activity can be added by the intended teacher role; course and schedule are correct | Required |
| LC-03 | Enrolled learner joins | Learner joins using their own account; a non-enrolled account is denied | Required |
| LC-04 | Moderator controls | Teacher is moderator; learner is participant; learner cannot gain moderator controls | Required |
| LC-05 | Two-way audio | Teacher and learner can hear each other in both directions | Required |
| LC-06 | Camera/video | Teacher and learner camera streams work in both directions where browser/device permissions allow | Required |
| LC-07 | Presentation and whiteboard | Teacher uploads/shares a presentation, annotates it, and learners see updates; learner interaction follows the chosen policy | Required |
| LC-08 | Screen sharing | Teacher can share a screen/window and learners can see it | Required |
| LC-09 | Reconnect | A participant can recover after a short network interruption without joining the wrong room or role | Required |
| LC-10 | Mobile/browser coverage | Supported desktop and mobile browser matrix is exercised and documented | Required |
| LC-11 | Recording | If recording is enabled, processing completes and only authorized course participants can view it; retention/deletion is verified | Required before recordings are enabled |
| LC-12 | Concurrency | A representative synthetic class reaches the agreed pilot size without unacceptable media loss, CPU, memory, or network saturation | Required before pilot |
| LC-13 | Outage/fallback | If BBB is unavailable, Moodle remains usable and users see a clear failure/fallback path | Required |
| LC-14 | Privacy/security | No shared secret or privileged join URL leaks; recording access, logs, and data retention are reviewed | Required |

For each run, record the exact Moodle and BBB versions, browser/device, network type, synthetic participant count, timestamps, pass/fail, and sanitized error details. Do not store passwords, shared secrets, meeting passwords, or private recordings in the repository.

## Pilot sizing and performance

Do not pick a class-size promise from CPU count alone. First define the target class size and expected simultaneous classes with academic operations. Then run a controlled load test on the actual BBB host while measuring CPU, RAM, disk I/O, public network throughput, UDP packet loss, and media quality. Include recording load if recordings will be enabled. Set a lower pilot limit than the first observed failure point and repeat the test after server or network changes.

## Migration and recovery

Before production:
- Pin and record Moodle, PHP, database, BBB, and extension versions.
- Keep secrets in the production secret manager and document rotation.
- Back up Moodle database and moodledata consistently.
- Back up BBB configuration and define a separate recording-storage backup/retention policy.
- Test restore and reconnection in an isolated environment.
- Document DNS/TLS, firewall rules, ports, monitoring, cron, alerts, and service ownership.
- Keep a migration runbook so the Moodle and BBB services can move to the paid cloud host without changing course identities or rebuilding the integration.

## Current evidence boundary

The development branch contains Moodle's core BigBlueButton integration and a pinned BNX installer. The installer is source automation only; it does not provision a BBB server or configure credentials. The live server connection, synthetic teacher/learner browser session, media, whiteboard, recording, concurrency, and outage tests have not yet been demonstrated. Do not mark the live-class feature accepted until the required evidence is recorded.

## References

- Moodle 5.3 BigBlueButton activity setup and currently documented free-tier limits: https://docs.moodle.org/503/en/BigBlueButton
- BigBlueButton 4.0 firewall and media network requirements: https://docs.bigbluebutton.org/administration/firewall-configuration/
- BigBlueButton server API and shared-secret model: https://docs.bigbluebutton.org/development/api/
- GitHub Codespaces TCP port forwarding: https://docs.github.com/en/codespaces/developing-in-a-codespace/forwarding-ports-in-your-codespace


## Synthetic test fixture provisioning

The repository provides a preview-first CLI command at `local/onlineinstitute/cli/provision_live_class_test.php` for the isolated teacher/learner test fixture. From the development Moodle container, first run it without `--apply` and review the output. Only if the preflight identifies the dedicated test records and reports no collisions should the apply form be run.

```bash
php /var/www/html/local/onlineinstitute/cli/provision_live_class_test.php
php /var/www/html/local/onlineinstitute/cli/provision_live_class_test.php --apply
```

The command creates the dedicated category/course and synthetic accounts only; it does not modify existing role definitions/capabilities or any other course enrolments. Generated passwords are written to `moodledata/local_onlineinstitute-live-class-credentials.json` with mode 0600, not to Git or terminal output. Keep that file private and remove it after the acceptance test. If an account already exists without the private credential file, the command stops rather than resetting its password. If the preflight reports any unexpected existing record, do not bypass the guard; investigate the record first.

After provisioning, sign in separately as the synthetic teacher and learner, add a BigBlueButton activity to the test course using Moodle's native activity form, and verify that the teacher is moderator and the learner is a participant. This still requires a configured, reachable external BBB server. A successful fixture command does not prove video, audio, whiteboard, or screen sharing.
