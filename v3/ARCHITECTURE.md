# Architecture

## Current direction

The application is being migrated incrementally from a single-file PHP implementation to a modular, testable structure. The migration is deliberately incremental: each change must preserve a working application and be independently reviewable.

## Responsibilities

- `src/Database`: database connection construction and persistence infrastructure.
- `src/Security`: session-related security primitives such as CSRF token handling.
- `src/Support`: framework-independent helpers such as safe HTML escaping.
- `tests/Unit`: isolated tests for deterministic application components.
- `index.php`: temporary HTTP entry point while routing, controllers and templates are extracted.

## Engineering rules

1. Keep SQL and persistence concerns out of presentation templates.
2. Validate all input on the server; HTML constraints are only a usability aid.
3. Enforce authorization at the action and data-access boundary, not only in navigation.
4. Use prepared statements for values and explicit transactions for multi-step writes.
5. Escape output at the rendering boundary.
6. Keep secrets and local configuration out of version control.
7. Add regression tests for every fixed defect.
8. Prefer small, reviewable commits using Conventional Commits.

## Migration sequence

1. Extract shared infrastructure and security primitives.
2. Introduce repositories and application services.
3. Move request handling into controllers and presentation into templates.
4. Add integration tests for database workflows and role-based access.
5. Remove the transitional monolithic entry point after parity is verified.
