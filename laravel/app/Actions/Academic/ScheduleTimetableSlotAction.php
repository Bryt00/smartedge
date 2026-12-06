<?php

declare(strict_types=1);

namespace App\Actions\Academic;

use App\Models\AuditLog;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Academic\TimetableClashDetector;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleTimetableSlotAction
{
    public function __construct(
        private readonly TimetableClashDetector $clashDetector
    ) {}

    /**
     * Validate clashes and schedule a new timetable slot inside an atomic transaction.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function execute(array $data, User $actor): TimetableSlot
    {
        $courseSectionId = (int) $data['course_section_id'];
        $classroomId = (int) $data['classroom_id'];
        $dayOfWeek = (string) $data['day_of_week'];
        $startTime = (string) $data['start_time'];
        $endTime = (string) $data['end_time'];

        $clashCheck = $this->clashDetector->detectClashes(
            $courseSectionId,
            $classroomId,
            $dayOfWeek,
            $startTime,
            $endTime
        );

        if ($clashCheck['has_clash']) {
            throw ValidationException::withMessages($clashCheck['errors']);
        }

        return DB::transaction(function () use ($data, $courseSectionId, $classroomId, $dayOfWeek, $startTime, $endTime, $actor): TimetableSlot {
            $slot = TimetableSlot::query()->create([
                'course_section_id' => $courseSectionId,
                'classroom_id' => $classroomId,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'session_type' => $data['session_type'] ?? 'Lecture',
                'notes' => $data['notes'] ?? null,
            ]);

            $slot->load(['courseSection.course', 'classroom']);

            AuditLog::record(
                'timetable_slot_scheduled',
                'timetable_slot',
                (string) $slot->id,
                [
                    'section_code' => $slot->courseSection?->section_code,
                    'course_code' => $slot->courseSection?->course?->code,
                    'classroom' => $slot->classroom?->code,
                    'day_of_week' => $slot->day_of_week,
                    'time_range' => $slot->formatted_time_range,
                    'session_type' => $slot->session_type,
                ],
                $actor->id
            );

            return $slot;
        });
    }
}

