<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * Record an immutable audit log entry for an administrative action.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $action,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null,
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? request();
        $resolvedActor = $actor ?? ($req instanceof Request ? $req->user() : null);

        return AuditLog::query()->create([
            'user_id' => $resolvedActor?->id,
            'action' => $action,
            'auditable_type' => $auditable::class,
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $req instanceof Request ? $req->ip() : null,
            'user_agent' => $req instanceof Request ? substr((string) $req->userAgent(), 0, 255) : null,
            'created_at' => now(),
        ]);
    }
}
