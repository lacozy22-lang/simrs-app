<?php

namespace App\Enums;

enum QueueStatus: string
{
    case Waiting   = 'waiting';
    case Called    = 'called';
    case Serving   = 'serving';
    case Done      = 'done';
    case Skipped   = 'skipped';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::Waiting   => 'Waiting',
            self::Called    => 'Called',
            self::Serving   => 'Serving',
            self::Done      => 'Done',
            self::Skipped   => 'Skipped',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::Waiting   => 'badge bg-warning text-dark',
            self::Called    => 'badge bg-info text-dark',
            self::Serving   => 'badge bg-primary',
            self::Done      => 'badge bg-success',
            self::Skipped   => 'badge bg-secondary',
            self::Cancelled => 'badge bg-danger',
        };
    }

    /**
     * Valid transitions from this state.
     * Enforces the queue state machine at the model level.
     *
     * @return array<QueueStatus>
     */
    public function allowedTransitions(): array
    {
        return match($this) {
            self::Waiting   => [self::Called, self::Cancelled],
            self::Called    => [self::Serving, self::Skipped, self::Cancelled],
            self::Serving   => [self::Done, self::Cancelled],
            self::Done,
            self::Skipped,
            self::Cancelled => [],          // terminal states
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), strict: true);
    }

    /** States that represent an active (not finished) queue entry. */
    public static function activeStates(): array
    {
        return [self::Waiting, self::Called, self::Serving];
    }
}