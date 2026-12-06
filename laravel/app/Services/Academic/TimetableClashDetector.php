<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Models\Classroom;
use App\Models\CourseSection;
use App\Models\TimetableSlot;

class TimetableClashDetector
{
    /**
     * Check if a proposed timetable slot causes a room, instructor, or section conflict.
     *
     * @return array{has_clash: bool, errors: array<string, string>}
     */
    public function detectClashes(
        int $courseSectionId,
        int $classroomId,
        string $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $ignoreSlotId = null
    ): array {
        $errors = [];

        // Normalize times to HH:MM:SS for strict SQL comparison
        $normStart = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $normEnd = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        if ($normStart >= $normEnd) {
            $errors['end_time'] = 'End time must be strictly after the start time.';

            return [
                'has_clash' => true,
                'errors' => $errors,
            ];
        }

        $section = CourseSection::with(['course', 'instructor.user', 'academicTerm'])->find($courseSectionId);
        if (! $section) {
            $errors['course_section_id'] = 'The selected course section does not exist.';

            return [
                'has_clash' => true,
                'errors' => $errors,
            ];
        }

        $classroom = Classroom::find($classroomId);
        if (! $classroom) {
            $errors['classroom_id'] = 'The selected classroom does not exist.';

            return [
                'has_clash' => true,
                'errors' => $errors,
            ];
        }

        $termId = $section->academic_term_id;

        // Base query for overlapping slots on the same day within the same academic term
        // Two intervals [A, B) and [C, D) overlap if and only if A < D and B > C
        $overlappingQuery = TimetableSlot::query()
            ->with(['courseSection.course', 'courseSection.instructor.user', 'classroom'])
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<', $normEnd)
            ->where('end_time', '>', $normStart)
            ->whereHas('courseSection', function ($q) use ($termId): void {
                $q->where('academic_term_id', $termId)
                    ->whereIn('status', ['scheduled', 'active']);
            });

        if ($ignoreSlotId !== null) {
            $overlappingQuery->where('id', '!=', $ignoreSlotId);
        }

        $overlappingSlots = $overlappingQuery->get();

        // 1. Check Classroom Clash
        $roomClash = $overlappingSlots->firstWhere('classroom_id', $classroomId);
        if ($roomClash) {
            $clashCourse = $roomClash->courseSection?->section_code ?? 'Another section';
            $clashTime = $roomClash->formatted_time_range;
            $errors['classroom_id'] = "Room Clash: {$classroom->code} ({$classroom->name}) is already booked on {$dayOfWeek} ({$clashTime}) for {$clashCourse}.";
        }

        // 2. Check Instructor Clash
        if ($section->instructor_id !== null) {
            $instructorClash = $overlappingSlots->first(function (TimetableSlot $slot) use ($section): bool {
                return $slot->courseSection !== null
                    && $slot->courseSection->instructor_id === $section->instructor_id;
            });

            if ($instructorClash) {
                $instructorName = $section->instructor?->user?->full_name ?? 'Assigned Instructor';
                $clashSection = $instructorClash->courseSection?->section_code ?? 'Another section';
                $clashRoom = $instructorClash->classroom?->code ?? 'Room';
                $clashTime = $instructorClash->formatted_time_range;
                $errors['course_section_id'] = "Instructor Clash: {$instructorName} is already scheduled to teach {$clashSection} in {$clashRoom} on {$dayOfWeek} ({$clashTime}).";
            }
        }

        // 3. Check Course Section Self-Clash
        $sectionClash = $overlappingSlots->firstWhere('course_section_id', $courseSectionId);
        if ($sectionClash && ! isset($errors['course_section_id'])) {
            $clashRoom = $sectionClash->classroom?->code ?? 'Room';
            $clashTime = $sectionClash->formatted_time_range;
            $errors['course_section_id'] = "Section Clash: Section {$section->section_code} already has a session scheduled on {$dayOfWeek} ({$clashTime}) in {$clashRoom}.";
        }

        return [
            'has_clash' => $errors !== [],
            'errors' => $errors,
        ];
    }
}

