<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AuditLogRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function listRecent(int $limit = 100): array
    {
        $limit = max(1, min($limit, 250));
        $statement = $this->pdo->query(
            'SELECT a.id, a.action, a.entity_type, a.entity_id, a.metadata, a.ip_address,
                    a.created_at, u.email AS actor_email, u.first_name, u.last_name
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ' . $limit
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function record(?int $actorId, string $action, string $entityType, ?int $entityId, array $metadata = []): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, metadata, ip_address)
             VALUES (:actor_id, :action, :entity_type, :entity_id, :metadata, :ip_address)'
        );
        $statement->execute([
            'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata' => $metadata === [] ? null : json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}
