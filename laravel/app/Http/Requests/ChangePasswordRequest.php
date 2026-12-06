<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'currentPassword' => ['required', 'string'],
            'newPassword' => [
                'required',
                'string',
                'min:12',
                'different:currentPassword',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/\d/',
                'regex:/[^A-Za-z0-9]/',
            ],
            'confirmPassword' => ['required', 'string', 'same:newPassword'],
        ];
    }

    public function messages(): array
    {
        return [
            'newPassword.min' => 'Use at least 12 characters with uppercase, lowercase, a number, and a symbol.',
            'newPassword.different' => 'Your new permanent password must be different from your temporary password.',
            'newPassword.regex' => 'Use at least 12 characters with uppercase, lowercase, a number, and a symbol.',
            'confirmPassword.required' => 'Please confirm your new password.',
            'confirmPassword.same' => 'The new passwords do not match.',
        ];
    }
}
