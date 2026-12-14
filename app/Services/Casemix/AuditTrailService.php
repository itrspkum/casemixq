<?php

namespace App\Services\Casemix;

use App\Models\ClaimAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditTrailService
{
    public function log(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $noSep = null,
        ?string $description = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
        ?Request $request = null
    ): ClaimAuditLog {
        $req = $request ?? (app()->bound('request') ? request() : null);

        return ClaimAuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'no_sep' => $noSep,
            'ip_address' => $req ? $req->ip() : null,
            'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 250) : null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'description' => $description,
        ]);
    }
}
