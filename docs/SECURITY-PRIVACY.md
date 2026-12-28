# Security and privacy baseline

This service is intended for school-age learners and may process educational records, guardian details, class recordings, and payment metadata.

## Minimum controls
- Use synthetic data in development and demos.
- Never commit credentials, API keys, private URLs, student records, or database dumps.
- Enforce least-privilege Moodle roles and capabilities; require MFA for privileged staff where supported.
- Verify guardian identity and relationship before exposing a child's information.
- Restrict live-class entry to enrolled/authorized users.
- Restrict recordings to the relevant course/cohort and define retention/deletion rules.
- Keep audit trails for sensitive administrative actions without logging secrets.
- Use TLS in production and protect backups.
- Define consent, incident response, account recovery, export, and deletion processes.
- Review child-safety, recording-consent, and cross-border data obligations in every target country.

## Disabled in demo
- Real student personal data
- Real payment collection
- Production BigBlueButton credentials
- Public class recordings
- Uploads of copyrighted learning materials without documented rights
