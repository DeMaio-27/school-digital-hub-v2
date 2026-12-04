# School Digital Hub v3

Rebuild indipendente e coerente della piattaforma. La versione precedente resta disponibile nella root durante la fase di verifica.

## Requisiti
- PHP 8.1+ con estensioni PDO e pdo_mysql
- MySQL 8 / MariaDB 10.5+
- Apache (XAMPP va bene)

## Installazione locale (XAMPP)
1. Copia/clona la repository in `C:\xampp\htdocs\school-digital-hub-v2`.
2. Copia `v3/config.php` in `v3/config.local.php` e configura host, database, utente e password.
3. Apri un terminale nella cartella `v3` ed esegui `php install.php`. L'installer è CLI-only e non può essere lanciato via browser.
4. Apri `http://localhost/school-digital-hub-v2/v3/`.
5. Accedi con uno degli account demo elencati dall'installer e cambia le password prima di usare dati non dimostrativi.

## Account demo
- Admin: `admin@school.local`
- Docente: `teacher@school.local`
- Studente: `student@school.local`

Le password iniziali sono mostrate dal comando di installazione. Cambiarle immediatamente: gli account demo sono solo per sviluppo locale.

## Funzionalità
- Login con password_hash/password_verify e rigenerazione session ID
- Sessioni con cookie HttpOnly, SameSite=Lax e Secure su HTTPS
- Protezione CSRF su tutte le operazioni POST
- Ruoli studente/docente/amministratore
- Consultazione voti, presenze, verifiche e messaggi
- Inserimento voti, registrazione presenze e pubblicazione verifiche da parte di docenti/amministratori
- Query PDO preparate, output HTML escaped, schema relazionale con foreign key

## Limiti dichiarati
Questa è una base funzionante per sviluppo e portfolio, non un registro elettronico pronto per produzione. Prima di trattare dati reali servono almeno: workflow di cambio password, reset account, rate limiting, audit log, policy di autorizzazione per classi/docenti, backup, HTTPS obbligatorio, privacy review e test automatici.