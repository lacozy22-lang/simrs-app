<?php

namespace App\Enums;

enum PatientType: string
{
    case General   = 'general';
    case Bpjs      = 'bpjs';
    case Insurance = 'insurance';

    public function label(): string
    {
        return match($this) {
            self::General   => 'General / Umum',
            self::Bpjs      => 'BPJS',
            self::Insurance => 'Asuransi',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::General   => 'badge bg-secondary',
            self::Bpjs      => 'badge bg-success',
            self::Insurance => 'badge bg-info text-dark',
        };
    }
}