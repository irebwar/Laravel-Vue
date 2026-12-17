<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property bool $is_admin
 * @property UserRole $role
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'is_admin', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Bootstrap model hooks to keep role and legacy is_admin synchronized.
     */
    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            $rawAttributes = $user->getAttributes();

            if (! array_key_exists('role', $rawAttributes) || $rawAttributes['role'] === null) {
                $user->role = $user->is_admin ? UserRole::Admin : UserRole::Viewer;
            }

            if ($user->isDirty('role')) {
                $user->is_admin = $user->role === UserRole::Admin;
            } elseif ($user->isDirty('is_admin') && $user->is_admin) {
                $user->role = UserRole::Admin;
            }
        });
    }

    /**
     * Get the posts authored by the user.
     *
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Determine whether the user has administrator privileges.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin || $this->is_admin;
    }

    /**
     * Determine whether the user has editor privileges.
     */
    public function isEditor(): bool
    {
        return $this->role === UserRole::Editor;
    }

    /**
     * Determine whether the user can access the management dashboard.
     */
    public function canAccessPanel(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->role->canAccessPanel();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'role' => UserRole::class,
        ];
    }
}
