<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\NotificationRepository;
use PDO;

final class NotificationController
{
    public function __construct(private readonly NotificationRepository $notifications)
    {
    }

    /** @return list<array<string, mixed>> */
    public function index(int $userId): array
    {
        return $this->notifications->listUnread($userId);
    }

    public function markRead(int $notificationId, int $userId): bool
    {
        return $this->notifications->markRead($notificationId, $userId);
    }
}
