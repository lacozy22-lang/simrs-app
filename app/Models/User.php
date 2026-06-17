<?php

namespace App\Models;

use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * WHY extend Authenticatable and not Model:
 * Authenticatable adds password hashing, remember tokens, and
 * the contracts Laravel's Auth guard expects. All system users
 * (admin, doctor, nurse, receptionist, cashier) authenticate
 * through this single table — role differences are expressed
 * via the roles pivot, not via separate user tables.
 *
 * @property int        $id
 * @property string     $name
 * @property string     $email
 * @property string     $password
 * @property UserStatus $status
 * @property \Carbon\Carbon|null $email_verified_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',       // Laravel 12 auto-hashes on set
            'status'            => UserStatus::class,
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    /**
     * A user may have a linked doctor profile.
     * Doctors are users too — their clinical data lives in doctors, not here.
     */
    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    /**
     * Many-to-many with roles via role_user pivot.
     * We do NOT use a package (Spatie etc.) because our permission model is
     * simple enough to own directly, making it easier to explain in an interview.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')
                    ->withTimestamps();
    }

    /**
     * Collect all permissions granted through the user's roles.
     * Returns a flat unique collection of permission name strings.
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role', 'role_id', 'permission_id')
                    ->join('role_user', 'role_user.role_id', '=', 'permission_role.role_id')
                    ->where('role_user.user_id', $this->id);
    }

    // ── Helper Methods ────────────────────────────────────────────────────────

    public function hasRole(string $roleName): bool
    {
        return $this->roles->contains('name', $roleName);
    }

    public function hasAnyRole(array $roleNames): bool
    {
        return $this->roles->whereIn('name', $roleNames)->isNotEmpty();
    }

    public function hasPermission(string $permissionName): bool
    {
        return $this->roles
                    ->flatMap(fn ($role) => $role->permissions)
                    ->contains('name', $permissionName);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }
}