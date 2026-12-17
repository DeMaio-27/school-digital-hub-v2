# School Digital Hub v3.0.1

**Release:** 3.0.1  
**Release channel:** Stable source-code release  
**Purpose:** Educational/demo application and development foundation.

## Changes in 3.0.1

- Database errors are logged on the server and never shown to users; other unexpected errors are logged too, in the web app and in the API.
- The API also reads the bearer token from `REDIRECT_HTTP_AUTHORIZATION`, for Apache/FastCGI setups.
- Text limits are counted in characters (`mb_strlen`), so accented letters no longer count double.
- Inputs are validated against the database column sizes: email, names, class names, grade and attendance notes.
- Error messages, notifications, roles, grade types and attendance states are shown in Italian, like the rest of the interface.
- The Grades, Attendance and Assessments menu links are shown only to students, the only role allowed to open them.
- Error messages are no longer shown twice on the login and management pages.
- The archived v2 application moved to `legacy/v2/`.

## Included (since 3.0.0)

- Modular PHP application with controllers, services and repositories.
- Explicit GET/POST router and dedicated page templates.
- Student, teacher and administrator role flows.
- Grades, attendance, assessments, messages, notifications and audit events.
- Teacher-to-class authorization for protected write operations.
- Administrator-managed account activation/deactivation and API token revocation.
- CSRF-protected state-changing web actions and API bearer-token authentication.
- Checksummed, idempotent database migrations.
- PHPUnit, PHPStan, PHP-CS-Fixer, Composer audit and MySQL 8 CI.
- Apache rules to disable the archived v2 entry points and protect internal v3 paths.

## Upgrade and installation

Follow [DEPLOYMENT.md](DEPLOYMENT.md) for a fresh installation. Provision the initial administrator through environment variables; no default administrator credentials are enabled. Do not enable optional demo-account seeding in public environments.

## Security and privacy notice

This project is not a certified electronic register or a turnkey production school information system. Before processing real student data, the deploying organization must complete an independent security review, privacy/legal assessment, access-control verification, retention/deletion policy, backup/restore rehearsal, rate limiting, account recovery, monitoring and incident-response setup. See [SECURITY.md](../SECURITY.md).
