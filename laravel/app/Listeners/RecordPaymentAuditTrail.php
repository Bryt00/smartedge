<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PaymentCleared;
use App\Models\AuditLog;

class RecordPaymentAuditTrail
{
    public function handle(PaymentCleared $event): void
    {
        $tx = $event->transaction;
        $inv = $event->invoice;

        AuditLog::record('momo_payment_cleared', 'finance_record', $inv->invoice_number, [
            'transaction_reference' => $tx->transaction_reference,
            'amount_paid' => $tx->amount,
            'remaining_balance' => $inv->balance,
            'invoice_status' => $inv->status,
        ]);
    }
}
