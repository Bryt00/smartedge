<?php

declare(strict_types=1);

namespace App\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (
            $this->user()->can('instructor.grade')
            || $this->user()->hasAnyRole(['instructor', 'super_admin', 'academy_director', 'department_lead'])
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'course_section_id' => ['required', 'integer', 'exists:course_sections,id'],
            'session_date' => ['required', 'date'],
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*' => ['required', 'string', Rule::in(['present', 'late', 'absent', 'excused'])],
            'remarks' => ['nullable', 'array'],
            'remarks.*' => ['nullable', 'string', 'max:255'],
        ];
    }
}

