<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\PatientType;
use App\Traits\GeneratesCode;
use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Core patient record.
 *
 * WHY SoftDeletes:
 * Patient records with linked visits/medical records must never be hard-deleted.
 * A soft delete effectively deactivates the patient while preserving the full
 * medical history for legal and audit purposes.
 *
 * WHY medical_record_number is application-generated (not DB auto-increment):
 * The format "RM-{YYYY}-{sequence}" is a meaningful business identifier.
 * It needs to be readable on printed documents and remains stable even if the
 * database is migrated. We generate it in the Observer before creation.
 *
 * @property int         $id
 * @property string      $medical_record_number
 * @property string      $nik                    16-digit national ID
 * @property string      $name
 * @property Gender      $gender
 * @property \Carbon\Carbon $date_of_birth
 * @property string|null $blood_type
 * @property string|null $phone
 * @property string|null $address
 * @property PatientType $patient_type
 * @property string|null $insurance_number
 */
class Patient extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns, GeneratesCode;

    protected $fillable = [
        'medical_record_number',
        'nik',
        'name',
        'gender',
        'date_of_birth',
        'blood_type',
        'phone',
        'address',
        'city',
        'province',
        'patient_type',
        'insurance_number',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'gender'        => Gender::class,
            'patient_type'  => PatientType::class,
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function allergies(): HasMany
    {
        return $this->hasMany(PatientAllergy::class);
    }

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    /**
     * Computed age from date_of_birth. Never stored — always fresh.
     */
    public function getAgeAttribute(): int
    {
        return $this->date_of_birth->age;
    }

    public function getAgeStringAttribute(): string
    {
        $years  = $this->date_of_birth->diffInYears(now());
        $months = $this->date_of_birth->diffInMonths(now()) % 12;

        return $years > 0
            ? "{$years} years" . ($months > 0 ? " {$months} months" : '')
            : "{$months} months";
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    /**
     * Full-text-style search across name, NIK, and MRN.
     * Used by the receptionist search bar.
     */
    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('nik', 'like', "%{$term}%")
              ->orWhere('medical_record_number', 'like', "%{$term}%")
              ->orWhere('phone', 'like', "%{$term}%");
        });
    }
}