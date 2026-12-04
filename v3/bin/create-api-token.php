<?php
declare(strict_types=1);

use App\Database\ConnectionFactory;
use App\Repositories\ApiTokenRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli' || $argc < 3) {
    fwrite(STDERR, "Usage: php bin/create-api-token.php <user-id> <token-name>\n");
    exit(2);
}

$configFile = dirname(__DIR__) . '/config.local.php';
$config = require (is_file($configFile) ? $configFile : dirname(__DIR__) . '/config.php');

try {
    $pdo = ConnectionFactory::create($config);
    $userId = filter_var($argv[1], FILTER_VALIDATE_INT);
    $name = trim($argv[2]);
    if ($userId === false || $userId < 1 || $name === '') {
        throw new InvalidArgumentException('A valid user ID and token name are required.');
    }

    $plainToken = bin2hex(random_bytes(32));
    (new ApiTokenRepository($pdo))->create((int) $userId, $name, hash('sha256', $plainToken), null);

    fwrite(STDOUT, "Token created. Copy it now; it cannot be retrieved again:\n{$plainToken}\n");
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
