<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\WorkflowCase;
use Illuminate\Foundation\Http\FormRequest;

class CaseActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('act', WorkflowCase::class);
    }

    public function rules(): array
    {
        $action = (string) $this->input('action', '');
        $reasonRules = in_array($action, ['approve', 'deny', 'pending'], true)
            ? ['required', 'string', 'min:8', 'max:2000']
            : ['nullable', 'string', 'max:2000'];

        return [
            'caseId' => ['required', 'string', 'max:40'],
            'action' => ['required', 'string', 'in:approve,deny,pending,next'],
            'reason' => $reasonRules,
        ];
    }

    public function messages(): array
    {
        return [
            'action.in' => 'Invalid case action.',
            'reason.required' => 'Provide a clear decision reason of at least 8 characters.',
            'reason.min' => 'Provide a clear decision reason of at least 8 characters.',
        ];
    }
}
