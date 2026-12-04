# School Digital Hub v3 — Release Candidate

**Candidate:** 3.0.0-rc.1  
**Status:** Candidate for code review and staging validation. Not approved for production deployment.

## Scope included

- Structured GET/POST router with an explicit route registry.
- All 11 application page views extracted into dedicated PHP templates and a shared layout.
- Administrator account activation/deactivation with self-deactivation and last-active-administrator safeguards.
- Immediate revocation of all active API tokens owned by a deactivated account.
- Administrator token inventory and individual token revocation; token hashes are not exposed in the listing.
- Audit events for account deactivation/reactivation and token revocation.
- Protected web requests re-check account activation; API authorization rejects inactive users, expired tokens and revoked tokens.
- Additional unit and MySQL integration tests for routes, authentication, account lifecycle and token authorization.

## Release gates

- [ ] CI is green for the exact release-candidate commit (PHP lint, PHPUnit, PHPStan, formatting and MySQL migrations).
- [ ] A staging migration from the previous v3 schema has been rehearsed without data loss.
- [ ] Browser smoke tests cover login/logout, all role-specific pages, account activation/deactivation and individual token revocation.
- [ ] API tests cover valid, unknown, expired, revoked and inactive-owner bearer tokens.
- [ ] Backup and restore have been rehearsed.
- [ ] Production secrets, initial/demo credentials, HTTPS cookie settings, database grants and deployment file permissions have been reviewed.
- [ ] Privacy, retention, access-control and operational requirements have been reviewed before real student data is processed.

## Known limitations

This candidate is not a declaration of production readiness. CI cannot replace staging verification, infrastructure review, backup/restore tests or a privacy/security assessment. The API remains read-only. Rate limiting, account recovery, monitoring, a formal data-retention policy and deployment-specific hardening remain operational follow-ups.
