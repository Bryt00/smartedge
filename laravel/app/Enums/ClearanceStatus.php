<?php

declare(strict_types=1);

namespace App\Enums;

enum ClearanceStatus: string
{
    case PendingInvoice = 'pending_invoice';
    case PartPayment = 'part_payment';
    case Paid = 'paid';
    case Blocked = 'blocked';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::PendingInvoice => 'Payment Pending',
            self::PartPayment => 'Partially Paid',
            self::Paid => 'Fully Cleared',
            self::Blocked => 'Account Blocked',
            self::Refunded => 'Tuition Refunded',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PendingInvoice => 'badge-new',
            self::PartPayment => 'badge-review',
            self::Paid => 'badge-approved',
            self::Blocked => 'badge-denied',
            self::Refunded => 'badge-archived',
        };
    }
}
