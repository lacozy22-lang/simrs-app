<?php

namespace App\Policies;

use App\Models\Doctor;
use App\Models\User;

/**
 * Authorizes actions on Doctor model instances.
 *
 * Key rule: a doctor can view their own profile even without the
 * explicit 'doctors.view' permission — they need to see their own
 * schedule and polyclinic assignment.
 */
class DoctorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('doctors.view');
    }

    public function view(User $user, Doctor $doctor): bool
    {
        // A doctor can always view their own profile
        if ($user->doctor?->is($doctor)) {
            return true;
        }

        return $user->hasPermission('doctors.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('doctors.create');
    }

    public function update(User $user, Doctor $doctor): bool
    {
        return $user->hasPermission('doctors.edit');
    }

    public function delete(User $user, Doctor $doctor): bool
    {
        // Cannot delete a doctor who has active visits
        if ($doctor->visits()->whereIn('status', ['in_progress'])->exists()) {
            return false;
        }

        return $user->hasPermission('doctors.delete');
    }

    public function manageSchedule(User $user, Doctor $doctor): bool
    {
        // A doctor can manage their own schedule
        if ($user->doctor?->is($doctor)) {
            return $user->hasPermission('schedules.manage');
        }

        return $user->hasPermission('schedules.manage');
    }
}