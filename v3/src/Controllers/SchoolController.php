<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AuditLogRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\SchoolRepository;
use App\Repositories\StudentRepository;
use App\Repositories\TeacherClassRepository;
use App\Services\AuthorizationService;
use App\Services\SchoolService;
use PDO;

final class SchoolController
{
    private readonly SchoolService $service;

    public function __construct(PDO $pdo)
    {
        $this->service = new SchoolService(
            $pdo,
            new SchoolRepository($pdo),
            new StudentRepository($pdo),
            new AuthorizationService(new TeacherClassRepository($pdo)),
            new AuditLogRepository($pdo),
            new NotificationRepository($pdo)
        );
    }

    /** @param array<string, mixed> $user
     *  @return array{average: mixed, presences: mixed, student_count: mixed, upcoming: list<array<string, mixed>>}
     */
    public function dashboard(array $user): array
    {
        return $this->service->dashboard($user);
    }

    /** @return list<array<string, mixed>> */
    public function grades(int $studentId): array
    {
        return $this->service->grades($studentId);
    }

    /** @return list<array<string, mixed>> */
    public function attendance(int $studentId): array
    {
        return $this->service->attendance($studentId);
    }

    /** @return list<array<string, mixed>> */
    public function assessments(string $className): array
    {
        return $this->service->assessments($className);
    }

    /** @param array<string, mixed> $actor
     *  @return array{students: list<array<string, mixed>>, subjects: list<array<string, mixed>>, grades: list<array<string, mixed>>, attendance: list<array<string, mixed>>, assessments: list<array<string, mixed>>}
     */
    public function managementData(array $actor): array
    {
        return $this->service->managementData($actor);
    }

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function createAttendance(array $actor, array $input): int
    {
        return $this->service->createAttendance($actor, $input);
    }

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function createAssessment(array $actor, array $input): int
    {
        return $this->service->createAssessment($actor, $input);
    }

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function sendMessage(array $actor, array $input): int
    {
        return $this->service->sendMessage($actor, $input);
    }

    /** @param array<string, mixed> $actor
     *  @return array{messages: list<array<string, mixed>>, recipients: list<array<string, mixed>>}
     */
    public function inbox(array $actor): array
    {
        return $this->service->inbox($actor);
    }

    public function markMessageRead(int $messageId, int $userId): bool
    {
        return $this->service->markMessageRead($messageId, $userId);
    }
}
