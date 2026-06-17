<?php

namespace App\Policies;

use App\Models\Prescription;
use App\Models\User;
use App\Enums\PrescriptionStatus;

/**
 * Writing prescriptions is restricted to the authoring doctor.
 * Dispensing is the cashier/pharmacist's domain.
 */
class PrescriptionPolicy
{
    public function view(User $user, Prescription $prescription): bool
    {
        return $user->hasPermission('prescriptions.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('prescriptions.create');
    }

    /**
     * Only the authoring doctor can update a prescription,
     * and only while it is still pending.
     */
    public function update(User $user, Prescription $prescription): bool
    {
        if ($prescription->status !== PrescriptionStatus::Pending) {
            return false;
        }

        return $user->doctor?->id === $prescription->doctor_id
            && $user->hasPermission('prescriptions.create');
    }

    /**
     * Dispensing is a cashier/pharmacist action — separate from writing.
     */
    public function dispense(User $user, Prescription $prescription): bool
    {
        if ($prescription->status !== PrescriptionStatus::Pending) {
            return false;
        }

        return $user->hasPermission('prescriptions.dispense');
    }
}