<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * List all user accounts with post counts.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->withCount('posts')
            ->orderBy('id')
            ->get();

        return UserResource::collection($users);
    }

    /**
     * Update a user's RBAC role while protecting the last remaining administrator.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): UserResource
    {
        Gate::authorize('updateRole', $user);

        $newRole = UserRole::from($request->validated('role'));

        $oldRoleValue = DB::transaction(function () use ($user, $newRole): string {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $previousRole = $lockedUser->role->value;

            if ($lockedUser->isAdmin() && $newRole !== UserRole::Admin) {
                $otherAdminsCount = User::query()
                    ->where('role', UserRole::Admin->value)
                    ->whereKeyNot($lockedUser->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherAdminsCount === 0) {
                    throw ValidationException::withMessages([
                        'role' => ['Cannot demote the last remaining administrator.'],
                    ]);
                }
            }

            $lockedUser->role = $newRole;
            $lockedUser->save();

            return $previousRole;
        });

        $user->refresh()->loadCount('posts');

        if ($oldRoleValue !== $newRole->value) {
            $this->auditLogger->log(
                action: 'user.role_updated',
                auditable: $user,
                oldValues: ['email' => $user->email, 'role' => $oldRoleValue],
                newValues: ['email' => $user->email, 'role' => $newRole->value],
                actor: $request->user(),
                request: $request,
            );
        }

        return new UserResource($user);
    }

    /**
     * Delete a user account while protecting self-deletion and the last administrator.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        Gate::authorize('delete', $user);

        $snapshot = DB::transaction(function () use ($user): array {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->isAdmin()) {
                $otherAdminsCount = User::query()
                    ->where('role', UserRole::Admin->value)
                    ->whereKeyNot($lockedUser->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherAdminsCount === 0) {
                    throw ValidationException::withMessages([
                        'user' => ['Cannot delete the last remaining administrator.'],
                    ]);
                }
            }

            $data = [
                'email' => $lockedUser->email,
                'role' => $lockedUser->role->value,
            ];

            $lockedUser->delete();

            return $data;
        });

        $this->auditLogger->log(
            action: 'user.deleted',
            auditable: $user,
            oldValues: $snapshot,
            newValues: null,
            actor: $request->user(),
            request: $request,
        );

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }
}
