<?php

namespace App\Services\Audit;

use App\Models\AuditLog;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function log(
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?int $companyId = null,
        ?int $userId = null,
        array $context = []
    ): void {
        AuditLog::query()->create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'context' => $context,
            'created_at' => now(),
        ]);
    }
}
