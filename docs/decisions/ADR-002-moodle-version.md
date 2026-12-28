# ADR-002: Moodle version and runtime matrix

- Status: Runtime matrix verified; clean installation test pending
- Moodle release: 5.3.2 (LTS), source branch/tag: `MOODLE_5032`
- Moodle release date: 7 December 2026
- PHP: 8.3 (64-bit); PHP 8.4 is also supported by this Moodle branch
- Database: MariaDB 11.4.0 minimum; development service currently runs MariaDB 11.4.14
- Required PHP extensions include: ctype, curl, dom, gd, iconv, intl, json, mbstring, pcre, simplexml, spl, xml, zip, and the selected database driver (MySQLi for MariaDB)
- Sodium is required on PHP 8+
- `max_input_vars`: minimum 5000
- Development runtime image: `moodlehq/moodle-php-apache:8.3-bookworm`
- Development PHP settings: `memory_limit=256M`, `max_input_vars=5000`
- Web document root: Moodle 5.3's `public` directory; the MoodleHQ image detects this layout
- Moodle data: persistent Docker volume mounted at `/var/www/moodledata`, outside the web root
- BigBlueButton compatibility: pending separate plugin/server version verification and integration test

## Verification gates
1. Confirm all required PHP extensions and PHP settings inside the Moodle container.
2. Confirm the Moodle web installer loads.
3. Complete a clean install against the existing MariaDB service.
4. Verify cron and Mailpit email delivery.
5. Verify Arabic language pack and RTL behavior.

Do not implement production plugin code until the clean installation and this runtime verification are complete.
