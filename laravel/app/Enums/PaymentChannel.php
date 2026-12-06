<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentChannel: string
{
    case MtnMomo = 'mtn_momo';
    case OrangeMoney = 'orange_money';
    case Cash = 'cash';
    case BankTransfer = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::MtnMomo => 'MTN Mobile Money',
            self::OrangeMoney => 'Orange Money',
            self::Cash => 'Direct Cash Payment',
            self::BankTransfer => 'Bank Wire / Deposit',
        };
    }
}
