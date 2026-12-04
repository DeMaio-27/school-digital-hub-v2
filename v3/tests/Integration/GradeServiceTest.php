<?php

declare(strict_types=1);

use App\Repositories\AuditLogRepository;
use App\Repositories\GradeRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\StudentRepository;
use App\Repositories\TeacherClassRepository;
use App\Services\AuthorizationService;
use App\Services\GradeService;
use PHPUnit\Framework\TestCase;

final class GradeServiceTest extends TestCase
{
    private \PDO $pdo;
    private GradeService $service;
    private array $teacher;
    private array $student;
    private int $subjectId;

    protected function setUp(): void
    {
        $host = getenv('SDH_TEST_DB_HOST') ?: '127.0.0.1';
        $database = getenv('SDH_TEST_DB_NAME') ?: 'school_hub_test';
        $user = getenv('SDH_TEST_DB_USER') ?: 'root';
        $password = getenv('SDH_TEST_DB_PASS') ?: '';

        $this->pdo = new \PDO(
            "mysql:host={$host};dbname={$database};charset=utf8mb4",
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );

        $suffix = bin2hex(random_bytes(5));
        $insertUser = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, role, class_name)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertUser->execute(["teacher-{$suffix}@test.local", password_hash('test-password-123', PASSWORD_DEFAULT), 'Test', 'Teacher', 'teacher', null]);
        $this->teacher = ['id' => (int) $this->pdo->lastInsertId(), 'role' => 'teacher'];
        $insertUser->execute(["student-{$suffix}@test.local", password_hash('test-password-123', PASSWORD_DEFAULT), 'Test', 'Student', 'student', '5B']);
        $this->student = ['id' => (int) $this->pdo->lastInsertId(), 'role' => 'student', 'class_name' => '5B'];

        $subject = $this->pdo->prepare('INSERT INTO subjects (name) VALUES (?)');
        $subject->execute(["Test subject {$suffix}"]);
        $this->subjectId = (int) $this->pdo->lastInsertId();

        $assignment = $this->pdo->prepare(
            'INSERT INTO teacher_class_assignments (teacher_id, class_name) VALUES (?, ?)'
        );
        $assignment->execute([$this->teacher['id'], '5B']);

        $this->service = new GradeService(
            $this->pdo,
            new GradeRepository($this->pdo),
            new StudentRepository($this->pdo),
            new AuthorizationService(new TeacherClassRepository($this->pdo)),
            new AuditLogRepository($this->pdo),
            new NotificationRepository($this->pdo)
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->student['id'])) {
            $deleteStudent = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $deleteStudent->execute([$this->student['id']]);
        }
        if (isset($this->teacher['id'])) {
            $deleteTeacher = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $deleteTeacher->execute([$this->teacher['id']]);
        }
        if (isset($this->subjectId)) {
            $delete = $this->pdo->prepare('DELETE FROM subjects WHERE id = ?');
            $delete->execute([$this->subjectId]);
        }
    }

    public function testTeacherCanCreateGradeForAssignedClassAndSideEffectsArePersisted(): void
    {
        $gradeId = $this->service->create($this->teacher, [
            'student_id' => $this->student['id'],
            'subject_id' => $this->subjectId,
            'grade' => '8.5',
            'kind' => 'oral',
            'notes' => 'Integration test',
            'graded_on' => date('Y-m-d'),
        ]);

        self::assertGreaterThan(0, $gradeId);

        $grade = $this->pdo->prepare('SELECT grade FROM grades WHERE id = ?');
        $grade->execute([$gradeId]);
        self::assertSame('8.50', $grade->fetchColumn());

        $audit = $this->pdo->prepare(
            "SELECT COUNT(*) FROM audit_logs WHERE entity_type = 'grade' AND entity_id = ?"
        );
        $audit->execute([$gradeId]);
        self::assertSame(1, (int) $audit->fetchColumn());

        $notification = $this->pdo->prepare(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'grade.created'"
        );
        $notification->execute([$this->student['id']]);
        self::assertSame(1, (int) $notification->fetchColumn());
    }

    public function testTeacherCannotCreateGradeForUnassignedClass(): void
    {
        $otherStudent = $this->pdo->prepare(
            "INSERT INTO users (email, password_hash, first_name, last_name, role, class_name)
             VALUES (?, ?, 'Other', 'Student', 'student', '2A')"
        );
        $otherStudent->execute([bin2hex(random_bytes(5)) . '@test.local', password_hash('test-password-123', PASSWORD_DEFAULT)]);
        $otherStudentId = (int) $this->pdo->lastInsertId();

        try {
            $this->expectException(\DomainException::class);
            $this->service->create($this->teacher, [
                'student_id' => $otherStudentId,
                'subject_id' => $this->subjectId,
                'grade' => '7',
                'kind' => 'written',
                'graded_on' => date('Y-m-d'),
            ]);
        } finally {
            $delete = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $delete->execute([$otherStudentId]);
        }
    }
}
