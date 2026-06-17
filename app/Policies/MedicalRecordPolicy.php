<?php

namespace App\Policies;

use App\Models\MedicalRecord;
use App\Models\User;

/**
 * Medical records have a stricter ownership rule than patients:
 * only the doctor who created the record can edit it.
 * Any authorized viewer can read it.
 */
class MedicalRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('records.view');
    }

    public function view(User $user, MedicalRecord $record): bool
    {
        return $user->hasPermission('records.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('records.create');
    }

    /**
     * Only the authoring doctor can edit their own medical records.
     *
     * WHY restrict editing to the author:
     * Medical records carry legal weight. Allowing any doctor to edit
     * another doctor's records creates liability and audit issues.
     * In a real hospital system, corrections go through an amendment
     * workflow — but for this portfolio scope, authorship restriction
     * is the correct baseline.
     */
    public function update(User $user, MedicalRecord $record): bool
    {
        if (! $user->hasPermission('records.edit')) {
            return false;
        }

        // The record's doctor_id must match the user's doctor profile
        return $user->doctor?->id === $record->doctor_id;
    }
}