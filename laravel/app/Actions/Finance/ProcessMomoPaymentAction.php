<?php

declare(strict_types=1);

namespace App\Actions\Finance;

use App\Events\PaymentCleared;
use App\Models\FinanceRecord;
use App\Models\PaymentTransaction;
use App\Services\Payments\Contracts\PaymentGatewayInterface;

class ProcessMomoPaymentAction
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway
    ) {}

    /**
     * Initiate payment push and verify settlement.
     */
    public function execute(
        FinanceRecord $invoice,
        string $phoneNumber,
        float $amount,
        ?string $payerMessage = null
    ): PaymentTransaction {
        $transaction = $this->gateway->requestToPay(
            $invoice,
            $phoneNumber,
            $amount,
            $payerMessage ?: "Tuition fee payment for {$invoice->invoice_number}"
        );

        // In mock mode or when subscription key is absent, clear synchronously
        if (config('smartedge.momo.mock_mode', true) || empty(config('smartedge.momo.subscription_key'))) {
            $verified = $this->gateway->verifyPayment($transaction->transaction_reference);

            // Only transition once; verifyPayment is idempotent and reports
            // whether this call actually cleared the transaction.
            if (($verified['newly_cleared'] ?? false) === true) {
                PaymentCleared::dispatch($verified['transaction'], $verified['invoice']);
            }

            return $verified['transaction'] ?? $transaction;
        }

        return $transaction;
    }

    /**
     * Poll or verify an existing transaction.
     *
     * Dispatching PaymentCleared is guarded by `newly_cleared` so repeated
     * status polls and duplicate gateway callbacks cannot re-send receipts.
     */
    public function verify(string $reference): array
    {
        $result = $this->gateway->verifyPayment($reference);

        if (($result['newly_cleared'] ?? false) === true) {
            PaymentCleared::dispatch($result['transaction'], $result['invoice']);
        }

        return $result;
    }
}
