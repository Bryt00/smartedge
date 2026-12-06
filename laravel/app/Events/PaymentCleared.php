<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\FinanceRecord;
use App\Models\PaymentTransaction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentCleared
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly PaymentTransaction $transaction,
        public readonly FinanceRecord $invoice
    ) {}
}
