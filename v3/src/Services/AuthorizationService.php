<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\TeacherClassRepository;
use DomainException;

final class AuthorizationService
{
    public function __construct(private readonly TeacherClassRepository $assignments) {}

    /** @param array<string, mixed> $actor */
    public function assertCanManageClass(array $actor, string $className): void
    {
        if (($actor['role'] ?? null) === 'admin') {
            return;
        }

        if (($actor['role'] ?? null) !== 'teacher'
            || !$this->assignments->teacherHasClass((int) $actor['id'], $className)) {
            throw new DomainException('Non sei assegnato a questa classe.');
        }
    }

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $student
     */
    public function assertCanManageStudent(array $actor, array $student): void
    {
        if (($student['role'] ?? null) !== 'student') {
            throw new DomainException("L'account selezionato non è uno studente.");
        }

        $className = (string) ($student['class_name'] ?? '');
        if ($className === '') {
            throw new DomainException('Lo studente non è assegnato a una classe.');
        }

        $this->assertCanManageClass($actor, $className);
    }
}
