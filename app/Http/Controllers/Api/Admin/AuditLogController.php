<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    /**
     * List immutable audit log entries with optional action or entity filter.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', AuditLog::class);

        $validated = $request->validate([
            'action' => ['nullable', 'string', 'max:64'],
            'entity' => ['nullable', 'string', 'max:64'],
        ]);

        $logs = AuditLog::query()
            ->with('user:id,name,email,role')
            ->when($validated['action'] ?? null, function (Builder $query, string $action): void {
                $query->where('action', $action);
            })
            ->when($validated['entity'] ?? null, function (Builder $query, string $entity): void {
                $escaped = addcslashes($entity, '%_\\');
                $query->where('auditable_type', 'like', "%{$escaped}");
            })
            ->latest('id')
            ->paginate(15);

        return AuditLogResource::collection($logs);
    }
}
