<?php

declare(strict_types=1);

// Copy to config.local.php for local development or provide these environment variables.
// Do not use the MySQL root account for normal application requests.
return [
    'db_host' => getenv('SDH_DB_HOST') ?: '127.0.0.1',
    'db_name' => getenv('SDH_DB_NAME') ?: 'school_hub_v3',
    'db_user' => getenv('SDH_DB_USER') ?: 'school_hub_app',
    'db_pass' => getenv('SDH_DB_PASS') ?: '',
    'session_name' => 'sdh_v3',
];
