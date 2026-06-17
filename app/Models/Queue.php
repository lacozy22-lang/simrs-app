<?php

namespace App\Models;

use App\Enums\QueueStatus;
use App\Traits\GeneratesCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A queue ticket for one patient visit request.
 *
 * WHY queue_number is not just an integer:
 * Real clinics print slips with readable numbers like "UMM-001".
 * Including the polyclinic code in the number lets a nurse call
 * "UMM 001, please proceed to room 2" without ambiguity when
 * multiple polyclinics share a waiting area.
 *
 * WHY called_at / served_at timestamps:
 * They enable wait-time analytics on the dashboard
 * (average wait from registration to being called, etc.)
 *
 * @property int         $id
 * @property int         $patient_id
 * @property int         $doctor_schedule_id
 * @property int         $polyclinic_id
 * @property string      $queue_number
 * @property \Carbon\Carbon $queue_date
 * @property QueueStatus $status
 * @property \Carbon\Carbon|null $called_at
 * @property \Carbon\Carbon|null $served_at
 */
class Queue extends Model
{
    use HasFactory, GeneratesCode;

    protected $fillable = [
        'patient_id',
        'doctor_schedule_id',
        'polyclinic_id',
        'queue_number',
        'queue_date',
        'status',
        'called_at',
        'served_at',
    ];

    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'called_at'  => 'datetime',
            'served_at'  => 'datetime',
            'status'     => QueueStatus::class,
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctorSchedule(): BelongsTo
    {
        return $this->belongsTo(DoctorSchedule::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    /**
     * A queue entry becomes a visit once the doctor starts the consultation.
     * The relationship is HasOne because one queue → at most one visit.
     */
    public function visit(): HasOne
    {
        return $this->hasOne(Visit::class);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeToday($query)
    {
        return $query->whereDate('queue_date', today());
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', QueueStatus::activeStates());
    }

    public function scopeForPolyclinic($query, int $polyclinicId)
    {
        return $query->where('polyclinic_id', $polyclinicId);
    }

    // ── State Machine Helpers ─────────────────────────────────────────────────

    /**
     * Attempt to transition to a new status. Throws if transition is invalid.
     *
     * WHY enforce here rather than in the controller:
     * The state machine is a business rule that must hold regardless of
     * which controller or console command triggers the change.
     */
    public function transitionTo(QueueStatus $newStatus): void
    {
        if (! $this->status->canTransitionTo($newStatus)) {
            throw new \DomainException(
                "Cannot transition queue from [{$this->status->value}] to [{$newStatus->value}]."
            );
        }

        $timestamps = match($newStatus) {
            QueueStatus::Called  => ['called_at' => now()],
            QueueStatus::Serving => ['served_at' => now()],
            default              => [],
        };

        $this->update(array_merge(['status' => $newStatus], $timestamps));
    }
}