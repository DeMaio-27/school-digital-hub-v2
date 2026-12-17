<?php
declare(strict_types=1);

use App\Database\ConnectionFactory;
use App\Repositories\ApiTokenRepository;
use App\Repositories\NotificationRepository;

require dirname(__DIR__) . '/vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}

$configFile = dirname(__DIR__) . '/config.local.php';
$config = require (is_file($configFile) ? $configFile : dirname(__DIR__) . '/config.php');

try {
    $pdo = ConnectionFactory::create($config);
    // Some Apache/FastCGI setups only expose the header after an internal redirect.
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $authorization, $matches) !== 1) {
        respond(401, ['error' => 'unauthorized']);
    }

    $tokens = new ApiTokenRepository($pdo);
    $token = $tokens->findActive(hash('sha256', $matches[1]));
    if ($token === null) {
        respond(401, ['error' => 'unauthorized']);
    }
    $tokens->touch((int) $token['token_id']);

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($method === 'GET' && str_ends_with((string) $path, '/api/v1/me')) {
        respond(200, [
            'data' => [
                'id' => (int) $token['user_id'],
                'email' => $token['email'],
                'first_name' => $token['first_name'],
                'last_name' => $token['last_name'],
                'role' => $token['role'],
                'class_name' => $token['class_name'],
            ],
        ]);
    }

    if ($method === 'GET' && str_ends_with((string) $path, '/api/v1/notifications')) {
        $notifications = (new NotificationRepository($pdo))->listUnread((int) $token['user_id']);
        respond(200, ['data' => $notifications]);
    }

    respond(404, ['error' => 'not_found']);
} catch (Throwable $exception) {
    error_log(sprintf('[school-digital-hub api] %s: %s', $exception::class, $exception->getMessage()));
    respond(500, ['error' => 'internal_server_error']);
}
