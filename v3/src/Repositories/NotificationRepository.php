<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class NotificationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $userId, string $type, string $title, ?string $body = null): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO notifications (user_id, type, title, body)
             VALUES (:user_id, :type, :title, :body)'
        );
        $statement->execute(['user_id' => $userId, 'type' => $type, 'title' => $title, 'body' => $body]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function listUnread(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, type, title, body, created_at
             FROM notifications WHERE user_id = :user_id AND read_at IS NULL
             ORDER BY created_at DESC LIMIT 50'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE notifications SET read_at = NOW()
             WHERE id = :id AND user_id = :user_id AND read_at IS NULL'
        );
        $statement->execute(['id' => $notificationId, 'user_id' => $userId]);

        return $statement->rowCount() === 1;
    }
}
