<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Finance\ProcessMomoPaymentAction;
use App\Http\Requests\Student\InitiatePaymentRequest;
use App\Models\FinanceRecord;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

class MomoPaymentController extends Controller
{
    public function __construct(
        private readonly ProcessMomoPaymentAction $paymentAction
    ) {}

    public function initiate(InitiatePaymentRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $invoiceNum = $request->invoiceNumber();
        $phoneNumber = $request->phoneNumber();
        $amount = $request->paymentAmount();

        if (empty($invoiceNum) || empty($phoneNumber) || $amount <= 0) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Please provide invoice number, phone number, and a valid amount.'], 422);
            }

            return back()->withErrors(['amount' => 'Please provide invoice number, phone number, and a valid amount.']);
        }

        $invoice = FinanceRecord::query()
            ->with('student')
            ->where('invoice_number', $invoiceNum)
            ->first();

        if (! $invoice) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Invoice not found.'], 404);
            }

            return back()->withErrors(['invoice' => 'Invoice not found.']);
        }

        // Verify that user is the student owning this invoice or has financial management rights
        $isOwner = $invoice->student && (
            (int) $invoice->student->user_id === (int) $user->id
            || strtolower((string) $invoice->student->email) === strtolower($user->email)
        );
        $canManage = $user->hasAnyRole(['super_admin', 'academy_director', 'finance']);

        if (! $isOwner && ! $canManage) {
            throw new AccessDeniedHttpException('You are not authorized to pay for this invoice.');
        }

        try {
            $transaction = $this->paymentAction->execute(
                $invoice,
                $phoneNumber,
                $amount,
                "Tuition fee payment for {$invoice->invoice_number}"
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Payment request sent. Approve the prompt on your mobile phone.',
                    'reference' => $transaction->transaction_reference,
                    'amount' => (float) $transaction->amount,
                    'currency' => $transaction->currency,
                    'status' => $transaction->status,
                ]);
            }

            return redirect()->route('student.receipt', ['reference' => $transaction->transaction_reference])
                ->with('payment_success', "Payment of \${$amount} successfully completed for invoice {$invoice->invoice_number}.");
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }

            return back()->withErrors(['amount' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unable to initiate MoMo payment at this time.'], 500);
            }

            return back()->withErrors(['amount' => 'Unable to initiate MoMo payment at this time.']);
        }
    }

    public function status(Request $request, string $reference): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json(['ok' => false, 'error' => 'Unauthenticated.'], 401);
        }

        try {
            $result = $this->paymentAction->verify($reference);
            /** @var PaymentTransaction $tx */
            $tx = $result['transaction'];
            /** @var FinanceRecord $inv */
            $inv = $result['invoice'];

            $isOwner = $inv->student && (
                (int) $inv->student->user_id === (int) $user->id
                || strtolower((string) $inv->student->email) === strtolower($user->email)
            );
            $canManage = $user->hasAnyRole(['super_admin', 'academy_director', 'finance']);

            if (! $isOwner && ! $canManage) {
                return response()->json(['ok' => false, 'error' => 'You are not authorized to view status for this payment.'], 403);
            }

            return response()->json([
                'ok' => true,
                'status' => $result['status'],
                'message' => $result['message'],
                'reference' => $tx->transaction_reference,
                'amountPaid' => (float) $tx->amount,
                'currency' => $tx->currency,
                'invoiceNumber' => $inv->invoice_number,
                'invoiceStatus' => $inv->status,
                'newBalance' => $inv->balance,
                'totalAmount' => (float) $inv->total_amount,
                'totalPaid' => (float) $inv->amount_paid,
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 404);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'Error verifying payment status.'], 500);
        }
    }

    public function callback(Request $request): JsonResponse
    {
        // Mock payments clear synchronously at initiation. Never let an
        // unauthenticated callback drive the mock auto-success path.
        if ((bool) config('smartedge.momo.mock_mode', true) || empty(config('smartedge.momo.subscription_key'))) {
            return response()->json(['status' => 'IGNORED']);
        }

        $secret = trim((string) config('smartedge.momo.callback_secret', ''));
        if ($secret !== '') {
            $provided = (string) ($request->header('X-Momo-Callback-Secret') ?? $request->input('secret', ''));

            if (! hash_equals($secret, $provided)) {
                return response()->json(['status' => 'REJECTED'], 403);
            }
        }

        $ref = trim((string) $request->input('externalId', $request->header('X-Reference-Id', '')));
        if ($ref === '' || ! preg_match('/^[A-Za-z0-9\-_]{1,64}$/', $ref)) {
            return response()->json(['status' => 'RECEIVED']);
        }

        // Callbacks are only a hint: accept known references (our own
        // transaction reference or the MTN external UUID) and confirm the
        // real settlement status with the gateway. Never trust callback data.
        $transaction = PaymentTransaction::query()
            ->where('transaction_reference', $ref)
            ->orWhere('external_reference', $ref)
            ->first();

        if ($transaction === null) {
            return response()->json(['status' => 'RECEIVED']);
        }

        try {
            $this->paymentAction->verify($transaction->transaction_reference);
        } catch (Throwable $e) {
            report($e);
        }

        return response()->json(['status' => 'RECEIVED']);
    }
}
