<?php

declare(strict_types=1);

namespace App\Actions\Finance;

use App\Enums\ClearanceStatus;
use App\Enums\PaymentStatus;
use App\Events\PaymentCleared;
use App\Models\AuditLog;
use App\Models\FinanceRecord;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecordManualPaymentAction
{
    /**
     * Record a manual tuition fee payment (Cash, Bank Transfer, POS, Cheque) and clear ledger.
     *
     * @param  array{
     *     amount: float,
     *     channel: string,
     *     external_reference?: string|null,
     *     payer_message?: string|null,
     *     payee_note?: string|null
     * }  $payload
     *
     * @throws ValidationException
     */
    public function execute(FinanceRecord $invoice, array $payload, User $actor): PaymentTransaction
    {
        $amount = round((float) $payload['amount'], 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be greater than zero.',
            ]);
        }

        $balance = (float) $invoice->balance;
        if ($amount > ($balance + 0.01)) {
            throw ValidationException::withMessages([
                'amount' => "Payment amount (\${$amount}) cannot exceed the outstanding invoice balance (\${$balance}).",
            ]);
        }

        $validChannels = ['cash', 'bank_transfer', 'pos', 'cheque', 'scholarship_grant'];
        $channel = strtolower(trim((string) $payload['channel']));
        if (! in_array($channel, $validChannels, true)) {
            $channel = 'cash';
        }

        return DB::transaction(function () use ($invoice, $payload, $amount, $channel, $actor): PaymentTransaction {
            // Lock the invoice so two concurrent bursar submissions cannot
            // read the same amount_paid and overwrite each other's credit.
            /** @var FinanceRecord $lockedInvoice */
            $lockedInvoice = FinanceRecord::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $balance = (float) $lockedInvoice->balance;
            if ($amount > ($balance + 0.01)) {
                throw ValidationException::withMessages([
                    'amount' => "Payment amount (\${$amount}) cannot exceed the outstanding invoice balance (\${$balance}).",
                ]);
            }

            $externalReference = ! empty($payload['external_reference'])
                ? trim((string) $payload['external_reference'])
                : null;

            // Treat a repeated bank/POS reference as a duplicate submission.
            if ($externalReference !== null && PaymentTransaction::query()
                ->where('finance_record_id', $lockedInvoice->id)
                ->where('channel', $channel)
                ->where('external_reference', $externalReference)
                ->exists()) {
                throw ValidationException::withMessages([
                    'external_reference' => 'A payment with this external reference has already been recorded.',
                ]);
            }

            $refPrefix = match ($channel) {
                'cash' => 'CSH',
                'bank_transfer' => 'BNK',
                'pos' => 'POS',
                'cheque' => 'CHQ',
                default => 'MAN',
            };

            $ref = 'RCPT-' . $refPrefix . '-' . date('Ymd') . '-' . strtoupper(Str::random(6));

            $phoneNumber = ! empty($payload['phone_number'])
                ? trim((string) $payload['phone_number'])
                : ($lockedInvoice->studentProfile?->phone ?? $lockedInvoice->application?->phone ?? 'N/A');

            $transaction = PaymentTransaction::query()->create([
                'finance_record_id' => $lockedInvoice->id,
                'student_id' => $lockedInvoice->student_id,
                'phone_number' => $phoneNumber,
                'transaction_reference' => $ref,
                'external_reference' => $externalReference,
                'amount' => $amount,
                'currency' => $lockedInvoice->currency ?: 'USD',
                'channel' => $channel,
                'status' => PaymentStatus::Successful->value,
                'payer_message' => ! empty($payload['payer_message']) ? trim((string) $payload['payer_message']) : 'Manual payment recorded at bursary desk',
                'payee_note' => ! empty($payload['payee_note']) ? trim((string) $payload['payee_note']) : ('Received by ' . $actor->full_name),
                'paid_at' => now(),
            ]);

            // Update Finance Record
            $newPaid = (float) $lockedInvoice->amount_paid + $amount;
            $lockedInvoice->amount_paid = $newPaid;
            $newBalance = max(0.0, (float) $lockedInvoice->total_amount - $newPaid);

            if ($newBalance <= 0.001) {
                $lockedInvoice->status = ClearanceStatus::Paid->value;
            } else {
                $lockedInvoice->status = ClearanceStatus::PartPayment->value;
            }
            $lockedInvoice->save();

            // Record Immutable Audit Log
            AuditLog::record(
                'manual_payment_recorded',
                'finance_record',
                $lockedInvoice->invoice_number,
                [
                    'transaction_reference' => $ref,
                    'channel' => $channel,
                    'amount_paid' => $amount,
                    'remaining_balance' => $newBalance,
                    'external_reference' => $transaction->external_reference,
                    'recorded_by' => $actor->email,
                ],
                $actor->id
            );

            // Fire Domain Event (dispatches SMS receipt & automated notifications)
            PaymentCleared::dispatch($transaction, $lockedInvoice->fresh());

            return $transaction;
        });
    }
}
