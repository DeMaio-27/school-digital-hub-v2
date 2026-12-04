<?php

declare(strict_types=1);

use App\Repositories\UserRepository;
use App\Services\AuthenticationService;
use PHPUnit\Framework\TestCase;

final class AuthenticationServiceTest extends TestCase
{
    private \PDO $pdo;
    private AuthenticationService $service;
    private int $userId;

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
            bin2hex(random_bytes(5)) . '@auth.test',
            password_hash('correct-password-123', PASSWORD_DEFAULT),
            'Auth',
            'Test',
            'student',
        ]);
        $this->userId = (int) $this->pdo->lastInsertId();
        $this->service = new AuthenticationService(new UserRepository($this->pdo));
    }

    protected function tearDown(): void
    {
        if (isset($this->userId)) {
            $delete = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $delete->execute([$this->userId]);
        }
    }

    public function testInvalidPasswordIsRejected(): void
    {
        $statement = $this->pdo->prepare('SELECT email FROM users WHERE id = ?');
        $statement->execute([$this->userId]);

        self::assertNull($this->service->authenticate((string) $statement->fetchColumn(), 'incorrect-password'));
    }

    public function testValidCredentialsReturnUserWithoutPasswordHashAndUpdateLastLogin(): void
    {
        $statement = $this->pdo->prepare('SELECT email FROM users WHERE id = ?');
        $statement->execute([$this->userId]);
        $user = $this->service->authenticate((string) $statement->fetchColumn(), 'correct-password-123');

        self::assertNotNull($user);
        self::assertSame($this->userId, (int) $user['id']);
        self::assertArrayNotHasKey('password_hash', $user);

        $lastLogin = $this->pdo->prepare('SELECT last_login_at FROM users WHERE id = ?');
        $lastLogin->execute([$this->userId]);
        self::assertNotFalse($lastLogin->fetchColumn());
    }

    public function testDeactivatedAccountCannotAuthenticate(): void
    {
        $statement = $this->pdo->prepare('SELECT email FROM users WHERE id = ?');
        $statement->execute([$this->userId]);
        $email = (string) $statement->fetchColumn();
        $disable = $this->pdo->prepare('UPDATE users SET active = 0 WHERE id = ?');
        $disable->execute([$this->userId]);

        self::assertNull($this->service->authenticate($email, 'correct-password-123'));
    }
}
