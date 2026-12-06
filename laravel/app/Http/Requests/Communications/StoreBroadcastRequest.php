<?php

declare(strict_types=1);

namespace App\Http\Requests\Communications;

use Illuminate\Foundation\Http\FormRequest;

class StoreBroadcastRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('communications.manage') || $this->user()?->hasRole('super_admin');
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'target_audience' => ['required', 'string', 'in:all,program,cohort,staff'],
            'target_program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'target_cohort' => ['nullable', 'string', 'max:64'],
            'priority' => ['required', 'string', 'in:normal,urgent,critical'],
            'send_email' => ['nullable', 'boolean'],
            'send_sms' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}

