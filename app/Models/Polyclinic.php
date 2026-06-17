<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A clinical department/unit, e.g. "General Practice", "Cardiology".
 *
 * WHY separate from Specialization:
 * A polyclinic is a physical/organizational unit (a room, a department).
 * A specialization is a medical qualification a doctor holds.
 * One polyclinic can serve multiple specializations, and doctors
 * of different specializations can work in the same polyclinic.
 * Conflating the two makes scheduling logic fragile.
 *
 * @property int    $id
 * @property string $name
 * @property string $code   Short uppercase code used in queue numbers, e.g. "UMM"
 * @property bool   $is_active
 */
class Polyclinic extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}