<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Services\AuthenticationService;
use PDO;

final class AuthenticationController
{
    private readonly AuthenticationService $service;

    public function __construct(PDO $pdo)
    {
        $this->service = new AuthenticationService(new UserRepository($pdo));
    }

    /** @return array<string, mixed>|null */
    public function authenticate(string $email, string $password): ?array
    {
        return $this->service->authenticate($email, $password);
    }
}
