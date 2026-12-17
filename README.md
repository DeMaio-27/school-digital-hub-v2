# School Digital Hub

[![PHP quality checks](https://github.com/DeMaio-27/school-digital-hub-v2/actions/workflows/php-checks.yml/badge.svg)](https://github.com/DeMaio-27/school-digital-hub-v2/actions/workflows/php-checks.yml)
[![release](https://img.shields.io/github/v/release/DeMaio-27/school-digital-hub-v2)](https://github.com/DeMaio-27/school-digital-hub-v2/releases)
[![license](https://img.shields.io/github/license/DeMaio-27/school-digital-hub-v2)](LICENSE)

School Digital Hub is a PHP/MySQL web application for managing school activities: grades, attendance, assessments and internal messages, with separate areas for students, teachers and administrators. It started as my high school final project and was rebuilt as **v3**, the supported version.

The user interface is in Italian, because the application is meant for Italian schools. The old v2 application is archived in [`legacy/v2/`](legacy/v2/README.md) for reference only and is never served by Apache.

## Features

- **Role-based areas**: students see their grades, attendance and upcoming assessments; teachers record grades, attendance and assessments for the classes assigned to them; administrators manage accounts, class assignments and API tokens.
- **Security**: password hashing, CSRF protection on every form, hardened session cookies, teacher-to-class authorization on every write, database errors logged and never shown to users.
- **Audit log and notifications**: every change is recorded with its author, and students are notified of new grades, attendance updates and assessments.
- **REST API**: bearer-token API (`/api/v1/me`, `/api/v1/notifications`) with revocable, hashed tokens.
- **Quality**: PHPUnit unit and integration tests on MySQL 8, PHPStan, PHP-CS-Fixer, Composer audit and idempotent, checksummed migrations, all run by GitHub Actions on every push.

## Quick start (local development)

Requirements: PHP 8.1+ with PDO MySQL and mbstring, MySQL 8 or MariaDB 10.5+, Apache and Composer 2.

1. Clone the repository into the Apache document root.
2. Copy `v3/config.php` to `v3/config.local.php` and set the database credentials.
3. Set the variables for the first administrator and run the installer from the `v3` folder:

   **PowerShell**
   ```powershell
   $env:SDH_ADMIN_EMAIL = "admin@example.test"
   $env:SDH_ADMIN_PASSWORD = "Use-A-Unique-Password-Of-At-Least-16-Chars"
   $env:SDH_ADMIN_FIRST_NAME = "School"
   $env:SDH_ADMIN_LAST_NAME = "Administrator"
   php install.php
   Remove-Item Env:\SDH_ADMIN_PASSWORD
   ```

   **Bash**
   ```bash
   export SDH_ADMIN_EMAIL="admin@example.test"
   export SDH_ADMIN_PASSWORD="Use-A-Unique-Password-Of-At-Least-16-Chars"
   export SDH_ADMIN_FIRST_NAME="School"
   export SDH_ADMIN_LAST_NAME="Administrator"
   php install.php
   unset SDH_ADMIN_PASSWORD
   ```

4. Run `composer install` and `php bin/migrate.php`.
5. Open `http://localhost/school-digital-hub-v2/v3/`.

For demo teacher and student accounts, explicitly set `SDH_SEED_DEMO_USERS=1`. Never use the demo accounts in a public environment.

## Documentation

- [Application guide and development commands](v3/README.md)
- [Installation and deployment](v3/DEPLOYMENT.md)
- [Architecture](v3/ARCHITECTURE.md)
- [Release notes](v3/RELEASE.md)
- [Security policy](SECURITY.md)

The repository home page redirects to `/v3/`; the included Apache rules block the whole `legacy/` folder.

## Data notice

This project is a demo application foundation, not a certified electronic school register. Before processing real student personal data you need a privacy and legal assessment, an independent security review, a retention policy, a tested backup and restore plan, monitoring, rate limiting, account recovery procedures and a correctly configured HTTPS deployment.

## License

[MIT](LICENSE)
