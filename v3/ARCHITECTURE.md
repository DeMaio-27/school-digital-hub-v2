# Architecture

## Design goals

The application is being migrated from a single-file PHP implementation to a modular, testable architecture. The migration is incremental so existing local workflows remain usable while each extracted capability receives focused tests.

## Current components

- `src/Controllers`: HTTP-facing orchestration. Controllers translate requests into service calls and return application data.
- `src/Services`: business rules and transaction boundaries. Current examples include authentication, grade creation, attendance, assessments, messaging, class authorization and account lifecycle operations.
- `src/Repositories`: PDO persistence. SQL for extracted workflows belongs here, not in presentation code.
- `src/Database`: connection construction and versioned schema migrations.
- `src/Security`: CSRF primitives and security-related helpers.
- `src/Support`: framework-independent presentation helpers.
- `views`: target location for templates as the remaining legacy page handlers are extracted.
- `public/api.php`: token-authenticated, read-only JSON API.
- `tests/Unit` and `tests/Integration`: isolated tests and MySQL-backed workflow tests.

## Authorization model

Administrators can manage all classes. Teachers must have an explicit row in `teacher_class_assignments` for the student's class before they can create grades or attendance records, or publish assessments for that class. Authorization is enforced in application services, not by hiding controls in the UI.

The first access-control migration assigns the demonstration teacher to class `3A`. Production deployments must create their own assignments through the administrative workflow.

## Persistence and migrations

The initial schema is created by the CLI-only installer. Subsequent changes are additive SQL migrations in `database/migrations`, ordered by filename. The migration runner stores SHA-256 checksums, rejects edits to already-applied migrations and serializes execution with a MySQL advisory lock.

MySQL DDL is not transactionally reversible. Migrations must therefore be written to be safe to retry after partial execution. Never edit an applied migration; add a new migration instead.

## Audit, notifications and API

- Grade creation writes the grade, an audit event and a student notification in one database transaction.
- Administrators can inspect the most recent audit events through the dedicated audit controller and repository query.
- Account creation, teacher/class assignment and password changes emit audit events.
- Users can list and mark their own notifications as read.
- API tokens are random bearer secrets; only their SHA-256 hashes are persisted.
- The current API is read-only and exposes the authenticated user's profile and unread notifications.

## Quality gates

GitHub Actions runs Composer validation, PHP syntax checks, schema setup, migrations (including a repeat run to verify idempotence), PHPUnit unit/integration tests and PHPStan against a disposable MySQL service. PHP-CS-Fixer checks formatting on every quality run; a push-triggered workflow also applies the formatter and commits any required formatting changes back to the working branch. Developers can run `composer format` locally to apply the same rules.

## Known migration work

The current web entry point still contains legacy page rendering and some non-extracted handlers. The grade workflow has been moved behind Controller/Service/Repository boundaries; attendance, assessment, messaging, dashboard and account page rendering are being migrated in subsequent changes. The next architectural step is a dedicated router and template layer, followed by removal of the transitional monolith after behavior parity is tested.
