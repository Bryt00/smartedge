<?php

declare(strict_types=1);

namespace App\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;

class PublishGradesRequest extends FormRequest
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
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'section_id' => ['nullable', 'integer', 'exists:course_sections,id'],
            'grades' => ['required', 'array'],
            'grades.*' => ['array'],
            'grades.*.*.score' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'grades.*.*.feedback' => ['nullable', 'string', 'max:500'],
        ];
    }
}

