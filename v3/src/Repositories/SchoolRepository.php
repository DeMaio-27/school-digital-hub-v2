<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SchoolRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @param array<string, mixed> $user
     *  @return array{average: mixed, presences: mixed, student_count: mixed, upcoming: list<array<string, mixed>>}
     */
    public function dashboard(array $user): array
    {
        $average = null;
        $presences = null;
        $studentCount = null;

        if (($user['role'] ?? null) === 'student') {
            $statement = $this->pdo->prepare('SELECT ROUND(AVG(grade), 2) FROM grades WHERE student_id = ?');
            $statement->execute([(int) $user['id']]);
            $average = $statement->fetchColumn();

            $statement = $this->pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status = 'present'");
            $statement->execute([(int) $user['id']]);
            $presences = $statement->fetchColumn();
        } else {
            $studentCount = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND active = 1")->fetchColumn();
        }

        $statement = $this->pdo->prepare(
            'SELECT a.title, a.due_date, s.name AS subject
             FROM assessments a JOIN subjects s ON s.id = a.subject_id
             WHERE a.class_name = ? AND a.due_date >= CURDATE()
             ORDER BY a.due_date LIMIT 5'
        );
        $statement->execute([(string) ($user['class_name'] ?? '')]);

        return [
            'average' => $average,
            'presences' => $presences,
            'student_count' => $studentCount,
            'upcoming' => $statement->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function studentGrades(int $studentId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT g.grade, g.kind, g.graded_on, g.notes, s.name AS subject
             FROM grades g JOIN subjects s ON s.id = g.subject_id
             WHERE g.student_id = ? ORDER BY g.graded_on DESC'
        );
        $statement->execute([$studentId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function studentAttendance(int $studentId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT attendance_date, status, note FROM attendance
             WHERE student_id = ? ORDER BY attendance_date DESC LIMIT 100'
        );
        $statement->execute([$studentId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function studentAssessments(string $className): array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.title, a.due_date, a.details, s.name AS subject
             FROM assessments a JOIN subjects s ON s.id = a.subject_id
             WHERE a.class_name = ? ORDER BY a.due_date'
        );
        $statement->execute([$className]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function activeStudents(): array
    {
        return $this->pdo->query(
            "SELECT id, first_name, last_name, class_name FROM users
             WHERE role = 'student' AND active = 1 ORDER BY last_name"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function subjects(): array
    {
        return $this->pdo->query('SELECT id, name FROM subjects ORDER BY name')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @param array<string, mixed> $actor
     *  @return array{students: list<array<string, mixed>>, subjects: list<array<string, mixed>>, grades: list<array<string, mixed>>, attendance: list<array<string, mixed>>, assessments: list<array<string, mixed>>}
     */
    public function managementData(array $actor): array
    {
        $students = $this->activeStudents();
        $subjects = $this->subjects();

        $gradeSql = 'SELECT g.id, g.grade, g.kind, g.graded_on, g.notes,
                    st.first_name, st.last_name, st.class_name, s.name AS subject,
                    t.first_name AS teacher_first, t.last_name AS teacher_last
                    FROM grades g JOIN users st ON st.id = g.student_id
                    JOIN users t ON t.id = g.teacher_id JOIN subjects s ON s.id = g.subject_id';
        $attendanceSql = 'SELECT a.id, a.attendance_date, a.status, a.note,
                    st.first_name, st.last_name, st.class_name,
                    t.first_name AS teacher_first, t.last_name AS teacher_last
                    FROM attendance a JOIN users st ON st.id = a.student_id
                    JOIN users t ON t.id = a.teacher_id';
        $assessmentSql = 'SELECT a.id, a.title, a.due_date, a.details, a.class_name,
                    s.name AS subject, t.first_name AS teacher_first, t.last_name AS teacher_last
                    FROM assessments a JOIN subjects s ON s.id = a.subject_id
                    JOIN users t ON t.id = a.teacher_id';

        $params = [];
        if (($actor['role'] ?? null) === 'teacher') {
            $gradeSql .= ' WHERE g.teacher_id = ?';
            $attendanceSql .= ' WHERE a.teacher_id = ?';
            $assessmentSql .= ' WHERE a.teacher_id = ?';
            $params = [(int) $actor['id']];
        }

        $gradeSql .= ' ORDER BY g.graded_on DESC, g.id DESC LIMIT 50';
        $attendanceSql .= ' ORDER BY a.attendance_date DESC, a.id DESC LIMIT 50';
        $assessmentSql .= ' ORDER BY a.due_date ASC, a.id DESC LIMIT 50';

        $grades = $this->pdo->prepare($gradeSql);
        $grades->execute($params);
        $attendance = $this->pdo->prepare($attendanceSql);
        $attendance->execute($params);
        $assessments = $this->pdo->prepare($assessmentSql);
        $assessments->execute($params);

        return [
            'students' => $students,
            'subjects' => $subjects,
            'grades' => $grades->fetchAll(PDO::FETCH_ASSOC),
            'attendance' => $attendance->fetchAll(PDO::FETCH_ASSOC),
            'assessments' => $assessments->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    /** @param array<string, mixed> $data */
    /** @return list<string> */
    public function teacherClasses(int $teacherId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT class_name FROM teacher_class_assignments
             WHERE teacher_id = ? ORDER BY class_name'
        );
        $statement->execute([$teacherId]);

        return array_map('strval', array_column($statement->fetchAll(PDO::FETCH_ASSOC), 'class_name'));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createAttendance(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO attendance (student_id, teacher_id, attendance_date, status, note)
             VALUES (:student_id, :teacher_id, :attendance_date, :status, :note)
             ON DUPLICATE KEY UPDATE teacher_id = VALUES(teacher_id), status = VALUES(status), note = VALUES(note)'
        );
        $statement->execute($data);

        $lookup = $this->pdo->prepare(
            'SELECT id FROM attendance WHERE student_id = :student_id AND attendance_date = :attendance_date'
        );
        $lookup->execute([
            'student_id' => $data['student_id'],
            'attendance_date' => $data['attendance_date'],
        ]);

        return (int) $lookup->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createAssessment(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO assessments (class_name, subject_id, teacher_id, title, due_date, details)
             VALUES (:class_name, :subject_id, :teacher_id, :title, :due_date, :details)'
        );
        $statement->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<int> */
    public function studentIdsInClass(string $className): array
    {
        $statement = $this->pdo->prepare(
            "SELECT id FROM users WHERE role = 'student' AND active = 1 AND class_name = ?"
        );
        $statement->execute([$className]);

        return array_map('intval', array_column($statement->fetchAll(PDO::FETCH_ASSOC), 'id'));
    }

    public function isActiveUser(int $userId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE id = ? AND active = 1');
        $statement->execute([$userId]);

        return $statement->fetchColumn() !== false;
    }

    /** @param array<string, mixed> $data */
    /**
     * @param array<string, mixed> $data
     */
    public function sendMessage(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO messages (sender_id, recipient_id, subject, body) VALUES (:sender_id, :recipient_id, :subject, :body)'
        );
        $statement->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function inbox(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT m.*, u.first_name, u.last_name FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.recipient_id = ? ORDER BY m.created_at DESC'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> */
    public function recipients(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, first_name, last_name, role FROM users
             WHERE active = 1 AND id <> ? ORDER BY first_name'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markMessageRead(int $messageId, int $userId): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE messages SET read_at = NOW() WHERE id = ? AND recipient_id = ?'
        );
        $statement->execute([$messageId, $userId]);

        return $statement->rowCount() === 1;
    }
}
