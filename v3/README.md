# School Digital Hub v3

A PHP and MySQL application for managing school workflows, including grades, attendance, assessments and internal messaging.

## Requirements

- PHP 8.1+ with PDO, pdo_mysql and mbstring
- MySQL 8.0+ or MariaDB 10.5+
- Apache 2.4 with `AllowOverride All` (for the included access-control rules)
- Composer 2

## Installation

1. Copy `config.php` to `config.local.php` and set database credentials, or provide `SDH_DB_HOST`, `SDH_DB_NAME`, `SDH_DB_USER` and `SDH_DB_PASS` as environment variables.
2. Start MySQL and create the initial schema from the command line. The first administrator is provisioned only from environment variables (no default administrator password is shipped):

   ```bash
   export SDH_ADMIN_EMAIL="admin@example.test"
   export SDH_ADMIN_PASSWORD="a-unique-password-with-at-least-16-characters"
   export SDH_ADMIN_FIRST_NAME="School"
   export SDH_ADMIN_LAST_NAME="Administrator"
   php install.php
   unset SDH_ADMIN_PASSWORD
   ```

3. Install dependencies and apply additive, checksummed migrations:

   ```bash
   composer install --no-interaction --prefer-dist
   php bin/migrate.php
   ```

4. Configure Apache to serve the `v3` directory and ensure `AllowOverride All` is enabled. For XAMPP subfolder installations, open `http://localhost/school-digital-hub-v2/v3/`.

The installer is CLI-only. It does not create fixed demo credentials by default. For local demos and CI only, set `SDH_SEED_DEMO_USERS=1` to add a teacher and student with documented demo passwords. Never enable this option in a public deployment.

## Development

```bash
composer test
composer lint
composer analyse
composer format
composer format:check
composer audit
```

The CI pipeline validates Composer configuration, audits dependency advisories, runs PHP syntax checks, provisions a disposable MySQL 8 schema, applies migrations twice to verify idempotence, runs PHPUnit and PHPStan, and checks PHP-CS-Fixer formatting.

## Account administration

Administrators can create accounts, assign teachers to classes, activate/deactivate accounts, inspect API token metadata and revoke individual tokens from the Account area. Deactivation revokes all active tokens for that account. The current administrator account and the last active administrator cannot be deactivated. Re-activation does not restore revoked tokens. Users can change their own password from Profile.

Teacher access to student records is restricted by explicit teacher/class assignments. Each protected web request revalidates account activation. API authorization rejects unknown, expired and revoked tokens, and tokens owned by inactive users.

## API

The read-only API exposes:

- `GET /public/api.php/api/v1/me`
- `GET /public/api.php/api/v1/notifications`

Create an API token from the project directory:

```bash
php bin/create-api-token.php <user-id> <token-name> [validity-days]
```

Only the SHA-256 token hash is stored; the plaintext token is displayed once. Tokens expire after 90 days by default; the optional third parameter selects a validity period from 1 to 365 days. An administrator can revoke tokens from the Account area. Never place tokens in URLs or client-side source code.

## Architecture and release status

The front controller dispatches explicitly registered GET/POST actions through `App\\Http\\Router`. HTML pages live under `views/pages/`, with shared navigation and styling in `views/layouts/app.php`. Controllers, services and repositories own application behavior and persistence.

See [DEPLOYMENT.md](DEPLOYMENT.md), [ARCHITECTURE.md](ARCHITECTURE.md) and [RELEASE.md](RELEASE.md). This software is not certified for school records or production processing of real student data without the operational and privacy/security review listed in the deployment guide.
