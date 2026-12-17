<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AuditLogRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\SchoolRepository;
use App\Repositories\StudentRepository;
use DomainException;
use PDO;

final class SchoolService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly SchoolRepository $school,
        private readonly StudentRepository $students,
        private readonly AuthorizationService $authorization,
        private readonly AuditLogRepository $auditLog,
        private readonly NotificationRepository $notifications
    ) {}

    /** @param array<string, mixed> $user
     *  @return array{average: mixed, presences: mixed, student_count: mixed, upcoming: list<array<string, mixed>>}
     */
    public function dashboard(array $user): array
    {
        return $this->school->dashboard($user);
    }

    /** @return list<array<string, mixed>> */
    public function grades(int $studentId): array
    {
        return $this->school->studentGrades($studentId);
    }

    /** @return list<array<string, mixed>> */
    public function attendance(int $studentId): array
    {
        return $this->school->studentAttendance($studentId);
    }

    /** @return list<array<string, mixed>> */
    public function assessments(string $className): array
    {
        return $this->school->studentAssessments($className);
    }

    /** @param array<string, mixed> $actor
     *  @return array{students: list<array<string, mixed>>, subjects: list<array<string, mixed>>, grades: list<array<string, mixed>>, attendance: list<array<string, mixed>>, assessments: list<array<string, mixed>>}
     */
    public function managementData(array $actor): array
    {
        $data = $this->school->managementData($actor);
        if (($actor['role'] ?? null) === 'teacher') {
            $allowedClasses = $this->school->teacherClasses((int) $actor['id']);
            $data['students'] = array_values(array_filter(
                $data['students'],
                static fn (array $student): bool => in_array($student['class_name'], $allowedClasses, true)
            ));
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function createAttendance(array $actor, array $input): int
    {
        $student = $this->students->findActiveStudent((int) ($input['student_id'] ?? 0));
        if ($student === null) {
            throw new DomainException('Studente non trovato.');
        }
        $this->authorization->assertCanManageStudent($actor, $student);

        $status = (string) ($input['status'] ?? '');
        if (!in_array($status, ['present', 'absent', 'excused'], true)) {
            throw new DomainException('Stato della presenza non valido.');
        }
        $date = (string) ($input['attendance_date'] ?? '');
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new DomainException('Data della presenza non valida.');
        }
        $note = trim((string) ($input['note'] ?? ''));
        if (mb_strlen($note) > 500) {
            throw new DomainException('La nota può avere al massimo 500 caratteri.');
        }

        $this->pdo->beginTransaction();
        try {
            $id = $this->school->createAttendance([
                'student_id' => (int) $student['id'],
                'teacher_id' => (int) $actor['id'],
                'attendance_date' => $date,
                'status' => $status,
                'note' => $note,
            ]);
            $this->auditLog->record((int) $actor['id'], 'attendance.updated', 'attendance', $id, [
                'student_id' => (int) $student['id'],
                'class_name' => $student['class_name'],
                'status' => $status,
            ]);
            $this->notifications->create(
                (int) $student['id'],
                'attendance.updated',
                'Presenza aggiornata',
                'Il tuo registro presenze è stato aggiornato.'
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

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function createAssessment(array $actor, array $input): int
    {
        $className = trim((string) ($input['class_name'] ?? ''));
        if ($className === '' || mb_strlen($className) > 30) {
            throw new DomainException('La classe è obbligatoria e può avere al massimo 30 caratteri.');
        }
        $this->authorization->assertCanManageClass($actor, $className);

        $subjectId = filter_var($input['subject_id'] ?? null, FILTER_VALIDATE_INT);
        if ($subjectId === false || $subjectId < 1) {
            throw new DomainException('Seleziona una materia valida.');
        }
        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 180) {
            throw new DomainException('Il titolo della verifica è obbligatorio e può avere al massimo 180 caratteri.');
        }
        $date = (string) ($input['due_date'] ?? '');
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new DomainException('Data della verifica non valida.');
        }

        $this->pdo->beginTransaction();
        try {
            $id = $this->school->createAssessment([
                'class_name' => $className,
                'subject_id' => $subjectId,
                'teacher_id' => (int) $actor['id'],
                'title' => $title,
                'due_date' => $date,
                'details' => trim((string) ($input['details'] ?? '')),
            ]);
            $this->auditLog->record((int) $actor['id'], 'assessment.created', 'assessment', $id, [
                'class_name' => $className,
                'subject_id' => $subjectId,
            ]);
            foreach ($this->school->studentIdsInClass($className) as $studentId) {
                $this->notifications->create(
                    $studentId,
                    'assessment.created',
                    'Nuova verifica pubblicata',
                    $title . ' · ' . $date
                );
            }
            $this->pdo->commit();

            return $id;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $actor
     * @param array<string, mixed> $input
     */
    public function sendMessage(array $actor, array $input): int
    {
        $recipientId = filter_var($input['recipient_id'] ?? null, FILTER_VALIDATE_INT);
        $subject = trim((string) ($input['subject'] ?? ''));
        $body = trim((string) ($input['body'] ?? ''));
        if ($recipientId === false || $recipientId < 1 || $recipientId === (int) $actor['id']
            || !$this->school->isActiveUser($recipientId)) {
            throw new DomainException('Seleziona un destinatario valido.');
        }
        if ($subject === '' || mb_strlen($subject) > 180 || $body === '') {
            throw new DomainException('Oggetto e testo del messaggio sono obbligatori.');
        }

        $this->pdo->beginTransaction();
        try {
            $id = $this->school->sendMessage([
                'sender_id' => (int) $actor['id'],
                'recipient_id' => $recipientId,
                'subject' => $subject,
                'body' => $body,
            ]);
            $this->auditLog->record((int) $actor['id'], 'message.sent', 'message', $id, [
                'recipient_id' => $recipientId,
            ]);
            $this->notifications->create($recipientId, 'message.received', 'Nuovo messaggio', $subject);
            $this->pdo->commit();

            return $id;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @param array<string, mixed> $actor
     *  @return array{messages: list<array<string, mixed>>, recipients: list<array<string, mixed>>}
     */
    public function inbox(array $actor): array
    {
        $userId = (int) $actor['id'];

        return [
            'messages' => $this->school->inbox($userId),
            'recipients' => $this->school->recipients($userId),
        ];
    }

    public function markMessageRead(int $messageId, int $userId): bool
    {
        return $this->school->markMessageRead($messageId, $userId);
    }
}
