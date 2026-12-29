# Development setup

## Prerequisites
- GitHub Codespaces or local Docker + Docker Compose
- Git
- PHP and database versions supported by the selected Moodle release

## Start supporting services
```bash
cp .env.example .env
# Edit .env and set unique local-only passwords.
docker compose --env-file .env -f infra/dev/compose.yaml up -d
docker compose --env-file .env -f infra/dev/compose.yaml ps
```

Adminer is exposed on port 8081 and Mailpit UI on port 8025.

## Moodle 5.3.2 development runtime

The project uses the MoodleHQ-maintained PHP/Apache development image. It includes the Moodle-required PHP extensions, including GD, Intl, MySQLi, and Zip. The Moodle service is behind the `moodle` Compose profile, so existing supporting services continue to start without it.

1. Get the exact Moodle 5.3.2 source from the official Moodle GitHub repository:
   ```bash
   git clone --depth 1 --branch v5.3.2 https://github.com/moodle/moodle.git moodle
   ```
   The root `moodle/` directory is intentionally excluded from this project's Git repository; Moodle core must remain unmodified and upstream-managed.
2. Validate the Compose configuration:
   ```bash
   docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle config --quiet
   ```
3. Build/pull and start Moodle:
   ```bash
   docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle up -d moodle
   ```
4. Verify the runtime before opening the installer:
   ```bash
   docker compose --env-file .env -f infra/dev/compose.yaml --profile moodle exec moodle sh -lc 'php -v; php -r '''$e=["curl","dom","gd","intl","mbstring","mysqli","openssl","sodium","xml","xmlreader","zip","zlib","simplexml"]; foreach($e as $x){echo $x.": ".(extension_loaded($x)?"OK":"MISSING").PHP_EOL;} echo "max_input_vars=".ini_get("max_input_vars").PHP_EOL; echo "memory_limit=".ini_get("memory_limit").PHP_EOL;''''
   ```
   All listed extensions must report `OK`, and `max_input_vars` must be at least `5000`.
5. Open the forwarded port 8080 in Codespaces. Complete the Moodle installer only after the runtime checks pass. Use database host `db`, database name/user from local `.env`, and the matching local database password. Never paste the password into chat.
6. Set Moodle's data directory to `/var/www/moodledata`, which is a separate persistent Docker volume and is outside the web root.
7. Configure the site URL using the HTTPS forwarded URL shown by Codespaces. Then configure Moodle cron and test email delivery through Mailpit (SMTP host `mailpit`, port `1025`, no TLS for local demo).
8. Install the Arabic language pack and verify RTL. Create synthetic test accounts only.

## Persistence and safety
- Do not run `docker compose down -v`; it deletes the database and Moodle data volumes.
- Do not expose demo Moodle with real student data or production credentials.
- Codespaces is for development and demos, not production hosting.
- The Moodle core source is mounted for development only. Do not patch Moodle core; implement project behavior in plugins and the custom theme.

## Plugin/theme development
Follow Moodle coding style, access API, capability checks, privacy API, upgrade steps, and PHPUnit/Behat conventions. Keep custom code in the project's plugin/theme directories and test it against the pinned Moodle release.


## Moodle PHPUnit tests for the Online Institute plugin

After deploying the plugin files, run from the repository root:

```bash
bash scripts/run-onlineinstitute-phpunit.sh
```

The runner first configures these local-only settings in the Moodle development `config.php`:

```php
$CFG->phpunit_prefix = 'phpu_';
$CFG->phpunit_dataroot = '/var/www/moodledata_phpunit';
```

The configuration helper is idempotent: it preserves an existing matching setup and refuses to overwrite conflicting PHPUnit settings. It verifies that the test table prefix differs from the live site's prefix and that the PHPUnit data directory is fully separate from the live Moodle data directory. It does not change the live prefix, live dataroot, or Moodle records. The database account must be allowed to create and drop tables using the PHPUnit prefix.

The runner then initializes Moodle's isolated PHPUnit environment and runs the Online Institute privacy provider test file. Initialization may rebuild only the PHPUnit-prefixed test tables and PHPUnit dataroot; never point these settings at production data. The first run can take several minutes.
