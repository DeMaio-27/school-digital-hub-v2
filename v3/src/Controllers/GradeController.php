<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AuditLogRepository;
use App\Repositories\GradeRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\StudentRepository;
use App\Repositories\TeacherClassRepository;
use App\Services\AuthorizationService;
use App\Services\GradeService;
use PDO;

final class GradeController
{
    private readonly GradeService $service;

    public function __construct(PDO $pdo)
    {
        $this->service = new GradeService(
            $pdo,
            new GradeRepository($pdo),
            new StudentRepository($pdo),
            new AuthorizationService(new TeacherClassRepository($pdo)),
            new AuditLogRepository($pdo),
            new NotificationRepository($pdo)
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
}
