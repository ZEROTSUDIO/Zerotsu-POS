<?php

namespace App\Enums;

enum CashMovementType: string
{
    case OPENING = 'opening';
    case CASH_IN = 'cash_in';
    case CASH_OUT = 'cash_out';
    case SALE_CASH = 'sale_cash';
    case REFUND_CASH = 'refund_cash';

    public function label(): string
    {
        return match ($this) {
            self::OPENING => 'Modal Awal Laci',
            self::CASH_IN => 'Kas Masuk (Cash In)',
            self::CASH_OUT => 'Kas Keluar (Cash Out)',
            self::SALE_CASH => 'Penjualan Tunai',
            self::REFUND_CASH => 'Refund Tunai',
        };
    }

    /**
     * Whether this movement increases the expected drawer balance.
     */
    public function isCredit(): bool
    {
        return match ($this) {
            self::OPENING, self::CASH_IN, self::SALE_CASH => true,
            self::CASH_OUT, self::REFUND_CASH => false,
        };
    }
}
