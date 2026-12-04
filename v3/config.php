<?php
declare(strict_types=1);
// Copy this file to config.local.php and set your database credentials.
return [
    'db_host' => getenv('SDH_DB_HOST') ?: '127.0.0.1',
    'db_name' => getenv('SDH_DB_NAME') ?: 'school_hub_v3',
    'db_user' => getenv('SDH_DB_USER') ?: 'root',
    'db_pass' => getenv('SDH_DB_PASS') ?: '',
    'session_name' => 'sdh_v3',
];