<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(array $user): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, role, class_name, active)
             VALUES (:email, :password_hash, :first_name, :last_name, :role, :class_name, :active)'
        );
        $statement->execute($user);

        return (int) $this->pdo->lastInsertId();
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, email, first_name, last_name, role, class_name, active
             FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users SET password_hash = :password_hash, password_changed_at = NOW()
             WHERE id = :id'
        );
        $statement->execute(['password_hash' => $passwordHash, 'id' => $userId]);
    }

    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT id, email, first_name, last_name, role, class_name, active, created_at
             FROM users ORDER BY last_name, first_name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
