<?php

namespace App\Policies;

use App\Models\Visit;
use App\Models\User;
use App\Enums\VisitStatus;

/**
 * A visit is opened by a nurse/receptionist (store) and managed by
 * the assigned doctor. Viewing is open to all clinical staff.
 */
class VisitPolicy
{
    public function view(User $user, Visit $visit): bool
    {
        // The assigned doctor can always view their own visits
        if ($user->doctor?->id === $visit->doctor_id) {
            return true;
        }

        return $user->hasPermission('queues.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('queues.manage');
    }

    /**
     * Only the assigned doctor or an admin can update a visit.
     * Prevents a nurse from altering the clinical outcome.
     */
    public function update(User $user, Visit $visit): bool
    {
        if ($visit->status === VisitStatus::Completed) {
            return false; // Completed visits are immutable
        }

        return $user->doctor?->id === $visit->doctor_id
            || $user->hasRole('admin');
    }
}