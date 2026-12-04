# Architecture

## Request flow

The v3 web entry point is `index.php`. It initializes configuration, the session and database connection, then registers named GET and POST handlers in `App\\Http\\Router`. Only explicitly registered method/action pairs are dispatched. POST requests require a valid CSRF token before action handling.

GET handlers resolve the current user, enforce roles and retrieve data through controllers. Each protected request reloads the user record and checks that the account is active; a deactivated account's current web session is cleared on its next protected request.

## Presentation

PHP templates are stored in `views/pages/`; shared navigation, styling and messages are in `views/layouts/app.php`. `App\\Support\\View` renders templates with an explicit data array and rejects invalid template paths. Templates contain presentation only; database access and route dispatch stay outside the view layer.

## Business boundaries

- Controllers coordinate application use cases.
- Services enforce business rules and transaction boundaries.
- Repositories contain parameterized SQL operations.
- Database migrations add versioned, checksummed schema changes.
- API bearer tokens are stored as SHA-256 hashes and checked against token revocation, expiration and account activation.
- Unit tests cover router dispatch and CSRF/escaping helpers; MySQL integration tests exercise account lifecycle, token authorization and school workflows.

## Account lifecycle and API tokens

Only administrators can activate/deactivate other accounts or revoke tokens. The current administrator cannot deactivate their own account, and the last active administrator is protected. Deactivation atomically marks the account inactive, revokes all of its active API tokens and records an audit event. Re-activation does not restore previously revoked tokens.

The administrative token listing deliberately excludes token hashes and plaintext secrets. Individual revocation is audited. The API remains read-only and rejects unknown, expired, revoked or inactive-owner tokens through the token repository's authorization lookup.

## Release status

See [RELEASE_CANDIDATE.md](RELEASE_CANDIDATE.md) for candidate scope, release gates and known operational limitations.
