# Tests

Install development dependencies from this directory:

```bash
composer install
composer test
```

The unit suite covers deterministic support and security components. Database-backed integration tests will be added alongside repository and service extraction; they require a disposable MySQL test database and must never target a developer's normal database.
