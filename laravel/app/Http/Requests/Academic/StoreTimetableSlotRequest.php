<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTimetableSlotRequest extends FormRequest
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
            'course_section_id' => ['required', 'integer', 'exists:course_sections,id'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'day_of_week' => ['required', 'string', Rule::in(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'session_type' => ['required', 'string', Rule::in(['Lecture', 'Practical Lab', 'Workshop', 'Tutorial', 'Seminar'])],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}

