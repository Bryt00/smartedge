<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketPriority: string
{
    case Low = 'Low';
    case Normal = 'Normal';
    case High = 'High';
    case Urgent = 'Urgent';

    public function badgeClass(): string
    {
        return match ($this) {
            self::Low => 'badge-new',
            self::Normal => 'badge-review',
            self::High => 'badge-warning',
            self::Urgent => 'badge-denied',
        };
    }
}
