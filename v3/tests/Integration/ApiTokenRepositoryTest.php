<?php

declare(strict_types=1);

use App\Repositories\ApiTokenRepository;
use PHPUnit\Framework\TestCase;

final class ApiTokenRepositoryTest extends TestCase
{
    private \PDO $pdo;
    private ApiTokenRepository $tokens;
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
            bin2hex(random_bytes(5)) . '@token.test',
            password_hash('token-test-password', PASSWORD_DEFAULT),
            'Token',
            'Test',
            'student',
        ]);
        $this->userId = (int) $this->pdo->lastInsertId();
        $this->tokens = new ApiTokenRepository($this->pdo);
    }

    protected function tearDown(): void
    {
        if (isset($this->userId)) {
            $delete = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
            $delete->execute([$this->userId]);
        }
    }

    public function testValidTokenHashResolvesOnlyItsActiveOwner(): void
    {
        $hash = hash('sha256', bin2hex(random_bytes(32)));
        $tokenId = $this->tokens->create($this->userId, 'valid-test', $hash, null);

        $resolved = $this->tokens->findActive($hash);

        self::assertNotNull($resolved);
        self::assertSame($tokenId, (int) $resolved['token_id']);
        self::assertSame($this->userId, (int) $resolved['user_id']);
    }

    public function testUnknownAndRevokedTokensAreRejected(): void
    {
        self::assertNull($this->tokens->findActive(hash('sha256', 'unknown-token')));

        $hash = hash('sha256', bin2hex(random_bytes(32)));
        $tokenId = $this->tokens->create($this->userId, 'revoked-test', $hash, null);

        self::assertTrue($this->tokens->revoke($tokenId));
        self::assertNull($this->tokens->findActive($hash));
        self::assertFalse($this->tokens->revoke($tokenId));
    }

    public function testExpiredTokenIsRejected(): void
    {
        $hash = hash('sha256', bin2hex(random_bytes(32)));
        $this->tokens->create($this->userId, 'expired-test', $hash, '2000-01-01 00:00:00');

        self::assertNull($this->tokens->findActive($hash));
    }

    public function testInactiveAccountCannotUseAnExistingToken(): void
    {
        $hash = hash('sha256', bin2hex(random_bytes(32)));
        $this->tokens->create($this->userId, 'inactive-owner-test', $hash, null);
        $disable = $this->pdo->prepare('UPDATE users SET active = 0 WHERE id = ?');
        $disable->execute([$this->userId]);

        self::assertNull($this->tokens->findActive($hash));
    }

    public function testTokenListingDoesNotExposeTokenHashes(): void
    {
        $this->tokens->create(
            $this->userId,
            'listing-test',
            hash('sha256', bin2hex(random_bytes(32))),
            null
        );

        $rows = $this->tokens->listAll();

        self::assertNotEmpty($rows);
        self::assertArrayNotHasKey('token_hash', $rows[0]);
        self::assertArrayHasKey('is_active', $rows[0]);
    }
}
