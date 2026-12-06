<?php

declare(strict_types=1);

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassroomRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:40', 'unique:classrooms,code'],
            'name' => ['required', 'string', 'max:140'],
            'building' => ['nullable', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:5', 'max:1000'],
            'room_type' => ['required', 'string', Rule::in(['lecture_hall', 'computer_lab', 'network_lab', 'hardware_workshop', 'virtual_room'])],
            'facilities' => ['nullable', 'string', 'max:500'],
        ];
    }
}

