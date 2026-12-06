<?php

declare(strict_types=1);

namespace App\Services\Communications\Contracts;

interface SmsGatewayInterface
{
    /**
     * Send an SMS message to a mobile phone number.
     *
     * @param  string  $phone  Recipient international or local MSISDN
     * @param  string  $message  Text body of the SMS (max 160 GSM chars per segment)
     * @return array{success: bool, message_id: string|null, provider: string, phone: string, error: string|null}
     */
    public function send(string $phone, string $message): array;
}

