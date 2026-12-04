<?php

declare(strict_types=1);

use App\Repositories\AuditLogRepository;
use App\Repositories\TeacherClassRepository;
use App\Repositories\UserRepository;
use App\Services\AccountService;
use DomainException;
use PHPUnit\Framework\TestCase;

final class AccountServiceTest extends TestCase
{
    private \PDO $pdo;
    private AccountService $service;
    private array $admin;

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

        $insert = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, role)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([
            bin2hex(random_bytes(5)) . '@admin.test',
            password_hash('admin-password-123', PASSWORD_DEFAULT),
            'Test',
            'Admin',
            'admin',
        ]);
        $this->admin = ['id' => (int) $this->pdo->lastInsertId(), 'role' => 'admin'];

        $this->service = new AccountService(
            $this->pdo,
            new UserRepository($this->pdo),
            new TeacherClassRepository($this->pdo),
            new AuditLogRepository($this->pdo)
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->admin['id'])) {
            $delete = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $delete->execute([$this->admin['id']]);
        }
    }

    public function testAdministratorCanCreateTeacherAndAssignClass(): void
    {
        $suffix = bin2hex(random_bytes(5));
        $teacherId = $this->service->create($this->admin, [
            'email' => "teacher-{$suffix}@test.local",
            'role' => 'teacher',
            'password' => 'initial-password-123',
            'first_name' => 'Created',
            'last_name' => 'Teacher',
            'class_name' => '4C',
        ]);

        $assignment = $this->pdo->prepare(
            'SELECT COUNT(*) FROM teacher_class_assignments WHERE teacher_id = ? AND class_name = ?'
        );
        $assignment->execute([$teacherId, '4C']);
        self::assertSame(1, (int) $assignment->fetchColumn());

        $delete = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        $delete->execute([$teacherId]);
    }

    public function testNonAdministratorCannotCreateAccount(): void
    {
        $this->expectException(DomainException::class);
        $this->service->create(['id' => 999, 'role' => 'teacher'], [
            'email' => 'blocked@test.local',
            'role' => 'student',
            'password' => 'initial-password-123',
            'first_name' => 'Blocked',
            'last_name' => 'Account',
            'class_name' => '4C',
        ]);
    }

    public function testAdministratorCanChangeOwnPassword(): void
    {
        $this->service->changePassword($this->admin, 'admin-password-123', 'new-admin-password-123');

        $query = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $query->execute([$this->admin['id']]);
        self::assertTrue(password_verify('new-admin-password-123', (string) $query->fetchColumn()));
    }
}
