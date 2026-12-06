<?php

declare(strict_types=1);

namespace App\Http\Requests\Student;

use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'department' => ['required', 'string'],
            'subject' => ['required', 'string', 'max:180'],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }
}
