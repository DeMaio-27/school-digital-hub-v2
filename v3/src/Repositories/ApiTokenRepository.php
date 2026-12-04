<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ApiTokenRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $userId, string $name, string $tokenHash, ?string $expiresAt): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO api_tokens (user_id, name, token_hash, expires_at)
             VALUES (:user_id, :name, :token_hash, :expires_at)'
        );
        $statement->execute([
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function findActive(string $tokenHash): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT t.id AS token_id, t.user_id, u.email, u.first_name, u.last_name,
                    u.role, u.class_name
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash
               AND t.revoked_at IS NULL
               AND (t.expires_at IS NULL OR t.expires_at > NOW())
               AND u.active = 1
             LIMIT 1'
        );
        $statement->execute(['token_hash' => $tokenHash]);
        $token = $statement->fetch(PDO::FETCH_ASSOC);

        return $token === false ? null : $token;
    }

    public function touch(int $tokenId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE api_tokens SET last_used_at = NOW() WHERE id = :id'
        );
        $statement->execute(['id' => $tokenId]);
    }
}
