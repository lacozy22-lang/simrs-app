<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One row = one recurring weekly slot for a doctor.
 *
 * WHY day_of_week (0–6) rather than a specific date:
 * Clinic schedules are recurring weekly patterns, not one-off events.
 * When generating a queue, we look up "what schedules exist for today's
 * day_of_week" rather than maintaining a calendar of specific dates.
 * This is the standard approach for small clinic systems.
 *
 * @property int    $id
 * @property int    $doctor_id
 * @property int    $day_of_week   0=Sunday … 6=Saturday
 * @property string $start_time    "08:00:00"
 * @property string $end_time      "12:00:00"
 * @property int    $quota         Max patients this session
 * @property bool   $is_active
 */
class DoctorSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'doctor_id',
        'day_of_week',
        'start_time',
        'end_time',
        'quota',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active'    => 'boolean',
            'day_of_week'  => 'integer',
            'quota'        => 'integer',
        ];
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class);
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    public function getDayNameAttribute(): string
    {
        return ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][$this->day_of_week];
    }

    public function getTimeRangeAttribute(): string
    {
        return substr($this->start_time, 0, 5) . ' – ' . substr($this->end_time, 0, 5);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * How many queue slots remain for today (or a given date).
     * Used when generating a new queue to enforce the quota.
     */
    public function remainingQuota(?\Carbon\Carbon $date = null): int
    {
        $date ??= today();

        $taken = $this->queues()
                      ->whereDate('queue_date', $date)
                      ->whereNotIn('status', ['cancelled', 'skipped'])
                      ->count();

        return max(0, $this->quota - $taken);
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForToday($query)
    {
        return $query->where('day_of_week', now()->dayOfWeek);
    }
}