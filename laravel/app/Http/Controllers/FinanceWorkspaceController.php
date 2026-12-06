<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Finance\AdjustInvoiceAction;
use App\Actions\Finance\RecordManualPaymentAction;
use App\Models\FinanceRecord;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceWorkspaceController extends Controller
{
    public function __construct(
        private readonly RecordManualPaymentAction $manualPaymentAction,
        private readonly AdjustInvoiceAction $adjustInvoiceAction
    ) {}

    /**
     * Record a manual payment (Cash, Bank Transfer, POS, Cheque) against a student invoice.
     */
    public function manualPayment(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->can('finance.manage') && ! $user->hasRole('super_admin')) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to record manual payments.');
        }

        $validated = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:finance_records,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'channel' => ['required', 'string', 'in:cash,bank_transfer,pos,cheque,scholarship_grant'],
            'external_reference' => ['nullable', 'string', 'max:120'],
            'payer_message' => ['nullable', 'string', 'max:255'],
            'payee_note' => ['nullable', 'string', 'max:255'],
        ]);

        $invoice = FinanceRecord::query()->findOrFail($validated['invoice_id']);

        $tx = $this->manualPaymentAction->execute($invoice, $validated, $user);

        return redirect()
            ->route('portal.finance')
            ->with('finance_success', "Manual payment of \${$tx->amount} ({$tx->channel}) recorded successfully under Reference {$tx->transaction_reference}.");
    }

    /**
     * Apply a scholarship waiver, fee discount, or penalty surcharge to an invoice.
     */
    public function adjustInvoice(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->can('finance.manage') && ! $user->hasRole('super_admin')) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to adjust student invoices.');
        }

        $validated = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:finance_records,id'],
            'adjustment_type' => ['required', 'string', 'in:scholarship,waiver,discount,penalty'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $invoice = FinanceRecord::query()->findOrFail($validated['invoice_id']);

        $updated = $this->adjustInvoiceAction->execute($invoice, $validated, $user);

        $typeLabel = ucfirst($validated['adjustment_type']);

        return redirect()
            ->route('portal.finance')
            ->with('finance_success', "{$typeLabel} of \${$validated['amount']} applied to Invoice {$updated->invoice_number}. New balance: \${$updated->balance}.");
    }

    /**
     * Stream a CSV export of filtered financial payment transactions.
     */
    public function exportTransactionsCsv(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->can('finance.view') && ! $user->hasRole('super_admin')) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to export financial transactions.');
        }

        $query = PaymentTransaction::query()
            ->with(['financeRecord.student'])
            ->orderByDesc('created_at');

        if ($channel = $request->query('channel')) {
            if ($channel !== 'all') {
                $query->where('channel', $channel);
            }
        }

        if ($status = $request->query('status')) {
            if ($status !== 'all') {
                $query->where('status', strtoupper($status));
            }
        }

        if ($from = $request->query('from_date')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->query('to_date')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $transactions = $query->get();
        $filename = 'finance_transactions_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($transactions): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Transaction Reference',
                'Date & Time',
                'Invoice Number',
                'Student Matrix ID',
                'Student Name',
                'Program',
                'Payment Channel',
                'Amount',
                'Currency',
                'Status',
                'External Ref / Bank Slip',
                'Payer Message / Note',
            ]);

            foreach ($transactions as $tx) {
                fputcsv($handle, ExportController::sanitizeCsvRow([
                    $tx->transaction_reference,
                    $tx->created_at?->format('Y-m-d H:i:s') ?? '',
                    $tx->financeRecord?->invoice_number ?? 'N/A',
                    $tx->financeRecord?->student?->student_number ?? ($tx->student_id ? 'ID: ' . $tx->student_id : 'N/A'),
                    $tx->financeRecord?->student?->full_name ?? 'Student',
                    $tx->financeRecord?->student?->program_name ?? 'N/A',
                    strtoupper($tx->channel),
                    number_format((float) $tx->amount, 2, '.', ''),
                    $tx->currency ?: 'USD',
                    $tx->status,
                    $tx->external_reference ?? '',
                    $tx->payer_message ?: ($tx->payee_note ?? ''),
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * View or print an official multi-channel bursary payment receipt.
     */
    public function receipt(Request $request, string $reference): InertiaResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var PaymentTransaction $transaction */
        $transaction = PaymentTransaction::query()
            ->with(['financeRecord.student', 'financeRecord.application', 'student'])
            ->where('transaction_reference', $reference)
            ->firstOrFail();

        $student = $transaction->student ?: $transaction->financeRecord?->student;

        // Check authorization: finance staff/admin OR the student owner, or valid signed route
        if (! $user) {
            if (! $request->hasValidSignature()) {
                return redirect()->guest('/login')->with('error', 'Please log in to view this official receipt.');
            }
        } else {
            $isStaff = $user->hasAnyRole(['finance', 'super_admin', 'academy_director']);
            $isOwner = ($student && $student->user_id === $user->id)
                || ($student && strtolower((string) $student->email) === strtolower((string) $user->email))
                || ($transaction->student_id && $user->studentProfile && $transaction->student_id === $user->studentProfile->id);

            if (! $isStaff && ! $isOwner) {
                abort(Response::HTTP_FORBIDDEN, 'Unauthorized to view this transaction receipt.');
            }
        }

        $channelLabels = [
            'cash' => 'Campus Bursary Cash Settlement',
            'bank_transfer' => 'Bank Wire / Direct Deposit',
            'pos' => 'POS Terminal Card Payment',
            'cheque' => 'Bank Cheque / Draft',
            'momo' => 'Mobile Money (MoMo) Push',
        ];

        return Inertia::render('Shared/PaymentReceipt', [
            'transaction' => $transaction,
            'invoice' => $transaction->financeRecord,
            'student' => $student,
            'heading' => 'Official Student Accounts & Treasury Clearance',
            'channelLabel' => $channelLabels[$transaction->channel] ?? 'Official Payment',
            'title' => 'Official Student Accounts & Treasury Clearance — ' . $transaction->transaction_reference,
        ]);
    }
}

