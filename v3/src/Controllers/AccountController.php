<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AuditLogRepository;
use App\Repositories\UserRepository;
use App\Services\AccountService;
use PDO;

final class AccountController
{
    private readonly AccountService $service;

    public function __construct(PDO $pdo)
    {
        $this->service = new AccountService(
            new UserRepository($pdo),
            new AuditLogRepository($pdo)
        );
    }

    public function create(array $actor, array $input): int
    {
        return $this->service->create($actor, $input);
    }
}
