<?php

declare(strict_types=1);

use App\Repositories\AuditLogRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\SchoolRepository;
use App\Repositories\StudentRepository;
use App\Repositories\TeacherClassRepository;
use App\Services\AuthorizationService;
use App\Services\SchoolService;
use DomainException;
use PHPUnit\Framework\TestCase;

final class SchoolServiceTest extends TestCase
{
    private \PDO $pdo;
    private SchoolService $service;
    private array $teacher;
    private array $student;
    private array $otherStudent;
    private array $recipient;
    private int $subjectId;

    protected function setUp(): void
    {
        $host = getenv('SDH_TEST_DB_HOST') ?: '127.0.0.1';
        $database = getenv('SDH_TEST_DB_NAME') ?: 'school_hub_test';
        $user = getenv('SDH_TEST_DB_USER') ?: 'root';
        $password = getenv('SDH_TEST_DB_PASS') ?: 'root';

        $this->pdo = new \PDO(
            "mysql:host={$host};dbname={$database};charset=utf8mb4",
            $user,
            $password,
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]
        );

        $suffix = bin2hex(random_bytes(5));
        $insert = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, role, class_name)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insert->execute(["teacher-{$suffix}@test.local", password_hash('test-password-123', PASSWORD_DEFAULT), 'Test', 'Teacher', 'teacher', null]);
        $this->teacher = ['id' => (int) $this->pdo->lastInsertId(), 'role' => 'teacher'];
        $insert->execute(["student-{$suffix}@test.local", password_hash('test-password-123', PASSWORD_DEFAULT), 'Test', 'Student', 'student', '5B']);
        $this->student = ['id' => (int) $this->pdo->lastInsertId(), 'role' => 'student', 'class_name' => '5B'];
        $insert->execute(["other-{$suffix}@test.local", password_hash('test-password-123', PASSWORD_DEFAULT), 'Other', 'Student', 'student', '2A']);
        $this->otherStudent = ['id' => (int) $this->pdo->lastInsertId(), 'role' => 'student', 'class_name' => '2A'];
        $insert->execute(["recipient-{$suffix}@test.local", password_hash('test-password-123', PASSWORD_DEFAULT), 'Other', 'Teacher', 'teacher', null]);
        $this->recipient = ['id' => (int) $this->pdo->lastInsertId(), 'role' => 'teacher'];

        $subject = $this->pdo->prepare('INSERT INTO subjects (name) VALUES (?)');
        $subject->execute(["School test subject {$suffix}"]);
        $this->subjectId = (int) $this->pdo->lastInsertId();

        $assignment = $this->pdo->prepare(
            'INSERT INTO teacher_class_assignments (teacher_id, class_name) VALUES (?, ?)'
        );
        $assignment->execute([$this->teacher['id'], '5B']);

        $this->service = new SchoolService(
            $this->pdo,
            new SchoolRepository($this->pdo),
            new StudentRepository($this->pdo),
            new AuthorizationService(new TeacherClassRepository($this->pdo)),
            new AuditLogRepository($this->pdo),
            new NotificationRepository($this->pdo)
        );
    }

    protected function tearDown(): void
    {
        if (!isset($this->pdo)) {
            return;
        }

        $ids = [
            $this->teacher['id'] ?? 0,
            $this->student['id'] ?? 0,
            $this->otherStudent['id'] ?? 0,
            $this->recipient['id'] ?? 0,
        ];
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids !== []) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $cleanup = [
                ["DELETE FROM grades WHERE student_id IN ({$placeholders}) OR teacher_id IN ({$placeholders})", [...$ids, ...$ids]],
                ["DELETE FROM attendance WHERE student_id IN ({$placeholders}) OR teacher_id IN ({$placeholders})", [...$ids, ...$ids]],
                ["DELETE FROM assessments WHERE teacher_id IN ({$placeholders})", $ids],
                ["DELETE FROM messages WHERE sender_id IN ({$placeholders}) OR recipient_id IN ({$placeholders})", [...$ids, ...$ids]],
            ];
            foreach ($cleanup as [$sql, $parameters]) {
                $statement = $this->pdo->prepare($sql);
                $statement->execute($parameters);
            }
            $delete = $this->pdo->prepare("DELETE FROM users WHERE id IN ({$placeholders})");
            $delete->execute($ids);
        }

        if (isset($this->subjectId)) {
            $delete = $this->pdo->prepare('DELETE FROM subjects WHERE id = ?');
            $delete->execute([$this->subjectId]);
        }
    }

    public function testTeacherCanCreateAttendanceForAssignedClass(): void
    {
        $this->service->createAttendance($this->teacher, [
            'student_id' => $this->student['id'],
            'attendance_date' => date('Y-m-d'),
            'status' => 'present',
            'note' => 'Integration test',
        ]);

        $query = $this->pdo->prepare('SELECT status FROM attendance WHERE student_id = ?');
        $query->execute([$this->student['id']]);
        self::assertSame('present', $query->fetchColumn());

        $notification = $this->pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'attendance.updated'");
        $notification->execute([$this->student['id']]);
        self::assertSame(1, (int) $notification->fetchColumn());
    }

    public function testTeacherCannotCreateAttendanceForUnassignedClass(): void
    {
        $this->expectException(DomainException::class);
        $this->service->createAttendance($this->teacher, [
            'student_id' => $this->otherStudent['id'],
            'attendance_date' => date('Y-m-d'),
            'status' => 'absent',
        ]);
    }

    public function testTeacherCannotPublishAssessmentForUnassignedClass(): void
    {
        $this->expectException(DomainException::class);
        $this->service->createAssessment($this->teacher, [
            'class_name' => '2A',
            'subject_id' => $this->subjectId,
            'title' => 'Unauthorized assessment',
            'due_date' => date('Y-m-d'),
        ]);
    }

    public function testTeacherCanPublishAssessmentAndNotifyClass(): void
    {
        $this->service->createAssessment($this->teacher, [
            'class_name' => '5B',
            'subject_id' => $this->subjectId,
            'title' => 'Integration assessment',
            'due_date' => date('Y-m-d'),
        ]);

        $notification = $this->pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'assessment.created'");
        $notification->execute([$this->student['id']]);
        self::assertSame(1, (int) $notification->fetchColumn());
    }

    public function testMessageCreatesInboxRecordAndNotification(): void
    {
        $this->service->sendMessage($this->teacher, [
            'recipient_id' => $this->recipient['id'],
            'subject' => 'Test message',
            'body' => 'Hello from integration tests',
        ]);

        $message = $this->pdo->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND recipient_id = ?');
        $message->execute([$this->teacher['id'], $this->recipient['id']]);
        self::assertSame(1, (int) $message->fetchColumn());

        $notification = $this->pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'message.received'");
        $notification->execute([$this->recipient['id']]);
        self::assertSame(1, (int) $notification->fetchColumn());
    }

    public function testMessageReadCanOnlyBeAppliedByRecipient(): void
    {
        $messageId = $this->service->sendMessage($this->teacher, [
            'recipient_id' => $this->recipient['id'],
            'subject' => 'Read test',
            'body' => 'Mark this as read',
        ]);

        self::assertFalse($this->service->markMessageRead($messageId, (int) $this->teacher['id']));
        self::assertTrue($this->service->markMessageRead($messageId, (int) $this->recipient['id']));
    }
}
