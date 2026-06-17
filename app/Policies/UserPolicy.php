<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorizes actions on User model instances.
 *
 * Gate::before() in AppServiceProvider gives admins implicit true on all
 * policy checks, so these methods only need to cover non-admin users.
 *
 * Key rules:
 * - Only users with 'users.view' can list/view users
 * - Only users with 'users.create'/'users.edit' can create/update
 * - No user can delete themselves
 * - No user can elevate their own permissions by editing their own roles
 *   (enforced in UserController::update, not here — the policy level is
 *    coarser than individual field control)
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.view');
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasPermission('users.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users.create');
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasPermission('users.edit');
    }

    /**
     * Prevent self-deletion at the policy level.
     * The controller also checks this, but defence-in-depth means
     * both layers block it independently.
     */
    public function delete(User $user, User $model): bool
    {
        if ($user->is($model)) {
            return false;
        }

        return $user->hasPermission('users.delete');
    }
}