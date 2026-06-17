<?php

namespace App\Observers;

use App\Models\Patient;
use Illuminate\Support\Facades\DB;

/**
 * Fires before a Patient is created to assign the medical_record_number.
 *
 * WHY an Observer rather than a migration default or a service:
 * - Migration defaults can't compute cross-row sequence numbers.
 * - Putting this in the controller couples the business rule to HTTP.
 * - An Observer fires regardless of how the model is created
 *   (HTTP, Artisan command, seeder, factory) — the rule is always enforced.
 *
 * WHY DB::transaction + lockForUpdate:
 * On a busy day with many simultaneous registrations, two requests could
 * both read the same "last MRN" and generate a duplicate. The lock ensures
 * only one transaction increments at a time.
 *
 * Format: RM-{YYYY}-{6-digit zero-padded sequence}
 * Example: RM-2024-000001
 */
class PatientObserver
{
    public function creating(Patient $patient): void
    {
        if (! empty($patient->medical_record_number)) {
            return; // Allow override (e.g. data migration)
        }

        $patient->medical_record_number = DB::transaction(function () {
            $year = now()->year;
            $prefix = "RM-{$year}-";

            $last = Patient::withTrashed()
                           ->where('medical_record_number', 'like', "{$prefix}%")
                           ->lockForUpdate()
                           ->count();

            $sequence = str_pad($last + 1, 6, '0', STR_PAD_LEFT);

            return "{$prefix}{$sequence}";
        });
    }
}