<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Represents a system role (admin, doctor, nurse, receptionist, cashier).
 *
 * WHY a separate table instead of a string column on users:
 * A role can carry a set of permissions. Storing roles in a table lets us
 * query "all users with role X" efficiently and add/remove permissions
 * without touching user rows.
 *
 * @property int    $id
 * @property string $name    Machine-readable, e.g. "doctor"
 * @property string $label   Human-readable, e.g. "Doctor / Dokter"
 */
class Role extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'label'];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user')->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function givePermission(string|Permission $permission): void
    {
        if (is_string($permission)) {
            $permission = Permission::whereName($permission)->firstOrFail();
        }
        $this->permissions()->syncWithoutDetaching($permission);
    }
}