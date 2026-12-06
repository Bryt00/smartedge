<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCourseSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (
            $this->user()->can('timetable.manage')
            || $this->user()->hasAnyRole(['super_admin', 'academy_director', 'department_lead'])
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'academic_term_id' => ['required', 'integer', 'exists:academic_terms,id'],
            'instructor_id' => ['nullable', 'integer', 'exists:instructor_profiles,id'],
            'section_code' => ['required', 'string', 'max:60', 'unique:course_sections,section_code'],
            'cohort_name' => ['nullable', 'string', 'max:100'],
            'delivery_mode' => ['required', 'string', Rule::in(['In-person', 'Online', 'Hybrid'])],
            'max_capacity' => ['required', 'integer', 'min:5', 'max:500'],
        ];
    }
}

