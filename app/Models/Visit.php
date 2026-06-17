<?php

namespace App\Models;

use App\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The central encounter record — created the moment a doctor begins
 * seeing the patient.
 *
 * WHY Visit is a separate model from Queue:
 * Queue = "I want to be seen" (administrative)
 * Visit = "I am/was seen"     (clinical + financial)
 * They have different lifecycle, different stakeholders (receptionist
 * manages queues; doctor manages visits), and Visit is the FK anchor
 * for MedicalRecord, which must never mix with queue/scheduling concerns.
 *
 * WHY denormalize patient_id and doctor_id here:
 * The most common dashboard query is "visits today, grouped by doctor".
 * Resolving that through queue → doctor_schedule → doctor adds two joins
 * and makes the query significantly slower. At this scale the duplication
 * is justified and documented.
 *
 * @property int         $id
 * @property int         $queue_id
 * @property int         $patient_id
 * @property int         $doctor_id
 * @property int         $polyclinic_id
 * @property \Carbon\Carbon $visit_date
 * @property VisitStatus $status
 * @property float|null  $service_fee
 */
class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'queue_id',
        'patient_id',
        'doctor_id',
        'polyclinic_id',
        'visit_date',
        'status',
        'service_fee',
    ];

    protected function casts(): array
    {
        return [
            'visit_date'  => 'date',
            'status'      => VisitStatus::class,
            'service_fee' => 'decimal:2',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function queue(): BelongsTo
    {
        return $this->belongsTo(Queue::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    /**
     * A visit produces exactly one medical record.
     */
    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeToday($query)
    {
        return $query->whereDate('visit_date', today());
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', VisitStatus::Completed);
    }
}