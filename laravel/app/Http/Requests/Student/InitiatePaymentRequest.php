<?php

declare(strict_types=1);

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class InitiatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'invoiceNumber' => ['sometimes', 'string'],
            'invoice_number' => ['sometimes', 'string'],
            'phoneNumber' => ['sometimes', 'string'],
            'phone_number' => ['sometimes', 'string'],
            'amount' => ['required', 'numeric', 'min:0.5'],
        ];
    }

    public function invoiceNumber(): string
    {
        return (string) $this->input('invoiceNumber', $this->input('invoice_number', ''));
    }

    public function phoneNumber(): string
    {
        return (string) $this->input('phoneNumber', $this->input('phone_number', ''));
    }

    public function paymentAmount(): float
    {
        return (float) $this->input('amount', 0);
    }
}
