<?php

declare(strict_types=1);

namespace App\Actions\Finance;

use App\Enums\ClearanceStatus;
use App\Models\AuditLog;
use App\Models\FinanceRecord;
use App\Models\User;
use App\Services\Academic\AcademicNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdjustInvoiceAction
{
    public function __construct(
        private readonly AcademicNotificationService $notificationService
    ) {}

    /**
     * Apply a fee adjustment, scholarship waiver, or penalty surcharge to an invoice.
     *
     * @param  array{
     *     adjustment_type: 'scholarship'|'waiver'|'discount'|'penalty',
     *     amount: float,
     *     reason: string
     * }  $payload
     *
     * @throws ValidationException
     */
    public function execute(FinanceRecord $invoice, array $payload, User $actor): FinanceRecord
    {
        $amount = round((float) $payload['amount'], 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Adjustment amount must be greater than zero.',
            ]);
        }

        $type = strtolower(trim((string) $payload['adjustment_type']));
        $validTypes = ['scholarship', 'waiver', 'discount', 'penalty'];
        if (! in_array($type, $validTypes, true)) {
            $type = 'discount';
        }

        $reason = trim((string) ($payload['reason'] ?? 'Tuition fee adjustment'));
        if (strlen($reason) < 5) {
            throw ValidationException::withMessages([
                'reason' => 'Please provide an adjustment reason of at least 5 characters.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $amount, $type, $reason, $actor): FinanceRecord {
            $originalTotal = (float) $invoice->total_amount;
            $paid = (float) $invoice->amount_paid;

            if (in_array($type, ['scholarship', 'waiver', 'discount'], true)) {
                // Cannot reduce below amount already paid
                $newTotal = max($paid, $originalTotal - $amount);
            } else {
                // Penalty increases total
                $newTotal = $originalTotal + $amount;
            }

            $invoice->total_amount = $newTotal;
            $newBalance = max(0.0, $newTotal - $paid);

            if ($newBalance <= 0.001) {
                $invoice->status = ClearanceStatus::Paid->value;
            } elseif ($paid > 0) {
                $invoice->status = ClearanceStatus::PartPayment->value;
            } else {
                $invoice->status = ClearanceStatus::PendingInvoice->value;
            }

            $noteEntry = "[" . date('Y-m-d H:i') . " " . strtoupper($type) . " \${$amount} by {$actor->full_name}: {$reason}]";
            $invoice->notes = $invoice->notes ? ($invoice->notes . "\n" . $noteEntry) : $noteEntry;
            $invoice->save();

            AuditLog::record(
                'finance_fee_adjusted',
                'finance_record',
                $invoice->invoice_number,
                [
                    'adjustment_type' => $type,
                    'adjustment_amount' => $amount,
                    'original_total' => $originalTotal,
                    'new_total' => $newTotal,
                    'new_balance' => $newBalance,
                    'reason' => $reason,
                    'adjusted_by' => $actor->email,
                ],
                $actor->id
            );

            // Notify student if student profile has user_id
            $invoice->loadMissing('student');
            if ($invoice->student?->user_id) {
                $typeLabel = ucfirst($type);
                $this->notificationService->notifyUser(
                    (int) $invoice->student->user_id,
                    "Tuition Fee Adjustment: {$invoice->invoice_number}",
                    "Your tuition ledger has been updated ({$typeLabel} of \${$amount} applied: {$reason}). New balance: \${$newBalance}."
                );
            }

            return $invoice;
        });
    }
}

