<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'PENDING';
    case Successful = 'SUCCESSFUL';
    case Failed = 'FAILED';

    public function isSuccessful(): bool
    {
        return $this === self::Successful;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Successful => 'badge-approved',
            self::Pending => 'badge-new',
            self::Failed => 'badge-denied',
        };
    }
}
