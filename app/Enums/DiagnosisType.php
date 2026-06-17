<?php

namespace App\Enums;

enum DiagnosisType: string
{
    case Primary       = 'primary';
    case Secondary     = 'secondary';
    case Complication  = 'complication';

    public function label(): string
    {
        return match($this) {
            self::Primary      => 'Primary Diagnosis',
            self::Secondary    => 'Secondary Diagnosis',
            self::Complication => 'Complication',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::Primary      => 'badge bg-danger',
            self::Secondary    => 'badge bg-warning text-dark',
            self::Complication => 'badge bg-secondary',
        };
    }
}