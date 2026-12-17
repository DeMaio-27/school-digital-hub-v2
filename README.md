# School Digital Hub

School Digital Hub è una web application PHP/MySQL per la gestione di attività scolastiche. La versione supportata è **v3**; la vecchia applicazione v2 è archiviata in [`legacy/v2/`](legacy/v2/README.md) per consultazione storica e non viene servita da Apache.

## Avvio rapido (sviluppo locale)

Requisiti: PHP 8.1+ con PDO MySQL, MySQL 8 o MariaDB 10.5+, Apache e Composer 2.

1. Clona la repository nella document root di Apache.
2. Copia `v3/config.php` in `v3/config.local.php` e imposta le credenziali del database.
3. Imposta le variabili per il primo amministratore e avvia l'installer dalla cartella `v3`:

   **PowerShell**
   ```powershell
   $env:SDH_ADMIN_EMAIL = "admin@example.test"
   $env:SDH_ADMIN_PASSWORD = "Use-A-Unique-Password-Of-At-Least-16-Chars"
   $env:SDH_ADMIN_FIRST_NAME = "School"
   $env:SDH_ADMIN_LAST_NAME = "Administrator"
   php install.php
   Remove-Item Env:\\SDH_ADMIN_PASSWORD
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

4. Esegui `composer install` e `php bin/migrate.php`.
5. Apri `http://localhost/school-digital-hub-v2/v3/`.

Per account docente/studente dimostrativi, abilita esplicitamente `SDH_SEED_DEMO_USERS=1`. Non usare mai gli account demo in un ambiente pubblico.

## Documentazione

- [Guida applicativa e comandi di sviluppo](v3/README.md)
- [Installazione e deployment](v3/DEPLOYMENT.md)
- [Architettura](v3/ARCHITECTURE.md)
- [Note della release](v3/RELEASE.md)
- [Policy di sicurezza](SECURITY.md)

La homepage del repository reindirizza a `/v3/`; gli endpoint della vecchia applicazione sono bloccati dalle regole Apache incluse.

## Avvertenza sui dati

Il progetto è una base applicativa dimostrativa e non un registro elettronico certificato. Prima di trattare dati personali reali di studenti servono una valutazione privacy/legale, un security review indipendente, una policy di conservazione, un piano di backup/restore testato, monitoraggio, rate limiting, procedure di recovery e un deployment HTTPS correttamente configurato.
