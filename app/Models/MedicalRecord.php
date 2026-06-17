<?php

namespace App\Models;

use App\Traits\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The clinical encounter note, structured in SOAP format.
 *
 * WHY SOAP (Subjective / Objective / Assessment / Plan):
 * SOAP is the de-facto standard format used by doctors worldwide for
 * progress notes. Using it makes the system credible to medical staff
 * and ensures each field has a clear, unambiguous purpose:
 *   - Subjective:  patient's own report (chief complaint, symptoms)
 *   - Objective:   measurable findings (vitals, examination)
 *   - Assessment:  clinician's interpretation (diagnosis reasoning)
 *   - Plan:        treatment instructions, referrals, follow-ups
 *
 * WHY vital signs as decimal columns rather than EAV or JSON:
 * The 5 standard vitals (BP systolic/diastolic, temperature, weight, height)
 * are always the same fields, always numeric, always used in the same way.
 * Named columns give us type safety, indexed queries, and clear semantics.
 * EAV would make "find all patients with BP > 140" a nightmare query.
 *
 * @property int        $id
 * @property int        $visit_id
 * @property int        $patient_id
 * @property int        $doctor_id
 * @property string     $subjective
 * @property string     $objective
 * @property string     $assessment
 * @property string     $plan
 * @property float|null $systolic      mmHg
 * @property float|null $diastolic     mmHg
 * @property float|null $temperature   Celsius
 * @property float|null $weight        kg
 * @property float|null $height        cm
 */
class MedicalRecord extends Model
{
    use HasFactory, HasAuditColumns;

    protected $fillable = [
        'visit_id',
        'patient_id',
        'doctor_id',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'systolic',
        'diastolic',
        'temperature',
        'weight',
        'height',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'systolic'    => 'decimal:1',
            'diastolic'   => 'decimal:1',
            'temperature' => 'decimal:1',
            'weight'      => 'decimal:1',
            'height'      => 'decimal:1',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(Diagnosis::class);
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    /**
     * Formatted blood pressure string for display, e.g. "120/80 mmHg".
     */
    public function getBloodPressureAttribute(): ?string
    {
        if ($this->systolic && $this->diastolic) {
            return "{$this->systolic}/{$this->diastolic} mmHg";
        }
        return null;
    }

    /**
     * BMI computed on the fly from weight and height.
     * Never stored — avoids stale data if either value is later corrected.
     */
    public function getBmiAttribute(): ?float
    {
        if ($this->weight && $this->height && $this->height > 0) {
            $heightM = $this->height / 100;
            return round($this->weight / ($heightM ** 2), 1);
        }
        return null;
    }
}