<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AuditLogRepository;
use App\Repositories\TeacherClassRepository;
use App\Repositories\UserRepository;
use App\Services\AccountService;
use PDO;

final class AccountController
{
    private readonly AccountService $service;
    private readonly UserRepository $users;

    public function __construct(PDO $pdo)
    {
        $this->users = new UserRepository($pdo);
        $this->service = new AccountService(
            $pdo,
            $this->users,
            new TeacherClassRepository($pdo),
            new AuditLogRepository($pdo)
        );
    }

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function create(array $actor, array $input): int
    {
        return $this->service->create($actor, $input);
    }

    /** @param array<string, mixed> $actor */
    public function assignTeacher(array $actor, int $teacherId, string $className): void
    {
        $this->service->assignTeacherToClass($actor, $teacherId, $className);
    }

    /** @param array<string, mixed> $actor */
    public function changePassword(array $actor, string $currentPassword, string $newPassword): void
    {
        $this->service->changePassword($actor, $currentPassword, $newPassword);
    }

    /** @return list<array<string, mixed>> */
    public function index(): array
    {
        return $this->users->listAll();
    }
}
