# School Digital Hub

A PHP and MySQL application for managing school workflows, including grades, attendance, assessments and internal messaging.

## Requirements

- PHP 8.1+
- MySQL 8.0 or MariaDB 10.5+
- PDO and pdo_mysql extensions
- Apache (XAMPP supported)
- Composer 2

## Local setup with XAMPP

1. Clone the repository into the Apache document root.
2. Copy `config.php` to `config.local.php` and configure the local database credentials.
3. Start MySQL in XAMPP.
4. Create the initial schema and demonstration accounts with `php install.php`.
5. Install dependencies with `composer install`.
6. Apply incremental migrations with `php bin/migrate.php`.
7. Start Apache and open the local application URL, for example `http://localhost/school-digital-hub-v3/v3/`.

The installer is CLI-only. Migrations are versioned, checksummed and serialized with a database advisory lock. Never expose demo credentials or use them with real student data.

## Development commands

```bash
composer test
composer lint
composer analyse
composer format
composer format:check
```

CI runs these checks against disposable MySQL 8, applies migrations twice to verify idempotence and executes database integration tests.

## Account administration

Administrators can create accounts, assign teachers to classes, activate/deactivate accounts, inspect API token metadata and revoke individual tokens from the Account area. Deactivation revokes all active tokens for that account. The current administrator account and the last active administrator cannot be deactivated. Re-activation does not restore revoked tokens. Users can change their own password from Profile; initial passwords must be at least 12 characters.

Teacher access to student records is restricted by explicit teacher/class assignments. Administrators retain cross-class access. Each authenticated web request reloads the account and checks that it is active, so an already-open session is denied on its next protected request after deactivation.

## API

The read-only API exposes:

- `GET /v3/public/api.php/api/v1/me`
- `GET /v3/public/api.php/api/v1/notifications`

Create a personal API token from the project directory:

```bash
php bin/create-api-token.php <user-id> <token-name>
```

Send it using the `Authorization: Bearer <token>` header. Only the SHA-256 hash is stored; the plaintext token is displayed once. Administrators can view token names, owners, timestamps and status, then revoke tokens from Account. The token hash is never included in the administrative list response. Revoked, expired and inactive-user tokens are rejected.

## Architecture and release status

The front controller dispatches explicitly registered GET/POST actions through `App\\Http\\Router`. HTML pages live under `views/pages/`, with shared navigation and styling in `views/layouts/app.php`; `App\\Support\\View` renders templates. Controllers, services and repositories own application behavior and persistence.

See [ARCHITECTURE.md](ARCHITECTURE.md) for boundaries and [RELEASE_CANDIDATE.md](RELEASE_CANDIDATE.md) for the candidate scope, release gates and known limitations. This candidate is for code review and staging validation, not immediate production use. Complete the release gates, privacy/security review, rate limiting, backup/restore rehearsal, monitoring and deployment hardening before using real personal data.
