# Deployment guide

This document describes a controlled deployment of School Digital Hub v3. It does not certify the application for handling legally regulated school records.

## Recommended Apache configuration

For a standalone installation, point the virtual host document root directly at the repository's `v3` directory. Enable Apache 2.4 overrides so `v3/.htaccess` can deny access to internal source, migration, test, installer and dependency directories.

Example virtual-host fragment (replace paths and hostnames):

```apache
<VirtualHost *:443>
    ServerName school.example.org
    DocumentRoot /srv/school-digital-hub-v2/v3

    <Directory /srv/school-digital-hub-v2/v3>
        Require all granted
        AllowOverride All
        Options -Indexes
    </Directory>
</VirtualHost>
```

Terminate TLS at Apache or a trusted reverse proxy and redirect all HTTP requests to HTTPS. Do not expose `config.local.php`, `schema.sql`, `install.php`, `src/`, `tests/`, `database/`, `bin/` or `vendor/`. The included `.htaccess` provides defense in depth; verify the effective configuration in the actual hosting environment.

## Database provisioning

Use a dedicated database and a dedicated MySQL account. Do not run the web application as MySQL `root`. The installer creates the database and schema, so its initial database account must have the necessary database creation and DDL permissions. After installation and migrations, replace those credentials with a restricted runtime account with only the permissions needed by the running application. Keep any privileged installation credentials out of the web process and source control.

Store credentials in environment variables or an untracked `config.local.php`. On a fresh database, set:

- `SDH_ADMIN_EMAIL`
- `SDH_ADMIN_PASSWORD` (at least 16 characters, unique to this installation)
- `SDH_ADMIN_FIRST_NAME`
- `SDH_ADMIN_LAST_NAME`

Then run `php install.php` and `php bin/migrate.php` from the command line. The installer never prints the administrator password. It does not seed demo teacher/student accounts unless `SDH_SEED_DEMO_USERS=1` is explicitly supplied. Do not set that variable in production.

## Deployment checklist

- [ ] Use a supported PHP/MySQL version and install the required extensions.
- [ ] Use HTTPS, redirect HTTP to HTTPS, and verify secure session cookies.
- [ ] Set a unique administrator password and immediately create individual accounts for staff.
- [ ] Ensure `config.local.php`, `.env`, logs, backups and database exports are outside public access.
- [ ] Run migrations from the CLI and capture their output.
- [ ] Verify login, logout, every role-restricted page, account deactivation and token revocation over HTTPS.
- [ ] Verify API responses for valid, expired, revoked and inactive-owner tokens.
- [ ] Test backup and restore, including database and uploaded files if future features add them.
- [ ] Configure logs, monitoring, alerting and an incident-response contact.
- [ ] Complete an independent security review and a privacy/legal assessment before real student data is processed.

## Operational limitations

The current API is read-only. Rate limiting, account recovery, monitoring, formal data retention/deletion workflows and a complete privacy/compliance assessment are not provided as turnkey services by this repository. Do not treat successful CI as a substitute for staging tests or operational controls.
