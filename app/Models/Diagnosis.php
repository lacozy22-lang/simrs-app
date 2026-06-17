<?php

namespace App\Models;

use App\Enums\DiagnosisType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single ICD-10 coded diagnosis entry within a medical record.
 *
 * WHY normalized out of MedicalRecord:
 * A single visit can have multiple diagnoses (primary + secondary +
 * complications). A comma-separated column would break queries like
 * "how many patients this month had J06.9 (URI)?", which is a common
 * epidemiological report for clinic management.
 *
 * WHY store icd10_description alongside the code:
 * ICD-10 descriptions are stored at record time as a snapshot.
 * This means historical records remain accurate even if the reference
 * ICD-10 data is later updated. It's the same reason invoices store
 * item names rather than just product IDs.
 *
 * @property int           $id
 * @property int           $medical_record_id
 * @property string        $icd10_code         e.g. "J06.9"
 * @property string        $icd10_description  e.g. "Acute upper respiratory infection, unspecified"
 * @property DiagnosisType $diagnosis_type
 */
class Diagnosis extends Model
{
    use HasFactory;

    protected $fillable = [
        'medical_record_id',
        'icd10_code',
        'icd10_description',
        'diagnosis_type',
    ];

    protected function casts(): array
    {
        return [
            'diagnosis_type' => DiagnosisType::class,
        ];
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }
}