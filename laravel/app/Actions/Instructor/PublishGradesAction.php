<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Academic\AcademicNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishGradesAction
{
    public function __construct(
        private readonly AcademicNotificationService $notificationService
    ) {}
    /**
     * Save or update a spreadsheet matrix of student assessment scores and feedback for a course,
     * and automatically recalculate each student's course progress percentage.
     *
     * @param  array<int|string, array<int|string, array{score?: mixed, feedback?: string|null}>>  $gradesMatrix
     *         Format: [student_id => [assessment_id => ['score' => 38.5, 'feedback' => 'Well done']]]
     * @return array{updated_count: int, course_code: string}
     *
     * @throws ValidationException
     */
    public function execute(Course $course, array $gradesMatrix, User $actor): array
    {
        $assessments = Assessment::query()
            ->where('course_id', $course->id)
            ->get()
            ->keyBy('id');

        if ($assessments->isEmpty()) {
            return [
                'updated_count' => 0,
                'course_code' => $course->code,
            ];
        }

        // Validate scores do not exceed assessment maximum_score or fall below 0
        $errors = [];
        foreach ($gradesMatrix as $studentId => $assessmentEntries) {
            if (! is_array($assessmentEntries)) {
                continue;
            }
            foreach ($assessmentEntries as $assessmentId => $payload) {
                $assId = (int) $assessmentId;
                $assessment = $assessments->get($assId);
                if (! $assessment) {
                    continue;
                }

                $rawScore = $payload['score'] ?? null;
                if ($rawScore === null || $rawScore === '') {
                    continue;
                }

                if (! is_numeric($rawScore)) {
                    $errors["grades.{$studentId}.{$assId}.score"] = "Score for {$assessment->title} must be numeric.";
                    continue;
                }

                $scoreVal = (float) $rawScore;
                $maxVal = (float) $assessment->maximum_score;

                if ($scoreVal < 0 || $scoreVal > $maxVal) {
                    $errors["grades.{$studentId}.{$assId}.score"] = "Score ({$scoreVal}) for {$assessment->title} must be between 0 and {$maxVal}.";
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($course, $assessments, $gradesMatrix, $actor): array {
            $updatedCount = 0;
            $affectedStudentIds = [];

            foreach ($gradesMatrix as $studentId => $assessmentEntries) {
                if (! is_array($assessmentEntries)) {
                    continue;
                }
                $stuId = (int) $studentId;

                foreach ($assessmentEntries as $assessmentId => $payload) {
                    $assId = (int) $assessmentId;
                    $assessment = $assessments->get($assId);
                    if (! $assessment) {
                        continue;
                    }

                    $rawScore = $payload['score'] ?? null;
                    $feedback = isset($payload['feedback']) ? trim((string) $payload['feedback']) : null;

                    if ($rawScore === null || $rawScore === '') {
                        continue;
                    }

                    $scoreVal = round((float) $rawScore, 2);

                    AssessmentResult::query()->updateOrCreate(
                        [
                            'assessment_id' => $assId,
                            'student_id' => $stuId,
                        ],
                        [
                            'score' => $scoreVal,
                            'feedback' => $feedback !== '' ? $feedback : null,
                            'graded_by_user_id' => $actor->id,
                            'graded_at' => now(),
                        ]
                    );

                    $updatedCount++;
                    $affectedStudentIds[$stuId] = $stuId;
                }
            }

            // Recalculate course enrollment progress & completion status for affected students
            $totalAssessmentsCount = $assessments->count();
            if ($totalAssessmentsCount > 0 && $affectedStudentIds !== []) {
                foreach ($affectedStudentIds as $stuId) {
                    $gradedCount = AssessmentResult::query()
                        ->where('student_id', $stuId)
                        ->whereIn('assessment_id', $assessments->keys()->all())
                        ->whereNotNull('score')
                        ->count();

                    $progressPercent = (int) min(100, round(($gradedCount / $totalAssessmentsCount) * 100));
                    $newStatus = $progressPercent >= 100 ? 'completed' : 'enrolled';

                    CourseEnrollment::query()
                        ->where('course_id', $course->id)
                        ->where('student_id', $stuId)
                        ->update([
                            'progress_percent' => $progressPercent,
                            'status' => $newStatus,
                        ]);

                    $studentUserId = StudentProfile::query()->where('id', $stuId)->value('user_id');
                    if ($studentUserId) {
                        $this->notificationService->notifyUser(
                            (int) $studentUserId,
                            "Official Grades Published: {$course->code}",
                            "Your instructor published updated assessment grades for {$course->code}: {$course->title}. View your updated GPA standing on your dashboard."
                        );
                    }
                }
            }

            AuditLog::record(
                'course_grades_published',
                'course',
                $course->code,
                [
                    'course_id' => $course->id,
                    'updated_results_count' => $updatedCount,
                    'students_affected' => count($affectedStudentIds),
                    'graded_by' => $actor->email,
                ],
                $actor->id
            );

            return [
                'updated_count' => $updatedCount,
                'course_code' => $course->code,
            ];
        });
    }
}

