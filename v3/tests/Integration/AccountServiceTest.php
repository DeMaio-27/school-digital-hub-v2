<?php

declare(strict_types=1);

use App\Repositories\ApiTokenRepository;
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
    private ApiTokenRepository $tokens;
    private array $admin;
    /** @var list<int> */
    private array $createdUsers = [];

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
        $this->tokens = new ApiTokenRepository($this->pdo);
        $this->service = new AccountService(
            $this->pdo,
            new UserRepository($this->pdo),
            $this->tokens,
            new TeacherClassRepository($this->pdo),
            new AuditLogRepository($this->pdo)
        );
    }

    protected function tearDown(): void
    {
        $delete = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        foreach ($this->createdUsers as $userId) {
            $delete->execute([$userId]);
        }
        if (isset($this->admin['id'])) {
            $delete->execute([$this->admin['id']]);
        }
    }

    /** @param array<string, mixed> $data */
    private function createUser(array $data): int
    {
        $suffix = bin2hex(random_bytes(5));
        $id = $this->service->create($this->admin, array_merge([
            'email' => "created-{$suffix}@test.local",
            'role' => 'teacher',
            'password' => 'initial-password-123',
            'first_name' => 'Created',
            'last_name' => 'User',
        ], $data));
        $this->createdUsers[] = $id;
        return $id;
    }

    public function testAdministratorCanCreateTeacherAndAssignClass(): void
    {
        $teacherId = $this->createUser(['class_name' => '4C']);
        $assignment = $this->pdo->prepare(
            'SELECT COUNT(*) FROM teacher_class_assignments WHERE teacher_id = ? AND class_name = ?'
        );
        $assignment->execute([$teacherId, '4C']);

        self::assertSame(1, (int) $assignment->fetchColumn());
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

    public function testDeactivationRevokesTokensAndReactivationDoesNotRestoreThem(): void
    {
        $userId = $this->createUser([]);
        $hash = hash('sha256', bin2hex(random_bytes(32)));
        $this->tokens->create($userId, 'lifecycle-token', $hash, null);

        $this->service->setActive($this->admin, $userId, false);

        $user = (new UserRepository($this->pdo))->findById($userId);
        self::assertSame(0, (int) $user['active']);
        self::assertNull($this->tokens->findActive($hash));

        $this->service->setActive($this->admin, $userId, true);
        $user = (new UserRepository($this->pdo))->findById($userId);
        self::assertSame(1, (int) $user['active']);
        self::assertNull($this->tokens->findActive($hash));
    }

    public function testAdministratorCannotDeactivateOwnAccount(): void
    {
        $this->expectException(DomainException::class);
        $this->service->setActive($this->admin, (int) $this->admin['id'], false);
    }

    public function testNonAdministratorCannotDeactivateAnAccountOrRevokeAToken(): void
    {
        $userId = $this->createUser([]);
        $hash = hash('sha256', bin2hex(random_bytes(32)));
        $tokenId = $this->tokens->create($userId, 'role-test', $hash, null);
        $actor = ['id' => $userId, 'role' => 'teacher'];

        try {
            $this->service->setActive($actor, (int) $this->admin['id'], false);
            self::fail('Expected account deactivation to be rejected.');
        } catch (DomainException $exception) {
            self::assertSame('Administrator privileges are required.', $exception->getMessage());
        }

        $this->expectException(DomainException::class);
        $this->service->revokeApiToken($actor, $tokenId);
    }

    public function testAdministratorCanRevokeAnIndividualToken(): void
    {
        $hash = hash('sha256', bin2hex(random_bytes(32)));
        $tokenId = $this->tokens->create((int) $this->admin['id'], 'manual-revoke-test', $hash, null);

        $this->service->revokeApiToken($this->admin, $tokenId);

        self::assertNull($this->tokens->findActive($hash));
    }

    public function testLastActiveAdministratorCannotBeDeactivated(): void
    {
        $insert = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, role)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([
            bin2hex(random_bytes(5)) . '@last-admin.test',
            password_hash('another-admin-password', PASSWORD_DEFAULT),
            'Other',
            'Administrator',
            'admin',
        ]);
        $lastAdminId = (int) $this->pdo->lastInsertId();

        $activeAdminIds = $this->pdo->query(
            "SELECT id FROM users WHERE role = 'admin' AND active = 1"
        )->fetchAll(\PDO::FETCH_COLUMN);
        $disableAdmins = $this->pdo->prepare(
            "UPDATE users SET active = 0 WHERE role = 'admin' AND id <> ?"
        );
        $disableAdmins->execute([$lastAdminId]);

        try {
            $this->service->setActive($this->admin, $lastAdminId, false);
            self::fail('The last active administrator must remain enabled.');
        } catch (DomainException $exception) {
            self::assertSame(
                'The last active administrator cannot be deactivated.',
                $exception->getMessage()
            );
        } finally {
            $restore = $this->pdo->prepare('UPDATE users SET active = 1 WHERE id = ?');
            foreach ($activeAdminIds as $adminId) {
                $restore->execute([(int) $adminId]);
            }
            $delete = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $delete->execute([$lastAdminId]);
        }
    }

}
