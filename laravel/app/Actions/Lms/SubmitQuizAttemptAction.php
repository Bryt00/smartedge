<?php

declare(strict_types=1);

namespace App\Actions\Lms;

use App\Models\AssessmentResult;
use App\Models\AuditLog;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\StudentProfile;
use App\Services\Academic\AcademicNotificationService;
use App\Services\Ai\AiAssessmentService;
use App\Services\Lms\CourseProgressSynchronizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitQuizAttemptAction
{
    public function __construct(
        private readonly CourseProgressSynchronizer $progressSync,
        private readonly AcademicNotificationService $notificationService,
        private readonly AiAssessmentService $aiService
    ) {}

    /**
     * Evaluate, AI-assist mark (as draft when configured), and persist a student's quiz attempt.
     *
     * @param  array<int|string, string>  $answersMap  Map of question_id => student_answer
     *
     * @throws ValidationException
     */
    public function execute(LmsQuiz $quiz, StudentProfile $student, array $answersMap): LmsQuizAttempt
    {
        if (! $quiz->is_published) {
            throw ValidationException::withMessages([
                'quiz' => 'This quiz is currently unpublished.',
            ]);
        }

        $now = now();

        if ($quiz->available_from !== null && $now->lessThan($quiz->available_from)) {
            throw ValidationException::withMessages([
                'quiz' => "This quiz is not open yet. It opens on {$quiz->available_from->format('M d, Y H:i')}.",
            ]);
        }

        $isPastDue = $quiz->due_at !== null && $now->greaterThan($quiz->due_at);
        if ($isPastDue && ! $quiz->allow_late) {
            throw ValidationException::withMessages([
                'quiz' => "Deadline Expired: The time window for '{$quiz->title}' closed on {$quiz->due_at->format('M d, Y H:i')} and late submissions are locked by the tutor.",
            ]);
        }

        // Enforce configurable max_attempts limit (default 1 until tutor resets or allows more attempts)
        $submittedAttemptsCount = LmsQuizAttempt::query()
            ->where('lms_quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->whereNotNull('submitted_at')
            ->count();

        $maxAttempts = max(1, (int) ($quiz->max_attempts ?? 1));

        if ($submittedAttemptsCount >= $maxAttempts) {
            throw ValidationException::withMessages([
                'quiz' => "Quiz Already Submitted: You have used all {$submittedAttemptsCount} of {$maxAttempts} allowed attempt(s) for '{$quiz->title}'. Contact your course instructor if you need a retake reset.",
            ]);
        }

        $inProgressAttempt = LmsQuizAttempt::query()
            ->where('lms_quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->whereNull('submitted_at')
            ->first();

        $timerExpired = false;
        if ($inProgressAttempt && $inProgressAttempt->expires_at !== null && $now->greaterThan($inProgressAttempt->expires_at)) {
            $timerExpired = true;
            if (! $quiz->allow_late) {
                throw ValidationException::withMessages([
                    'quiz' => "Time Limit Expired: Your {$quiz->time_limit_minutes}-minute timer for '{$quiz->title}' has expired.",
                ]);
            }
        }

        $isLate = $isPastDue || $timerExpired;
        $nextAttemptNumber = $submittedAttemptsCount + 1;

        // Fetch questions and evaluate deterministic baseline + Gemini AI recommendation outside DB lock
        $questions = $quiz->questions()->orderBy('sort_order')->get();
        $totalQuestionPoints = (float) $questions->sum('points');
        if ($totalQuestionPoints <= 0) {
            $totalQuestionPoints = 100.0;
        }

        $cleanAnswers = [];
        $baseBreakdown = [];

        foreach ($questions as $question) {
            $rawAnswer = isset($answersMap[$question->id]) ? (string) $answersMap[$question->id] : '';
            $isCorrect = $question->evaluateAnswer($rawAnswer);
            $pts = (float) $question->points;
            $awarded = $isCorrect ? $pts : 0.0;

            $cleanAnswers[$question->id] = $rawAnswer;
            $baseBreakdown[$question->id] = [
                'question_id' => $question->id,
                'question_type' => $question->question_type,
                'student_answer' => $rawAnswer,
                'is_correct' => $isCorrect,
                'points_awarded' => $awarded,
                'max_points' => $pts,
            ];
        }

        $quizMaxScore = (float) ($quiz->max_score ?? 100.0);
        $aiEvaluation = $this->aiService->evaluateQuizAttempt(
            $quiz,
            $questions,
            $cleanAnswers,
            $baseBreakdown,
            $totalQuestionPoints,
            $quizMaxScore
        );

        $deterministicScore = (float) $aiEvaluation['deterministic_score'];
        $aiSuggestedScore = (float) $aiEvaluation['ai_suggested_score'];
        $requiresTutorApproval = (bool) $aiEvaluation['requires_tutor_approval'];
        $aiReviewStatus = (string) $aiEvaluation['ai_review_status'];

        // When draft approval is required, hold final_score at deterministic baseline until tutor approves
        $effectiveFinalScore = $requiresTutorApproval ? $deterministicScore : $aiSuggestedScore;

        return DB::transaction(function () use (
            $quiz,
            $student,
            $inProgressAttempt,
            $nextAttemptNumber,
            $maxAttempts,
            $isLate,
            $now,
            $cleanAnswers,
            $aiEvaluation,
            $deterministicScore,
            $aiSuggestedScore,
            $effectiveFinalScore,
            $requiresTutorApproval,
            $aiReviewStatus,
            $quizMaxScore
        ): LmsQuizAttempt {
            $payload = [
                'attempt_number' => $nextAttemptNumber,
                'submitted_at' => $now,
                'is_late' => $isLate,
                'answers_json' => $cleanAnswers,
                'grading_breakdown_json' => $aiEvaluation['breakdown'],
                'auto_score' => $deterministicScore,
                'final_score' => $effectiveFinalScore,
                'status' => 'submitted',
                'ai_review_status' => $aiReviewStatus,
                'ai_suggested_score' => $aiEvaluation['used_ai'] || $requiresTutorApproval ? $aiSuggestedScore : null,
                'ai_feedback_summary' => $aiEvaluation['ai_feedback_summary'],
                'ai_model_used' => $aiEvaluation['model_used'],
                'ai_graded_at' => $aiEvaluation['used_ai'] ? $now : null,
            ];

            if ($inProgressAttempt) {
                $inProgressAttempt->update($payload);
                $attempt = $inProgressAttempt;
            } else {
                $attempt = LmsQuizAttempt::query()->create(array_merge([
                    'lms_quiz_id' => $quiz->id,
                    'student_id' => $student->id,
                    'started_at' => $now,
                    'expires_at' => $now->copy()->addMinutes($quiz->time_limit_minutes),
                ], $payload));
            }

            // Only sync finalized (non-pending-approval) attempts to official AssessmentResult gradebook
            if ($quiz->assessment_id !== null && ! $requiresTutorApproval) {
                $bestScore = LmsQuizAttempt::query()
                    ->where('lms_quiz_id', $quiz->id)
                    ->where('student_id', $student->id)
                    ->whereNotNull('submitted_at')
                    ->where('ai_review_status', '!=', 'pending_tutor_approval')
                    ->max('final_score');

                if ($bestScore !== null) {
                    AssessmentResult::query()->updateOrCreate(
                        [
                            'assessment_id' => $quiz->assessment_id,
                            'student_id' => $student->id,
                        ],
                        [
                            'score' => (float) $bestScore,
                            'feedback' => "Auto-graded via LMS Quiz Engine (Best of {$nextAttemptNumber}/{$maxAttempts} attempt(s)" . ($isLate ? ', Latest Submitted Late' : '') . ')',
                            'graded_by_user_id' => $student->user_id,
                            'graded_at' => $now,
                        ]
                    );
                }
            }

            // Auto-update Course Progress & Notify Course Instructor
            $quiz->loadMissing('course');
            if ($quiz->course) {
                $this->progressSync->sync($quiz->course, $student);

                if ($requiresTutorApproval) {
                    $draftNote = $aiEvaluation['used_ai']
                        ? "Gemini AI ({$aiEvaluation['model_used']}) drafted {$aiSuggestedScore} / {$quizMaxScore} pts (Deterministic baseline: {$deterministicScore} pts)."
                        : "Short-answer responses require instructor review (Deterministic baseline: {$deterministicScore} / {$quizMaxScore} pts).";

                    $this->notificationService->notifyCourseInstructor(
                        $quiz->course,
                        "AI Draft Marks Pending Approval: {$quiz->title}",
                        "{$student->full_name} ({$student->student_number}) submitted attempt {$nextAttemptNumber}/{$maxAttempts} on '{$quiz->title}'. {$draftNote} Review & approve in LMS Studio."
                    );
                } else {
                    $this->notificationService->notifyCourseInstructor(
                        $quiz->course,
                        "Quiz Attempt Submitted: {$quiz->title}",
                        "{$student->full_name} ({$student->student_number}) completed attempt {$nextAttemptNumber}/{$maxAttempts} on '{$quiz->title}' and scored {$effectiveFinalScore} / {$quizMaxScore} pts."
                    );
                }
            }

            AuditLog::record(
                'lms_quiz_submitted',
                'lms_quiz_attempt',
                (string) $attempt->id,
                [
                    'quiz_id' => $quiz->id,
                    'quiz_title' => $quiz->title,
                    'student_number' => $student->student_number,
                    'attempt_number' => $nextAttemptNumber,
                    'max_attempts' => $maxAttempts,
                    'auto_score' => $deterministicScore,
                    'ai_suggested_score' => $aiSuggestedScore,
                    'ai_review_status' => $aiReviewStatus,
                    'ai_model_used' => $aiEvaluation['model_used'],
                    'max_score' => $quizMaxScore,
                    'is_late' => $isLate,
                ],
                $student->user_id
            );

            return $attempt;
        });
    }
}
