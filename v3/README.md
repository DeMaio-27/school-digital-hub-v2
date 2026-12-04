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
4. Create the initial schema and demonstration accounts:

   ```bash
   php install.php
   ```

5. Install PHP dependencies:

   ```bash
   composer install
   ```

6. Apply incremental database migrations:

   ```bash
   php bin/migrate.php
   ```

7. Start Apache and open the local application URL, for example `http://localhost/school-digital-hub-v3/v3/`.

The installer is CLI-only. Migrations are versioned, checksummed and serialized with a database advisory lock. Never expose demo credentials or use them with real student data.

## Development commands

```bash
composer test
composer lint
composer analyse
composer format        # apply automatic formatting
composer format:check
```

The CI pipeline runs these checks against a disposable MySQL 8 service, applies migrations twice to verify idempotence and executes database integration tests.

## Account administration

Administrators can create accounts, assign teachers to classes and review registered accounts from the Account area. They can inspect recent audit events from Audit log. Users can change their own password from Profile. Initial passwords must be at least 12 characters.

Teacher access to student records is restricted by explicit teacher/class assignments. The demo teacher is assigned to class 3A by the first access-control migration. Administrators retain cross-class access.

## API

The read-only API currently exposes:

- `GET /v3/public/api.php/api/v1/me`
- `GET /v3/public/api.php/api/v1/notifications`

Create a personal API token from the project directory:

```bash
php bin/create-api-token.php <user-id> <token-name>
```

Send it using the `Authorization: Bearer <token>` header. Only the SHA-256 hash is stored; the plaintext token is displayed once. Revoke compromised tokens directly in the `api_tokens` table until a token-management UI is available.

## Architecture and status

See [ARCHITECTURE.md](ARCHITECTURE.md) for boundaries and the migration plan.

The current implementation is an incremental refactor: authentication, grade, attendance, assessment, messaging, notification and dashboard data flows use Controller/Service/Repository boundaries. Page templates remain inline in the transitional front controller and are the next extraction target. MySQL integration tests cover grades, attendance, assessment authorization, messaging, account creation and password changes, plus audit logging and notifications. The API is read-only at this stage.

This project is intended for local development and demonstration. It is not a production student information system. Before real personal data is used, it needs a full security/privacy review, broader granular authorization, account deactivation and recovery workflows, audit retention policies, rate limiting, backup/restore procedures and deployment hardening.
