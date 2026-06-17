<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Doctor profile — extends a User account with clinical-specific data.
 *
 * WHY SoftDeletes:
 * In healthcare, deleting a doctor record would orphan historical visit and
 * medical record data. Soft deletes let us deactivate a doctor while keeping
 * all past records intact and auditable.
 *
 * WHY NOT store clinical data on User:
 * User is the authentication entity. Doctor is the domain entity.
 * Mixing them creates a fat model with nullable columns for non-doctors
 * and makes authorization logic messy.
 *
 * @property int    $id
 * @property int    $user_id
 * @property int    $specialization_id
 * @property int    $polyclinic_id
 * @property string $employee_number   Internal HR number
 * @property string $str_number        Surat Tanda Registrasi (license)
 * @property string|null $phone
 * @property string|null $bio
 * @property \Carbon\Carbon|null $deleted_at
 */
class Doctor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'specialization_id',
        'polyclinic_id',
        'employee_number',
        'str_number',
        'phone',
        'bio',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    /**
     * The user account that belongs to this doctor.
     * WHY withTrashed: if we ever need to show a deleted doctor's name
     * on a historical record, the user may still exist.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    /**
     * Shortcut to the doctor's name through the user relationship.
     * Avoids $doctor->user->name everywhere in Blade.
     */
    public function getNameAttribute(): string
    {
        return $this->user?->name ?? '—';
    }

    /**
     * "dr. Siti Aminah, Sp.PD" — formatted title for display.
     */
    public function getFullTitleAttribute(): string
    {
        $name  = $this->name;
        $spec  = $this->specialization?->name;
        $title = "dr. {$name}";

        return $spec ? "{$title}, {$spec}" : $title;
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->whereHas('user', fn ($q) => $q->where('status', 'active'));
    }
}