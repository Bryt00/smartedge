<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\DepartmentAssignment;
use Illuminate\Foundation\Http\FormRequest;

class AssignmentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('manage', DepartmentAssignment::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'operation' => (string) ($this->input('operation') ?: 'save'),
            'assignedRole' => trim((string) ($this->input('assignedRole') ?: 'Assigned Officer')),
            'assignmentType' => trim((string) ($this->input('assignmentType') ?: 'Supporting Assignment')),
        ]);
    }

    public function rules(): array
    {
        return [
            'department' => ['required', 'string', 'max:120'],
            'staffId' => ['required', 'string', 'max:40'],
            'assignedRole' => ['nullable', 'string', 'max:180'],
            'assignmentType' => ['nullable', 'string', 'max:120'],
            'operation' => ['required', 'string', 'in:save,remove'],
        ];
    }

    public function messages(): array
    {
        return [
            'operation.in' => 'Invalid assignment operation.',
        ];
    }
}
