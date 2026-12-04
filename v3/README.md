# School Digital Hub

A PHP and MySQL application for managing school workflows, including grades, attendance, assessments and internal messaging.

## Requirements

- PHP 8.1 or later
- MySQL 8.0 or MariaDB 10.5+
- PHP extensions: PDO and pdo_mysql
- Apache (XAMPP is supported)
- Composer 2 for development dependencies and tests

## Local setup with XAMPP

1. Clone the repository into the Apache document root.
2. Copy `config.php` to `config.local.php` and set the local database credentials.
3. Start MySQL in XAMPP.
4. Run the CLI installer from this directory:

   ```bash
   php install.php
   ```

5. Start Apache and open the local application URL, for example `http://localhost/school-digital-hub-v3/v3/`.

The installer is CLI-only and intentionally refuses web requests. It creates the database schema and local demonstration accounts. Never expose demo credentials or use them with real student data.

## Development

Install dependencies:

```bash
composer install
```

Run the unit suite:

```bash
composer test
```

Check PHP syntax:

```bash
composer lint
```

See [ARCHITECTURE.md](ARCHITECTURE.md) for the current design boundaries and migration plan.

## Current capabilities

- Session-based authentication with role-aware navigation and authorization checks
- Student views for grades, attendance and assessments
- Teacher/admin workflows for entering grades, recording attendance and publishing assessments
- Internal messages
- PDO prepared statements, HTML output escaping, CSRF validation and relational constraints

## Engineering status

The codebase is undergoing an incremental architectural refactor. The HTTP entry point is still being decomposed into controllers, application services, repositories and templates. Unit tests currently cover extracted support/security components; database-backed integration tests and broader authorization coverage remain in progress.

This project is intended for local development and demonstration. It is not a production student information system. Before real personal data is used, it needs a complete security/privacy review, granular teacher-to-class authorization, account lifecycle flows, audit logging, rate limiting, backup/restore procedures and deployment hardening.
