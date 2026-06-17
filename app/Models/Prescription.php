<?php

namespace App\Models;

use App\Enums\PrescriptionStatus;
use App\Traits\GeneratesCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A prescription header — written by a doctor, fulfilled by pharmacy.
 *
 * WHY one Prescription per MedicalRecord (HasOne):
 * Indonesian clinic workflow: one consultation = one prescription slip.
 * Items within that slip are individual PrescriptionItem rows.
 * This mirrors the physical paper flow staff already understand.
 *
 * WHY store prescription_number:
 * The pharmacy needs a printable, human-readable reference number
 * to match the printed slip to the digital record. Auto-increment
 * IDs are not suitable for this — they leak record counts and look
 * unprofessional on printed documents.
 *
 * @property int                $id
 * @property int                $medical_record_id
 * @property int                $doctor_id
 * @property string             $prescription_number   e.g. "RX-20241201-0001"
 * @property PrescriptionStatus $status
 * @property string|null        $notes
 */
class Prescription extends Model
{
    use HasFactory, GeneratesCode;

    protected $fillable = [
        'medical_record_id',
        'doctor_id',
        'prescription_number',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => PrescriptionStatus::class,
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }
}