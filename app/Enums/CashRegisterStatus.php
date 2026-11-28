<?php

namespace App\Enums;

enum CashRegisterStatus: string
{
    case OPEN = 'open';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Shift Aktif (Open)',
            self::CLOSED => 'Shift Ditutup (Closed)',
        };
    }
}
