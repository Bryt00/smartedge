<?php

declare(strict_types=1);

namespace App\Services\Payments\Gateways;

use App\Enums\ClearanceStatus;
use App\Enums\PaymentChannel;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\FinanceRecord;
use App\Models\PaymentTransaction;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MtnMomoGateway implements PaymentGatewayInterface
{
    private string $baseUrl;
    private string $subscriptionKey;
    private string $apiUser;
    private string $apiKey;
    private string $environment;
    private string $currency;
    private bool $mockMode;

    public function __construct()
    {
        $this->baseUrl = (string) config('smartedge.momo.base_url', 'https://sandbox.momodeveloper.mtn.com');
        $this->subscriptionKey = (string) config('smartedge.momo.subscription_key', '');
        $this->apiUser = (string) config('smartedge.momo.api_user', '');
        $this->apiKey = (string) config('smartedge.momo.api_key', '');
        $this->environment = (string) config('smartedge.momo.environment', 'sandbox');
        $this->currency = (string) config('smartedge.momo.currency', 'USD');
        $this->mockMode = (bool) config('smartedge.momo.mock_mode', true);
    }

    /**
     * Initiate an MTN MoMo Request to Pay push on customer mobile device.
     */
    public function requestToPay(
        FinanceRecord $invoice,
        string $phoneNumber,
        float $amount,
        ?string $payerMessage = null
    ): PaymentTransaction {
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);
        if (mb_strlen($cleanPhone) < 9) {
            throw new RuntimeException('Enter a valid mobile phone number for MTN MoMo.');
        }

        if ($amount <= 0 || $amount > $invoice->balance) {
            throw new RuntimeException('Payment amount must be greater than zero and cannot exceed current outstanding balance.');
        }

        $reference = 'MOMO-' . now()->format('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $externalUuid = (string) Str::uuid();

        /** @var PaymentTransaction $transaction */
        $transaction = PaymentTransaction::query()->create([
            'finance_record_id' => $invoice->id,
            'student_id' => $invoice->student_id,
            'transaction_reference' => $reference,
            'external_reference' => $externalUuid,
            'phone_number' => $cleanPhone,
            'amount' => $amount,
            'currency' => $this->currency,
            'channel' => PaymentChannel::MtnMomo->value,
            'status' => PaymentStatus::Pending->value,
            'payer_message' => $payerMessage ?: 'Tuition payment for ' . $invoice->invoice_number,
            'payee_note' => 'SmartEdge Tech Academy Tuition Clearance',
        ]);

        if (! $this->mockMode && ! empty($this->subscriptionKey) && ! empty($this->apiUser)) {
            try {
                $token = $this->getAccessToken();
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'X-Reference-Id' => $externalUuid,
                    'X-Target-Environment' => $this->environment,
                    'Ocp-Apim-Subscription-Key' => $this->subscriptionKey,
                    'Content-Type' => 'application/json',
                ])->post("{$this->baseUrl}/collection/v1_0/requesttopay", [
                    'amount' => number_format($amount, 2, '.', ''),
                    'currency' => $this->currency,
                    'externalId' => $reference,
                    'payer' => [
                        'partyIdType' => 'MSISDN',
                        'partyId' => $cleanPhone,
                    ],
                    'payerMessage' => $transaction->payer_message,
                    'payeeNote' => $transaction->payee_note,
                ]);

                $transaction->gateway_response = [
                    'http_status' => $response->status(),
                    'body' => $response->json() ?? $response->body(),
                ];
                $transaction->save();
            } catch (Throwable $e) {
                report($e);
            }
        }

        AuditLog::record('momo_payment_initiated', 'finance_record', $invoice->invoice_number, [
            'transaction_reference' => $reference,
            'amount' => $amount,
            'phone' => $cleanPhone,
        ]);

        return $transaction;
    }

    /**
     * Poll or verify status of an MTN MoMo payment transaction.
     *
     * The returned array includes `newly_cleared`, which is true only when this
     * call performed the PENDING -> SUCCESSFUL transition. Callers must use it
     * to decide whether to dispatch PaymentCleared, otherwise repeated status
     * polls or duplicate gateway callbacks would send receipts more than once.
     */
    public function verifyPayment(string $reference): array
    {
        /** @var PaymentTransaction|null $transaction */
        $transaction = PaymentTransaction::query()
            ->with(['financeRecord.student'])
            ->where('transaction_reference', $reference)
            ->first();

        if (! $transaction) {
            throw new RuntimeException('Transaction reference not found.');
        }

        if ($transaction->status === PaymentStatus::Successful->value) {
            return [
                'status' => PaymentStatus::Successful->value,
                'transaction' => $transaction,
                'invoice' => $transaction->financeRecord,
                'newly_cleared' => false,
                'message' => 'Payment has already been cleared.',
            ];
        }

        if ($transaction->status === PaymentStatus::Failed->value) {
            return [
                'status' => PaymentStatus::Failed->value,
                'transaction' => $transaction,
                'invoice' => $transaction->financeRecord,
                'newly_cleared' => false,
                'message' => 'The mobile money transaction was declined or canceled.',
            ];
        }

        $outcome = 'pending';
        $gatewayData = null;

        if ($this->mockMode || empty($this->subscriptionKey)) {
            // In mock/sandbox mode, complete payment after initial push
            $outcome = 'successful';
        } else {
            try {
                $token = $this->getAccessToken();
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'X-Target-Environment' => $this->environment,
                    'Ocp-Apim-Subscription-Key' => $this->subscriptionKey,
                ])->get("{$this->baseUrl}/collection/v1_0/requesttopay/{$transaction->external_reference}");

                $data = $response->json();
                $gatewayData = is_array($data) ? $data : null;
                $momoStatus = strtoupper((string) ($data['status'] ?? ''));

                if ($momoStatus === 'SUCCESSFUL') {
                    $outcome = 'successful';
                } elseif ($momoStatus === 'FAILED') {
                    $outcome = 'failed';
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        if ($outcome === 'failed') {
            return $this->markFailed($transaction, $gatewayData);
        }

        if ($outcome === 'successful') {
            return $this->markCleared($transaction);
        }

        return [
            'status' => PaymentStatus::Pending->value,
            'transaction' => $transaction,
            'invoice' => $transaction->financeRecord,
            'newly_cleared' => false,
            'message' => 'Waiting for user USSD PIN authorization on mobile phone.',
        ];
    }

    /**
     * Mark a pending transaction as failed exactly once.
     *
     * @param  array<string, mixed>|null  $gatewayData
     * @return array{status: string, transaction: PaymentTransaction, invoice: FinanceRecord, newly_cleared: bool, message: string}
     */
    private function markFailed(PaymentTransaction $transaction, ?array $gatewayData): array
    {
        return DB::transaction(function () use ($transaction, $gatewayData): array {
            /** @var PaymentTransaction $locked */
            $locked = PaymentTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            $locked->loadMissing('financeRecord.student');

            if ($locked->status !== PaymentStatus::Pending->value) {
                return [
                    'status' => $locked->status,
                    'transaction' => $locked,
                    'invoice' => $locked->financeRecord,
                    'newly_cleared' => false,
                    'message' => $locked->status === PaymentStatus::Failed->value
                        ? 'The mobile money transaction was declined or canceled.'
                        : 'Payment has already been cleared.',
                ];
            }

            $locked->status = PaymentStatus::Failed->value;
            if ($gatewayData !== null) {
                $locked->gateway_response = $gatewayData;
            }
            $locked->save();

            return [
                'status' => PaymentStatus::Failed->value,
                'transaction' => $locked,
                'invoice' => $locked->financeRecord,
                'newly_cleared' => false,
                'message' => 'The mobile money transaction was declined or canceled.',
            ];
        });
    }

    /**
     * Clear a transaction and credit its invoice exactly once.
     *
     * Both the transaction and the invoice row are locked for the duration of
     * the update so concurrent status polls or duplicate callbacks cannot
     * credit the same payment twice.
     *
     * @return array{status: string, transaction: PaymentTransaction, invoice: FinanceRecord, newly_cleared: bool, message: string}
     */
    private function markCleared(PaymentTransaction $transaction): array
    {
        return DB::transaction(function () use ($transaction): array {
            /** @var PaymentTransaction $locked */
            $locked = PaymentTransaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if ($locked->status === PaymentStatus::Successful->value) {
                $locked->loadMissing('financeRecord.student');

                return [
                    'status' => PaymentStatus::Successful->value,
                    'transaction' => $locked,
                    'invoice' => $locked->financeRecord,
                    'newly_cleared' => false,
                    'message' => 'Payment has already been cleared.',
                ];
            }

            if ($locked->status === PaymentStatus::Failed->value) {
                $locked->loadMissing('financeRecord.student');

                return [
                    'status' => PaymentStatus::Failed->value,
                    'transaction' => $locked,
                    'invoice' => $locked->financeRecord,
                    'newly_cleared' => false,
                    'message' => 'The mobile money transaction was declined or canceled.',
                ];
            }

            /** @var FinanceRecord $invoice */
            $invoice = FinanceRecord::query()
                ->whereKey($locked->finance_record_id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->status = PaymentStatus::Successful->value;
            $locked->paid_at = now();
            $locked->save();

            $total = (float) $invoice->total_amount;
            $previouslyPaid = (float) $invoice->amount_paid;
            // Never credit more than the outstanding balance, even if several
            // pending transactions were created before any of them settled.
            $applied = round(min((float) $locked->amount, max(0.0, $total - $previouslyPaid)), 2);
            $newPaid = round(min($total, $previouslyPaid + $applied), 2);
            $balance = max(0.0, $total - $newPaid);

            $invoice->amount_paid = $newPaid;
            $invoice->status = $balance <= 0.009
                ? ClearanceStatus::Paid->value
                : ClearanceStatus::PartPayment->value;
            $invoice->save();

            AuditLog::record('momo_payment_cleared', 'finance_record', $invoice->invoice_number, [
                'transaction_reference' => $locked->transaction_reference,
                'amount_paid' => $locked->amount,
                'applied_amount' => $applied,
                'remaining_balance' => $balance,
                'invoice_status' => $invoice->status,
            ]);

            $locked->setRelation('financeRecord', $invoice->loadMissing('student'));

            return [
                'status' => PaymentStatus::Successful->value,
                'transaction' => $locked,
                'invoice' => $invoice,
                'newly_cleared' => true,
                'message' => 'Payment successful! Tuition balance updated.',
            ];
        });
    }

    private function getAccessToken(): string
    {
        $basic = base64_encode("{$this->apiUser}:{$this->apiKey}");
        $res = Http::withHeaders([
            'Authorization' => "Basic {$basic}",
            'Ocp-Apim-Subscription-Key' => $this->subscriptionKey,
        ])->post("{$this->baseUrl}/collection/token/");

        return (string) ($res->json('access_token') ?? '');
    }
}
