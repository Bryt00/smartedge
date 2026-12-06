<?php

declare(strict_types=1);

namespace App\Services\Communications\Gateways;

use App\Services\Communications\Contracts\SmsGatewayInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TwilioSmsGateway implements SmsGatewayInterface
{
    public function __construct(
        private readonly ?string $accountSid = null,
        private readonly ?string $authToken = null,
        private readonly ?string $fromNumber = null
    ) {}

    public function send(string $phone, string $message): array
    {
        $cleanPhone = trim($phone);
        $sid = $this->accountSid ?: (string) config('services.twilio.sid', '');
        $token = $this->authToken ?: (string) config('services.twilio.token', '');
        $from = $this->fromNumber ?: config('services.twilio.from');

        if ($sid === '' || $token === '' || ! $from) {
            $mockId = 'SMS-TW-MOCK-' . strtoupper(Str::random(10));
            Log::info("[SMS Gateway: Twilio Mock] Simulating SMS to {$cleanPhone}: {$message}", [
                'provider' => 'twilio-mock',
                'message_id' => $mockId,
            ]);

            return [
                'success' => true,
                'message_id' => $mockId,
                'provider' => 'twilio-mock',
                'phone' => $cleanPhone,
                'error' => null,
            ];
        }

        try {
            $endpoint = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";

            $response = Http::withBasicAuth($sid, $token)
                ->asForm()
                ->post($endpoint, [
                    'To' => $cleanPhone,
                    'From' => $from,
                    'Body' => $message,
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'success' => true,
                    'message_id' => $data['sid'] ?? ('SMS-TW-' . strtoupper(Str::random(10))),
                    'provider' => 'twilio',
                    'phone' => $cleanPhone,
                    'error' => null,
                ];
            }

            return [
                'success' => false,
                'message_id' => null,
                'provider' => 'twilio',
                'phone' => $cleanPhone,
                'error' => 'HTTP ' . $response->status() . ': ' . $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error("[SMS Gateway: Twilio] Exception dispatching SMS: {$e->getMessage()}");

            return [
                'success' => false,
                'message_id' => null,
                'provider' => 'twilio',
                'phone' => $cleanPhone,
                'error' => $e->getMessage(),
            ];
        }
    }
}

