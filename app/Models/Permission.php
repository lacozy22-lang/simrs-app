<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A granular permission gate, e.g. "patients.create", "records.view".
 *
 * WHY group column:
 * Groups permissions by feature area so the admin UI can display them
 * in sections ("Patient Management", "Medical Records", etc.) rather
 * than one flat alphabetical list.
 *
 * @property int    $id
 * @property string $name    Dot-notation gate name, e.g. "queues.manage"
 * @property string $group   Feature group, e.g. "Queue Management"
 */
class Permission extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'group'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'permission_role');
    }
}