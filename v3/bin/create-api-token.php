<?php

declare(strict_types=1);

use App\Database\ConnectionFactory;
use App\Repositories\ApiTokenRepository;
use App\Repositories\UserRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

if (PHP_SAPI !== 'cli' || $argc < 3) {
    fwrite(STDERR, "Usage: php bin/create-api-token.php <user-id> <token-name> [validity-days: 1-365]\n");
    exit(2);
}

$configFile = dirname(__DIR__) . '/config.local.php';
$config = require (is_file($configFile) ? $configFile : dirname(__DIR__) . '/config.php');

try {
    $pdo = ConnectionFactory::create($config);
    $userId = filter_var($argv[1], FILTER_VALIDATE_INT);
    $name = trim($argv[2]);
    $validityDays = filter_var($argv[3] ?? '90', FILTER_VALIDATE_INT);

    if ($userId === false || $userId < 1 || $name === '' || strlen($name) > 100) {
        throw new InvalidArgumentException('A valid user ID and a token name (1-100 characters) are required.');
    }
    if ($validityDays === false || $validityDays < 1 || $validityDays > 365) {
        throw new InvalidArgumentException('Token validity must be between 1 and 365 days.');
    }

    $user = (new UserRepository($pdo))->findById((int) $userId);
    if ($user === null || (int) $user['active'] !== 1) {
        throw new InvalidArgumentException('The token owner must be an existing active user.');
    }

    $plainToken = bin2hex(random_bytes(32));
    $expiresAt = (new DateTimeImmutable('now'))
        ->modify('+' . $validityDays . ' days')
        ->format('Y-m-d H:i:s');

    (new ApiTokenRepository($pdo))->create(
        (int) $userId,
        $name,
        hash('sha256', $plainToken),
        $expiresAt
    );

    fwrite(STDOUT, "Token created; copy it now because it cannot be retrieved again.\n");
    fwrite(STDOUT, "Expires at: {$expiresAt}\n");
    fwrite(STDOUT, "{$plainToken}\n");
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
