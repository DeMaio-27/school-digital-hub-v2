# School Digital Hub v3.0.0

**Release:** 3.0.0  
**Release channel:** Stable source-code release  
**Purpose:** Educational/demo application and development foundation.

## Included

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
