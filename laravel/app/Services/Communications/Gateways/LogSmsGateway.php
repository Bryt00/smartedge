<?php

declare(strict_types=1);

namespace App\Services\Communications\Gateways;

use App\Services\Communications\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogSmsGateway implements SmsGatewayInterface
{
    /**
     * Send an SMS by recording into system logs (Standard Local/Testing Driver).
     */
    public function send(string $phone, string $message): array
    {
        $cleanPhone = trim($phone);
        $messageId = 'SMS-LOG-' . strtoupper(Str::random(12));

        Log::info("[SMS Gateway: Log Driver] Dispatched to {$cleanPhone}: {$message}", [
            'provider' => 'log',
            'message_id' => $messageId,
            'recipient' => $cleanPhone,
            'char_length' => strlen($message),
        ]);

        return [
            'success' => true,
            'message_id' => $messageId,
            'provider' => 'log',
            'phone' => $cleanPhone,
            'error' => null,
        ];
    }
}
