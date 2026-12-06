<?php

declare(strict_types=1);

namespace App\Actions\Lms;

use App\Models\AssessmentResult;
use App\Models\AuditLog;
use App\Models\LmsQuizAttempt;
use App\Models\User;
use App\Services\Academic\AcademicNotificationService;
use App\Services\Lms\CourseProgressSynchronizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OverrideQuizScoreAction
{
    public function __construct(
        private readonly CourseProgressSynchronizer $progressSync,
        private readonly AcademicNotificationService $notificationService
    ) {}

    /**
     * Approve Gemini AI draft marks or manually adjust/override a student's quiz attempt score & feedback.
     *
     * @param  array<int|string, float>|null  $questionPointsOverride  Optional map of question_id => finalized points
     *
     * @throws ValidationException
     */
    public function execute(
        LmsQuizAttempt $attempt,
        float $overrideScore,
        ?string $tutorFeedback,
        User $tutor,
        bool $approveAiDraft = false,
        ?array $questionPointsOverride = null
    ): LmsQuizAttempt {
        $attempt->load(['quiz.course', 'student']);
        $quiz = $attempt->quiz;
        $maxScore = (float) ($quiz?->max_score ?? 100.0);

        if ($overrideScore < 0 || $overrideScore > $maxScore) {
            throw ValidationException::withMessages([
                'override_score' => "Score must be between 0 and {$maxScore}.",
            ]);
        }

        return DB::transaction(function () use (
            $attempt,
            $quiz,
            $overrideScore,
            $tutorFeedback,
            $tutor,
            $approveAiDraft,
            $questionPointsOverride
        ): LmsQuizAttempt {
            $roundedScore = round($overrideScore, 2);
            $breakdown = is_array($attempt->grading_breakdown_json) ? $attempt->grading_breakdown_json : [];

            if (is_array($questionPointsOverride) && $questionPointsOverride !== []) {
                foreach ($questionPointsOverride as $qid => $pts) {
                    $key = isset($breakdown[$qid]) ? $qid : (string) $qid;
                    if (isset($breakdown[$key]) && is_array($breakdown[$key])) {
                        $maxQ = (float) ($breakdown[$key]['max_points'] ?? 100.0);
                        $clampedQ = max(0.0, min($maxQ, round((float) $pts, 2)));
                        $breakdown[$key]['points_awarded'] = $clampedQ;
                        $breakdown[$key]['is_correct'] = $maxQ > 0 ? (($clampedQ / $maxQ) >= 0.7) : false;
                    }
                }
            } elseif ($approveAiDraft) {
                // Promote AI recommended per-question points to points_awarded on approval
                foreach ($breakdown as $key => $row) {
                    if (is_array($row) && isset($row['ai_points_recommended'])) {
                        $breakdown[$key]['points_awarded'] = round((float) $row['ai_points_recommended'], 2);
                    }
                }
            }

            $aiSuggested = $attempt->ai_suggested_score !== null ? round((float) $attempt->ai_suggested_score, 2) : null;
            $isExactAiApproval = $approveAiDraft && ($aiSuggested === null || abs($roundedScore - $aiSuggested) < 0.01);

            $effectiveFeedback = trim((string) ($tutorFeedback ?? ''));
            if ($effectiveFeedback === '' && $approveAiDraft && $attempt->ai_feedback_summary) {
                $effectiveFeedback = (string) $attempt->ai_feedback_summary;
            }

            $newAiStatus = $isExactAiApproval
                ? 'approved'
                : (($attempt->ai_review_status && $attempt->ai_review_status !== 'not_applicable') ? 'adjusted' : 'not_applicable');

            $attempt->update([
                'grading_breakdown_json' => $breakdown,
                'override_score' => $isExactAiApproval ? null : $roundedScore,
                'final_score' => $roundedScore,
                'tutor_feedback' => $effectiveFeedback !== '' ? $effectiveFeedback : null,
                'overridden_by_user_id' => $tutor->id,
                'status' => $isExactAiApproval ? 'submitted' : 'overridden',
                'ai_review_status' => $newAiStatus,
                'approved_by_user_id' => $tutor->id,
                'approved_at' => now(),
            ]);

            if ($quiz && $quiz->assessment_id !== null && $attempt->student) {
                $bestScore = LmsQuizAttempt::query()
                    ->where('lms_quiz_id', $quiz->id)
                    ->where('student_id', $attempt->student_id)
                    ->whereNotNull('submitted_at')
                    ->where('ai_review_status', '!=', 'pending_tutor_approval')
                    ->max('final_score');

                if ($bestScore !== null) {
                    AssessmentResult::query()->updateOrCreate(
                        [
                            'assessment_id' => $quiz->assessment_id,
                            'student_id' => $attempt->student_id,
                        ],
                        [
                            'score' => (float) $bestScore,
                            'feedback' => $effectiveFeedback !== '' ? $effectiveFeedback : 'Quiz marks reviewed, approved, and synced by instructor.',
                            'graded_by_user_id' => $tutor->id,
                            'graded_at' => now(),
                        ]
                    );
                }
            }

            if ($quiz?->course && $attempt->student) {
                $this->progressSync->sync($quiz->course, $attempt->student);
            }

            if ($attempt->student?->user_id) {
                $maxPts = (float) ($quiz?->max_score ?? 100);
                $titlePrefix = $approveAiDraft ? 'Quiz Results Published' : 'Quiz Score Updated';
                $this->notificationService->notifyUser(
                    (int) $attempt->student->user_id,
                    "{$titlePrefix}: {$quiz?->title}",
                    "Your instructor finalized '{$quiz?->title}' at {$roundedScore} / {$maxPts} pts."
                    . ($effectiveFeedback !== '' ? " Feedback: {$effectiveFeedback}" : '')
                );
            }

            AuditLog::record(
                $approveAiDraft ? 'lms_quiz_ai_draft_approved' : 'lms_quiz_score_overridden',
                'lms_quiz_attempt',
                (string) $attempt->id,
                [
                    'quiz_id' => $quiz?->id,
                    'student_number' => $attempt->student?->student_number,
                    'previous_auto_score' => (float) $attempt->auto_score,
                    'ai_suggested_score' => $aiSuggested,
                    'final_score' => $roundedScore,
                    'ai_review_status' => $newAiStatus,
                    'reviewed_by' => $tutor->email,
                ],
                $tutor->id
            );

            return $attempt;
        });
    }
}
