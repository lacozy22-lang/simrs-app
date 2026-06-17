<?php

namespace App\Policies;

use App\Models\Queue;
use App\Models\User;

/**
 * Authorizes actions on Queue model instances.
 *
 * State transitions (call, serve, done, skip, cancel) are guarded
 * by 'queues.manage' permission. Creating a queue ticket is a separate
 * 'queues.create' permission — receptionist can create but not manage.
 */
class QueuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('queues.view');
    }

    public function view(User $user, Queue $queue): bool
    {
        return $user->hasPermission('queues.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('queues.create');
    }

    /**
     * 'manage' covers: call, serve, done, skip, cancel.
     * These are operational actions — nurse and doctor territory.
     */
    public function manage(User $user, Queue $queue): bool
    {
        return $user->hasPermission('queues.manage');
    }

    /**
     * Only allow cancellation if the queue is not already in a terminal state.
     * The QueueStatus enum's canTransitionTo() enforces this at model level,
     * but the policy provides an early HTTP-level gate.
     */
    public function cancel(User $user, Queue $queue): bool
    {
        return $user->hasPermission('queues.manage')
            && $queue->status->canTransitionTo(\App\Enums\QueueStatus::Cancelled);
    }
}