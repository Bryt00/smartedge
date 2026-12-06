<?php

declare(strict_types=1);

namespace App\Services\Payments\Contracts;

use App\Models\FinanceRecord;
use App\Models\PaymentTransaction;

interface PaymentGatewayInterface
{
    /**
     * Initiate a push payment to customer device.
     */
    public function requestToPay(
        FinanceRecord $invoice,
        string $phoneNumber,
        float $amount,
        ?string $payerMessage = null
    ): PaymentTransaction;

    /**
     * Poll or verify status of a payment transaction.
     *
     * @return array{status: string, transaction: PaymentTransaction, invoice: FinanceRecord, message: string}
     */
    public function verifyPayment(string $reference): array;
}
