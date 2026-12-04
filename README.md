# School Digital Hub

> Rebuild tecnico in corso: nuova implementazione coerente disponibile in [v3/](v3/). Il codice storico nella root e mantenuto temporaneamente per confronto e non va usato come installazione di riferimento.

## Avvio rapido
Requisiti: PHP 8.1+ (PDO MySQL), MySQL 8 o MariaDB 10.5+, Apache.

1. Clona la repository dentro la cartella web di Apache (per esempio `C:\\xampp\\htdocs\\school-digital-hub-v2`).
2. Copia `v3/config.php` in `v3/config.local.php` e configura le credenziali MySQL.
3. Da terminale, entra in `v3` ed esegui `php install.php`.
4. Apri `http://localhost/school-digital-hub-v2/v3/`.
5. Usa l'account demo comunicato dall'installer e cambia le password prima di qualsiasi utilizzo non dimostrativo.

La procedura dettagliata è in [v3/README.md](v3/README.md).

## Funzionalita v3
- Autenticazione e sessioni PHP
- Ruoli studente, docente e amministratore
- Consultazione voti, presenze, verifiche e messaggi
- Inserimento voti, presenze e verifiche per docenti/amministratori
- Database relazionale MySQL con foreign key
- Protezione CSRF, query preparate e output HTML escaped

## Stato
La v3 e una base di sviluppo/portfolio. Non e un registro elettronico pronto per produzione: prima di trattare dati personali reali occorrono test completi, rate limiting, cambio/reset password, audit log, policy granulari di accesso, backup e verifica privacy/sicurezza.

## Struttura
- `v3/index.php`: applicazione
- `v3/schema.sql`: schema database
- `v3/install.php`: installazione CLI-only
- `v3/config.php`: configurazione predefinita
