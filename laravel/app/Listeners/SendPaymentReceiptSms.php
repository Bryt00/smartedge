<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PaymentCleared;
use App\Models\Notification;
use App\Services\Communications\Contracts\SmsGatewayInterface;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Throwable;

class SendPaymentReceiptSms implements ShouldQueueAfterCommit
{
    public function __construct(
        private readonly SmsGatewayInterface $smsGateway
    ) {}

    public function handle(PaymentCleared $event): void
    {
        $event->invoice->loadMissing('student');
        $student = $event->invoice->student;

        $phone = $event->transaction->phone_number ?: $student?->phone;
        if (! $phone) {
            return;
        }

        $amount = number_format((float) $event->transaction->amount, 2);
        $currency = $event->transaction->currency ?: 'USD';
        $inv = $event->invoice->invoice_number ?: 'Tuition';
        $ref = $event->transaction->transaction_reference;

        $message = "SmartEdge Receipt: Payment of {$amount} {$currency} for Invoice {$inv} cleared successfully. Ref: {$ref}. Balance: " . number_format((float) $event->invoice->balance, 2) . " {$currency}.";

        try {
            $result = $this->smsGateway->send((string) $phone, $message);

            Notification::query()->create([
                'user_id' => $student?->user_id,
                'channel' => 'sms',
                'subject_name' => "SMS: Payment Receipt {$inv}",
                'message' => $message,
                'status' => $result['success'] ? 'sent' : 'failed',
                'created_at' => now(),
                'sent_at' => $result['success'] ? now() : null,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}

