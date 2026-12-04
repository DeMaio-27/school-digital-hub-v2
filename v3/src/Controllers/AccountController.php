<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ApiTokenRepository;
use App\Repositories\AuditLogRepository;
use App\Repositories\TeacherClassRepository;
use App\Repositories\UserRepository;
use App\Services\AccountService;
use PDO;

final class AccountController
{
    private readonly AccountService $service;
    private readonly UserRepository $users;
    private readonly ApiTokenRepository $tokens;
    public function __construct(PDO $pdo)
    {
        $this->users = new UserRepository($pdo);
        $this->tokens = new ApiTokenRepository($pdo);
        $this->service = new AccountService(
            $pdo,
            $this->users,
            $this->tokens,
            new TeacherClassRepository($pdo),
            new AuditLogRepository($pdo)
        );
    }
    /** @param array<string, mixed> $actor
     *  @param array<string, mixed> $input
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
    /** @param array<string, mixed> $actor */
    public function setActive(array $actor, int $userId, bool $active): void
    {
        $this->service->setActive($actor, $userId, $active);
    }
    /** @param array<string, mixed> $actor */
    public function revokeApiToken(array $actor, int $tokenId): void
    {
        $this->service->revokeApiToken($actor, $tokenId);
    }
    /** @return list<array<string, mixed>> */
    public function index(): array
    {
        return $this->users->listAll();
    }
    /** @return list<array<string, mixed>> */
    public function tokens(): array
    {
        return $this->tokens->listAll();
    }
}
