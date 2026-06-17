<?php

namespace App\Enums;

enum VisitStatus: string
{
    case InProgress = 'in_progress';
    case Completed  = 'completed';
    case Cancelled  = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::InProgress => 'In Progress',
            self::Completed  => 'Completed',
            self::Cancelled  => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::InProgress => 'badge bg-primary',
            self::Completed  => 'badge bg-success',
            self::Cancelled  => 'badge bg-danger',
        };
    }
}