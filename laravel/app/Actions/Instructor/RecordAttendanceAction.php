<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\CourseEnrollment;
use App\Models\CourseSection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordAttendanceAction
{
    /**
     * Record or update a batch of attendance statuses for a course section on a given session date.
     *
     * @param  array<int|string, string>  $attendanceMap  Map of enrollment_id => status (present|late|absent|excused)
     * @param  array<int|string, string|null>  $remarksMap  Optional map of enrollment_id => remark note
     * @return array{recorded_count: int, session_date: string, section_code: string}
     */
    public function execute(CourseSection $section, string $sessionDate, array $attendanceMap, User $actor, array $remarksMap = []): array
    {
        $validStatuses = ['present', 'late', 'absent', 'excused'];

        return DB::transaction(function () use ($section, $sessionDate, $attendanceMap, $actor, $remarksMap, $validStatuses): array {
            // Fetch valid enrollments for this course/section
            $validEnrollmentIds = CourseEnrollment::query()
                ->where('course_id', $section->course_id)
                ->where(function ($q) use ($section): void {
                    $q->where('course_section_id', $section->id)
                        ->orWhereNull('course_section_id');
                })
                ->pluck('id')
                ->all();

            $validLookup = array_flip($validEnrollmentIds);
            $recordedCount = 0;

            foreach ($attendanceMap as $enrollmentId => $status) {
                $enrId = (int) $enrollmentId;
                $normStatus = strtolower(trim((string) $status));

                if (! isset($validLookup[$enrId]) || ! in_array($normStatus, $validStatuses, true)) {
                    continue;
                }

                $remarkText = isset($remarksMap[$enrollmentId]) ? trim((string) $remarksMap[$enrollmentId]) : null;
                if ($remarkText === '') {
                    $remarkText = null;
                }

                $payload = [
                    'status' => $normStatus,
                    'recorded_by_user_id' => $actor->id,
                    'recorded_at' => now(),
                ];

                if (array_key_exists($enrollmentId, $remarksMap) || array_key_exists((string) $enrId, $remarksMap)) {
                    $payload['remarks'] = $remarkText;
                }

                AttendanceRecord::query()->updateOrCreate(
                    [
                        'enrollment_id' => $enrId,
                        'session_date' => $sessionDate,
                    ],
                    $payload
                );

                $recordedCount++;
            }

            AuditLog::record(
                'attendance_roster_recorded',
                'course_section',
                $section->section_code,
                [
                    'course_section_id' => $section->id,
                    'course_id' => $section->course_id,
                    'session_date' => $sessionDate,
                    'recorded_count' => $recordedCount,
                    'recorded_by' => $actor->email,
                ],
                $actor->id
            );

            return [
                'recorded_count' => $recordedCount,
                'session_date' => $sessionDate,
                'section_code' => $section->section_code,
            ];
        });
    }
}

