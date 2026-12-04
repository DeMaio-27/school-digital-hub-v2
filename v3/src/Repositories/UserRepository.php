<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo) {}
    /** @param array<string, mixed> $user */
    public function create(array $user): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, role, class_name, active)
             VALUES (:email, :password_hash, :first_name, :last_name, :role, :class_name, :active)'
        );
        $statement->execute($user);
        return (int) $this->pdo->lastInsertId();
    }
    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, email, first_name, last_name, role, class_name, active FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        return $user === false ? null : $user;
    }
    /** @return array<string, mixed>|null */
    public function findForAuthentication(string $email): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, email, password_hash, first_name, last_name, role, class_name FROM users WHERE email = :email AND active = 1 LIMIT 1');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        return $user === false ? null : $user;
    }
    public function updateLastLogin(int $userId): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $statement->execute(['id' => $userId]);
    }
    public function updatePassword(int $userId, string $passwordHash): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET password_hash = :password_hash, password_changed_at = NOW() WHERE id = :id');
        $statement->execute(['password_hash' => $passwordHash, 'id' => $userId]);
    }
    public function setActive(int $userId, bool $active): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET active = :active WHERE id = :id');
        $statement->execute(['active' => (int) $active, 'id' => $userId]);
    }
    public function countActiveAdministrators(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1")->fetchColumn();
    }
    /** @return array<string, mixed>|null */
    public function findById(int $userId): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, email, first_name, last_name, role, class_name, active FROM users WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        return $user === false ? null : $user;
    }
    public function findPasswordHash(int $userId): ?string
    {
        $statement = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id AND active = 1');
        $statement->execute(['id' => $userId]);
        $hash = $statement->fetchColumn();
        return $hash === false ? null : (string) $hash;
    }
    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT u.id, u.email, u.first_name, u.last_name, u.role,
                    COALESCE(GROUP_CONCAT(DISTINCT a.class_name ORDER BY a.class_name SEPARATOR ", "), u.class_name) AS class_name,
                    u.active, u.created_at
             FROM users u LEFT JOIN teacher_class_assignments a ON a.teacher_id = u.id
             GROUP BY u.id ORDER BY u.last_name, u.first_name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
