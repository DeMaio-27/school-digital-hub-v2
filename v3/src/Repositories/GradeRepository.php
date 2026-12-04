<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class GradeRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<string, mixed> $grade */
    public function create(array $grade): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO grades (student_id, teacher_id, subject_id, grade, kind, notes, graded_on)
             VALUES (:student_id, :teacher_id, :subject_id, :grade, :kind, :notes, :graded_on)'
        );
        $statement->execute($grade);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function listForStudent(int $studentId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT g.id, g.grade, g.kind, g.graded_on, g.notes, s.name AS subject
             FROM grades g JOIN subjects s ON s.id = g.subject_id
             WHERE g.student_id = :student_id ORDER BY g.graded_on DESC, g.id DESC'
        );
        $statement->execute(['student_id' => $studentId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function listForTeacher(int $teacherId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT g.id, g.grade, g.kind, g.graded_on, g.notes,
                    u.first_name, u.last_name, u.class_name, s.name AS subject
             FROM grades g
             JOIN users u ON u.id = g.student_id
             JOIN subjects s ON s.id = g.subject_id
             WHERE g.teacher_id = :teacher_id
             ORDER BY g.graded_on DESC, g.id DESC'
        );
        $statement->execute(['teacher_id' => $teacherId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        return $this->pdo->query(
            'SELECT g.id, g.grade, g.kind, g.graded_on, g.notes,
                    u.first_name, u.last_name, u.class_name, s.name AS subject
             FROM grades g
             JOIN users u ON u.id = g.student_id
             JOIN subjects s ON s.id = g.subject_id
             ORDER BY g.graded_on DESC, g.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
