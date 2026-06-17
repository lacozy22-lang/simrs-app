<?php

namespace App\Enums;

enum PrescriptionStatus: string
{
    case Pending   = 'pending';
    case Dispensed = 'dispensed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::Pending   => 'Pending',
            self::Dispensed => 'Dispensed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::Pending   => 'badge bg-warning text-dark',
            self::Dispensed => 'badge bg-success',
            self::Cancelled => 'badge bg-danger',
        };
    }
}