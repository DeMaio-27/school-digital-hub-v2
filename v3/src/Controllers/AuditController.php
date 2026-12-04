<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AuditLogRepository;

final class AuditController
{
    public function __construct(private readonly AuditLogRepository $auditLog)
    {
    }

    /** @return list<array<string, mixed>> */
    public function index(): array
    {
        return $this->auditLog->listRecent();
    }
}
