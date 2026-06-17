<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line on a prescription — one medicine with its dosage instructions.
 *
 * WHY medicine_name is a free-text string (not a FK to a medicines table):
 * For Phase 2 (portfolio scope), a medicines master table is intentionally
 * omitted. In a real SIMRS, this would be a FK to a formulary. The column
 * is named medicine_name (not just 'name') to be self-documenting and to
 * make future migration to a FK straightforward without renaming.
 *
 * @property int    $id
 * @property int    $prescription_id
 * @property string $medicine_name   e.g. "Amoxicillin 500mg"
 * @property string $dosage          e.g. "500mg"
 * @property string $frequency       e.g. "3x1" (3 times, 1 tablet each)
 * @property int    $quantity        Total units dispensed
 * @property string|null $instructions  e.g. "After meals, with water"
 */
class PrescriptionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'prescription_id',
        'medicine_name',
        'dosage',
        'frequency',
        'quantity',
        'instructions',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class);
    }
}