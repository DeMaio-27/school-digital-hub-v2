<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TeacherClassRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function teacherHasClass(int $teacherId, string $className): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM teacher_class_assignments
             WHERE teacher_id = :teacher_id AND class_name = :class_name LIMIT 1'
        );
        $statement->execute(['teacher_id' => $teacherId, 'class_name' => $className]);

        return $statement->fetchColumn() !== false;
    }

    public function assign(int $teacherId, string $className): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO teacher_class_assignments (teacher_id, class_name)
             VALUES (:teacher_id, :class_name)
             ON DUPLICATE KEY UPDATE class_name = VALUES(class_name)'
        );
        $statement->execute(['teacher_id' => $teacherId, 'class_name' => $className]);
    }

    /** @return list<string> */
    public function classesForTeacher(int $teacherId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT class_name FROM teacher_class_assignments
             WHERE teacher_id = :teacher_id ORDER BY class_name'
        );
        $statement->execute(['teacher_id' => $teacherId]);

        return array_map('strval', array_column($statement->fetchAll(PDO::FETCH_ASSOC), 'class_name'));
    }
}
