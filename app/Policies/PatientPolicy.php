<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

/**
 * Model-level authorization for Patient records.
 *
 * WHY Policies in addition to Gates:
 * Gates answer "can this user do X at all?" (feature-level)
 * Policies answer "can this user do X to THIS specific model?" (instance-level)
 *
 * Example: a receptionist can VIEW patients (gate: patients.view), but
 * they should not be able to view a DELETED patient record — that requires
 * a special admin check. Policies let us add that nuance per-model.
 *
 * The Policy is automatically resolved by Laravel's Gate when you call:
 *   Gate::authorize('update', $patient);
 *   $this->authorize('update', $patient);   // in controllers
 *   @can('update', $patient)                // in Blade
 */
class PatientPolicy
{
    /**
     * Admins pass all policy checks via AppServiceProvider Gate::before().
     * These methods only need to handle non-admin cases.
     */

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patients.view');
    }

    public function view(User $user, Patient $patient): bool
    {
        // Soft-deleted patients visible only to admin (handled by Gate::before)
        if ($patient->trashed()) {
            return false;
        }

        return $user->hasPermission('patients.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('patients.create');
    }

    public function update(User $user, Patient $patient): bool
    {
        if ($patient->trashed()) {
            return false;
        }

        return $user->hasPermission('patients.edit');
    }

    public function delete(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patients.delete');
    }

    public function restore(User $user, Patient $patient): bool
    {
        // Only admins can restore — handled by Gate::before
        return false;
    }
}