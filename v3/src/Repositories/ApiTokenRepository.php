<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ApiTokenRepository
{
    public function __construct(private readonly PDO $pdo) {}
    public function create(int $userId, string $name, string $tokenHash, ?string $expiresAt): int
    {
        $statement = $this->pdo->prepare('INSERT INTO api_tokens (user_id, name, token_hash, expires_at) VALUES (:user_id, :name, :token_hash, :expires_at)');
        $statement->execute(['user_id' => $userId, 'name' => $name, 'token_hash' => $tokenHash, 'expires_at' => $expiresAt]);
        return (int) $this->pdo->lastInsertId();
    }
    /** @return array<string, mixed>|null */
    public function findActive(string $tokenHash): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT t.id AS token_id, t.user_id, u.email, u.first_name, u.last_name, u.role, u.class_name
             FROM api_tokens t INNER JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash AND t.revoked_at IS NULL
               AND (t.expires_at IS NULL OR t.expires_at > NOW()) AND u.active = 1 LIMIT 1'
        );
        $statement->execute(['token_hash' => $tokenHash]);
        $token = $statement->fetch(PDO::FETCH_ASSOC);
        return $token === false ? null : $token;
    }
    /** @return array<string, mixed>|null */
    public function findById(int $tokenId): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, user_id, name, expires_at, revoked_at FROM api_tokens WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $tokenId]);
        $token = $statement->fetch(PDO::FETCH_ASSOC);
        return $token === false ? null : $token;
    }
    public function revoke(int $tokenId): bool
    {
        $statement = $this->pdo->prepare('UPDATE api_tokens SET revoked_at = NOW() WHERE id = :id AND revoked_at IS NULL');
        $statement->execute(['id' => $tokenId]);
        return $statement->rowCount() === 1;
    }
    public function revokeForUser(int $userId): int
    {
        $statement = $this->pdo->prepare('UPDATE api_tokens SET revoked_at = NOW() WHERE user_id = :user_id AND revoked_at IS NULL');
        $statement->execute(['user_id' => $userId]);
        return $statement->rowCount();
    }
    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT t.id, t.user_id, t.name, t.created_at, t.last_used_at, t.expires_at, t.revoked_at,
                    u.email, u.first_name, u.last_name,
                    CASE WHEN t.revoked_at IS NULL AND (t.expires_at IS NULL OR t.expires_at > NOW()) AND u.active = 1
                         THEN 1 ELSE 0 END AS is_active
             FROM api_tokens t INNER JOIN users u ON u.id = t.user_id
             ORDER BY t.created_at DESC, t.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
    public function touch(int $tokenId): void
    {
        $statement = $this->pdo->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE id = :id');
        $statement->execute(['id' => $tokenId]);
    }
}
