<?php

declare(strict_types=1);

namespace App\Services\Communications\Gateways;

use App\Services\Communications\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AfricasTalkingSmsGateway implements SmsGatewayInterface
{
    public function __construct(
        private readonly ?string $username = null,
        private readonly ?string $apiKey = null,
        private readonly ?string $senderId = null
    ) {}

    public function send(string $phone, string $message): array
    {
        $cleanPhone = trim($phone);
        $username = $this->username ?: (string) config('services.africastalking.username', '');
        $apiKey = $this->apiKey ?: (string) config('services.africastalking.api_key', '');
        $senderId = $this->senderId ?: config('services.africastalking.from');

        if ($username === '' || $apiKey === '') {
            $mockId = 'SMS-AT-MOCK-' . strtoupper(Str::random(10));
            Log::info("[SMS Gateway: Africa's Talking Mock] Simulating SMS to {$cleanPhone}: {$message}", [
                'provider' => 'africastalking-mock',
                'message_id' => $mockId,
            ]);

            return [
                'success' => true,
                'message_id' => $mockId,
                'provider' => 'africastalking-mock',
                'phone' => $cleanPhone,
                'error' => null,
            ];
        }

        try {
            $endpoint = $username === 'sandbox'
                ? 'https://api.sandbox.africastalking.com/version1/messaging'
                : 'https://api.africastalking.com/version1/messaging';

            $payload = [
                'username' => $username,
                'to' => $cleanPhone,
                'message' => $message,
            ];

            if ($senderId) {
                $payload['from'] = $senderId;
            }

            $response = Http::asForm()
                ->withHeaders(['apiKey' => $apiKey])
                ->post($endpoint, $payload);

            if ($response->successful()) {
                $data = $response->json();
                $recipients = $data['SMSMessageData']['Recipients'] ?? [];
                $first = $recipients[0] ?? [];
                $status = $first['status'] ?? 'Success';
                $messageId = $first['messageId'] ?? ('SMS-AT-' . strtoupper(Str::random(10)));

                return [
                    'success' => in_array($status, ['Success', 'Sent'], true),
                    'message_id' => $messageId,
                    'provider' => 'africastalking',
                    'phone' => $cleanPhone,
                    'error' => null,
                ];
            }

            return [
                'success' => false,
                'message_id' => null,
                'provider' => 'africastalking',
                'phone' => $cleanPhone,
                'error' => 'HTTP ' . $response->status() . ': ' . $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error("[SMS Gateway: Africa's Talking] Exception dispatching SMS: {$e->getMessage()}");

            return [
                'success' => false,
                'message_id' => null,
                'provider' => 'africastalking',
                'phone' => $cleanPhone,
                'error' => $e->getMessage(),
            ];
        }
    }
}

