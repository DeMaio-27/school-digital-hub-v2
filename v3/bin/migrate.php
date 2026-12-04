<?php

declare(strict_types=1);

use App\Database\ConnectionFactory;
use App\Database\MigrationRunner;

require dirname(__DIR__) . '/vendor/autoload.php';

$configFile = dirname(__DIR__) . '/config.local.php';
$config = require(is_file($configFile) ? $configFile : dirname(__DIR__) . '/config.php');

try {
    $pdo = ConnectionFactory::create($config);
    $executed = (new MigrationRunner($pdo))->migrate(dirname(__DIR__) . '/database/migrations');

    if ($executed === []) {
        fwrite(STDOUT, "Database schema is up to date.\n");
        exit(0);
    }

    foreach ($executed as $version) {
        fwrite(STDOUT, "Applied: {$version}\n");
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
