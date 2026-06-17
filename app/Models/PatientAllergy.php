<?php

namespace App\Models;

use App\Enums\AllergySeverity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An individual allergy entry for a patient.
 *
 * WHY normalized out of patients:
 * A patient can have zero, one, or many allergies. Storing them as a
 * comma-separated column on patients would break 1NF and make it
 * impossible to query "all patients allergic to penicillin" efficiently.
 *
 * @property int             $id
 * @property int             $patient_id
 * @property string          $allergen      e.g. "Penicillin", "Shellfish"
 * @property string|null     $reaction      e.g. "Rash, difficulty breathing"
 * @property AllergySeverity $severity
 */
class PatientAllergy extends Model
{
    use HasFactory;

    protected $fillable = [
        'patient_id',
        'allergen',
        'reaction',
        'severity',
    ];

    protected function casts(): array
    {
        return [
            'severity' => AllergySeverity::class,
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}