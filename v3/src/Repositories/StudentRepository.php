<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class StudentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array<string, mixed>|null */
    public function findActiveStudent(int $studentId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT id, first_name, last_name, role, class_name
             FROM users WHERE id = :id AND role = 'student' AND active = 1"
        );
        $statement->execute(['id' => $studentId]);
        $student = $statement->fetch(PDO::FETCH_ASSOC);

        return $student === false ? null : $student;
    }

    /** @return list<array<string, mixed>> */
    public function findActiveStudents(): array
    {
        return $this->pdo->query(
            "SELECT id, first_name, last_name, class_name
             FROM users WHERE role = 'student' AND active = 1
             ORDER BY last_name, first_name"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
