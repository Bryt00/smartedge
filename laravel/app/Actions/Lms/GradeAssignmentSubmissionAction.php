<?php

declare(strict_types=1);

namespace App\Actions\Lms;

use App\Models\AssessmentResult;
use App\Models\AuditLog;
use App\Models\LmsAssignmentSubmission;
use App\Models\User;
use App\Services\Academic\AcademicNotificationService;
use App\Services\Lms\CourseProgressSynchronizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeAssignmentSubmissionAction
{
    public function __construct(
        private readonly CourseProgressSynchronizer $progressSync,
        private readonly AcademicNotificationService $notificationService
    ) {}

    /**
     * Grade a student's LMS assignment submission and synchronize with AssessmentResult & GPA transcript.
     *
     * @throws ValidationException
     */
    public function execute(
        LmsAssignmentSubmission $submission,
        float $score,
        ?string $tutorFeedback,
        User $tutor
    ): LmsAssignmentSubmission {
        $submission->load(['assignment.course', 'student']);
        $assignment = $submission->assignment;
        $maxScore = (float) ($assignment?->max_score ?? 100.0);

        if ($score < 0 || $score > $maxScore) {
            throw ValidationException::withMessages([
                'score' => "Score must be between 0 and {$maxScore}.",
            ]);
        }

        return DB::transaction(function () use ($submission, $assignment, $score, $tutorFeedback, $tutor): LmsAssignmentSubmission {
            $roundedScore = round($score, 2);

            $submission->update([
                'score' => $roundedScore,
                'tutor_feedback' => $tutorFeedback,
                'status' => 'graded',
                'graded_by_user_id' => $tutor->id,
                'graded_at' => now(),
            ]);

            if ($assignment && $assignment->assessment_id !== null && $submission->student) {
                AssessmentResult::query()->updateOrCreate(
                    [
                        'assessment_id' => $assignment->assessment_id,
                        'student_id' => $submission->student_id,
                    ],
                    [
                        'score' => $roundedScore,
                        'feedback' => $tutorFeedback ?: 'Graded via LMS Assignment Dropbox.',
                        'graded_by_user_id' => $tutor->id,
                        'graded_at' => now(),
                    ]
                );
            }

            if ($assignment?->course && $submission->student) {
                $this->progressSync->sync($assignment->course, $submission->student);
            }

            if ($submission->student?->user_id) {
                $maxPts = (float) ($assignment?->max_score ?? 100);
                $this->notificationService->notifyUser(
                    (int) $submission->student->user_id,
                    "Assignment Graded: {$assignment?->title}",
                    "Your submission for '{$assignment?->title}' was graded: {$roundedScore} / {$maxPts} pts. Tutor feedback: " . ($tutorFeedback ?: 'Completed.')
                );
            }

            AuditLog::record(
                'lms_assignment_graded',
                'lms_assignment_submission',
                (string) $submission->id,
                [
                    'assignment_id' => $assignment?->id,
                    'student_number' => $submission->student?->student_number,
                    'score' => $roundedScore,
                    'max_score' => (float) ($assignment?->max_score ?? 100),
                    'graded_by' => $tutor->email,
                ],
                $tutor->id
            );

            return $submission;
        });
    }
}

