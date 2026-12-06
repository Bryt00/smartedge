<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email') ?? $this->input('username') ?? '';
        $this->merge([
            'email' => strtolower(trim((string) $email)),
            'portal' => (string) ($this->input('portal') ?: 'central'),
        ]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:180'],
            'password' => ['required', 'string', 'max:255'],
            'portal' => ['required', 'string', 'in:management,student,instructor,central'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Enter a valid email, matriculation ID, or username.',
            'password.required' => 'Enter your password.',
        ];
    }
}
