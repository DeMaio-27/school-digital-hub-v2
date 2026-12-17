<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AuditLogRepository;
use App\Repositories\GradeRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\StudentRepository;
use DomainException;
use PDO;

final class GradeService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly GradeRepository $grades,
        private readonly StudentRepository $students,
        private readonly AuthorizationService $authorization,
        private readonly AuditLogRepository $auditLog,
        private readonly NotificationRepository $notifications
    ) {}

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function create(array $actor, array $input): int
    {
        $student = $this->students->findActiveStudent((int) ($input['student_id'] ?? 0));
        if ($student === null) {
            throw new DomainException('Studente non trovato.');
        }

        $this->authorization->assertCanManageStudent($actor, $student);

        $grade = filter_var($input['grade'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($grade === false || $grade < 1 || $grade > 10) {
            throw new DomainException('Il voto deve essere compreso tra 1 e 10.');
        }

        $kind = (string) ($input['kind'] ?? '');
        if (!in_array($kind, ['written', 'oral', 'practical'], true)) {
            throw new DomainException('Tipo di voto non valido.');
        }

        $date = (string) ($input['graded_on'] ?? '');
        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
            throw new DomainException('Data del voto non valida.');
        }

        $subjectId = filter_var($input['subject_id'] ?? null, FILTER_VALIDATE_INT);
        if ($subjectId === false || $subjectId < 1) {
            throw new DomainException('Seleziona una materia valida.');
        }

        $notes = trim((string) ($input['notes'] ?? ''));
        if (mb_strlen($notes) > 500) {
            throw new DomainException('Le note possono avere al massimo 500 caratteri.');
        }

        $this->pdo->beginTransaction();
        try {
            $id = $this->grades->create([
                'student_id' => (int) $student['id'],
                'teacher_id' => (int) $actor['id'],
                'subject_id' => $subjectId,
                'grade' => $grade,
                'kind' => $kind,
                'notes' => $notes,
                'graded_on' => $date,
            ]);
            $this->auditLog->record((int) $actor['id'], 'grade.created', 'grade', $id, [
                'student_id' => (int) $student['id'],
                'class_name' => $student['class_name'],
            ]);
            $this->notifications->create(
                (int) $student['id'],
                'grade.created',
                'Nuovo voto pubblicato',
                'Nella tua area studente è disponibile un nuovo voto.'
            );
            $this->pdo->commit();

            return $id;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
