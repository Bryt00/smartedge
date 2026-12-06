<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Lms\GradeAssignmentSubmissionAction;
use App\Actions\Lms\OverrideQuizScoreAction;
use App\Actions\Lms\SubmitAssignmentAction;
use App\Actions\Lms\SubmitQuizAttemptAction;
use App\Models\AssessmentResult;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseForumReply;
use App\Models\CourseForumThread;
use App\Models\CourseModule;
use App\Models\LessonCompletion;
use App\Models\LessonItem;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\LmsQuizQuestion;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Academic\AcademicNotificationService;
use App\Services\Academic\InstructorAuthorizationGuard;
use App\Services\Academic\TranscriptCalculatorService;
use App\Services\Ai\AiAssessmentService;
use App\Services\Lms\CourseProgressSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LmsWorkspaceController extends Controller
{
    public function __construct(
        private readonly SubmitQuizAttemptAction $submitQuizAction,
        private readonly OverrideQuizScoreAction $overrideQuizAction,
        private readonly SubmitAssignmentAction $submitAssignmentAction,
        private readonly GradeAssignmentSubmissionAction $gradeAssignmentAction,
        private readonly CourseProgressSynchronizer $progressSync,
        private readonly InstructorAuthorizationGuard $authGuard,
        private readonly AcademicNotificationService $notificationService,
        private readonly TranscriptCalculatorService $transcriptService,
        private readonly AiAssessmentService $aiService
    ) {}

    /**
     * Embedded Student LMS Classroom Workspace (/student/courses/{code}).
     */
    public function studentCourse(Request $request, string $code): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        $course = Course::query()
            ->with([
                'instructor.user',
                'modules' => function ($query) {
                    $query->where('is_published', true)->with('lessons');
                },
                'lmsAssignments.assessment',
                'lmsQuizzes' => function ($query) {
                    $query->where('is_published', true)->with('questions');
                },
                'forumThreads.author',
                'forumThreads.replies.author',
            ])
            ->where('code', strtoupper($code))
            ->firstOrFail();

        $studentProfile = StudentProfile::query()
            ->forUser($user)
            ->first();

        if (! $studentProfile && $user->hasAnyRole(['super_admin', 'academy_director', 'instructor'])) {
            $studentProfile = StudentProfile::query()->first();
        }

        if (! $studentProfile) {
            abort(Response::HTTP_FORBIDDEN, 'Student profile required to access the LMS course classroom.');
        }

        $enrollment = CourseEnrollment::query()
            ->where('course_id', $course->id)
            ->where('student_id', $studentProfile->id)
            ->first();

        $completedLessonIds = LessonCompletion::query()
            ->where('student_id', $studentProfile->id)
            ->pluck('lesson_item_id')
            ->flip()
            ->all();

        $mySubmissions = LmsAssignmentSubmission::query()
            ->where('student_id', $studentProfile->id)
            ->whereIn('lms_assignment_id', $course->lmsAssignments->pluck('id')->all())
            ->get()
            ->keyBy('lms_assignment_id');

        $attemptsByQuiz = LmsQuizAttempt::query()
            ->where('student_id', $studentProfile->id)
            ->whereIn('lms_quiz_id', $course->lmsQuizzes->pluck('id')->all())
            ->whereNotNull('submitted_at')
            ->orderBy('attempt_number')
            ->get()
            ->groupBy('lms_quiz_id');

        $myQuizAttempts = [];
        foreach ($course->lmsQuizzes as $qz) {
            $attempts = $attemptsByQuiz->get($qz->id, collect());
            if ($attempts->isEmpty()) {
                continue;
            }
            $maxAttempts = max(1, (int) ($qz->max_attempts ?? 1));
            $used = $attempts->count();
            $remaining = max(0, $maxAttempts - $used);

            $finalizedAttempts = $attempts->filter(
                static fn (LmsQuizAttempt $att): bool => $att->ai_review_status !== 'pending_tutor_approval'
            );
            $hasPendingReview = $attempts->contains(
                static fn (LmsQuizAttempt $att): bool => $att->ai_review_status === 'pending_tutor_approval'
            );
            $hasFinalizedScore = $finalizedAttempts->isNotEmpty();
            $bestScore = $hasFinalizedScore ? (float) $finalizedAttempts->max('final_score') : 0.0;
            $quizMax = (float) ($qz->max_score ?? 100);
            $isPassed = $hasFinalizedScore && $quizMax > 0 && (($bestScore / $quizMax) * 100.0) >= 70.0;

            $myQuizAttempts[$qz->id] = [
                'final_score' => $bestScore,
                'best_score' => $bestScore,
                'has_finalized_score' => $hasFinalizedScore,
                'has_pending_review' => $hasPendingReview,
                'is_passed' => $isPassed,
                'attempts_used' => $used,
                'max_attempts' => $maxAttempts,
                'attempts_remaining' => $remaining,
                'attempts' => $attempts->map(static function (LmsQuizAttempt $att): array {
                    $isPending = $att->ai_review_status === 'pending_tutor_approval';
                    $breakdownRows = [];
                    if (! $isPending && is_array($att->grading_breakdown_json)) {
                        foreach ($att->grading_breakdown_json as $row) {
                            if (is_array($row)) {
                                $breakdownRows[] = [
                                    'question_id' => $row['question_id'] ?? null,
                                    'question_text' => $row['question_text'] ?? '',
                                    'question_type' => $row['question_type'] ?? 'multiple_choice',
                                    'student_answer' => $row['student_answer'] ?? '',
                                    'points_awarded' => (float) ($row['points_awarded'] ?? 0),
                                    'max_points' => (float) ($row['max_points'] ?? 0),
                                    'feedback' => $row['ai_feedback'] ?? null,
                                ];
                            }
                        }
                    }

                    return [
                        'id' => $att->id,
                        'attempt_number' => (int) ($att->attempt_number ?: 1),
                        'final_score' => $isPending ? null : (float) $att->final_score,
                        'auto_score' => $isPending ? null : (float) $att->auto_score,
                        'status' => $att->status,
                        'ai_review_status' => $att->ai_review_status ?? 'not_applicable',
                        'is_pending_review' => $isPending,
                        'is_passed' => $isPending ? false : $att->is_passed,
                        'is_late' => (bool) $att->is_late,
                        'tutor_feedback' => $isPending ? null : ($att->tutor_feedback ?: $att->ai_feedback_summary),
                        'breakdown' => $breakdownRows,
                        'submitted_at' => $att->submitted_at?->format('M d, Y H:i') ?? 'Recently',
                    ];
                })->values()->all(),
            ];
        }

        $course->modules->each(function ($module) use ($completedLessonIds): void {
            $module->lessons->each(function ($lesson) use ($completedLessonIds): void {
                $lesson->setAttribute('is_completed', isset($completedLessonIds[$lesson->id]));
            });
        });

        $course->setRelation('quizzes', $course->lmsQuizzes);
        $course->setRelation('assignments', $course->lmsAssignments);

        $props = [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'course' => $course,
            'quizzes' => $course->lmsQuizzes,
            'assignments' => $course->lmsAssignments,
            'studentProfile' => $studentProfile,
            'enrollment' => $enrollment,
            'progressPercent' => (int) ($enrollment?->progress_percent ?? 0),
            'completedLessonIds' => $completedLessonIds,
            'mySubmissions' => $mySubmissions,
            'myQuizAttempts' => $myQuizAttempts,
            'classroomBanner' => 'Embedded Student LMS Classroom',
            'pageId' => 'student-courses',
            'activeSidebar' => 'courses',
            'title' => "{$course->code}: {$course->title} — Student LMS | SmartEdge Tech Academy",
            'headerTitle' => "{$course->code}: {$course->title}",
            'headerSubtitle' => 'Embedded Student LMS · Modules, Time-Bound Quizzes, Assignment Dropboxes & Course Forum',
        ];

        return Inertia::render('Student/LmsCourse', $props);
    }

    /**
     * Embedded Instructor LMS Course Management Studio (/instructor/courses/{code}).
     */
    public function instructorCourse(Request $request, string $code): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        $course = Course::query()
            ->with([
                'instructor.user',
                'assessments',
                'modules.lessons',
                'lmsAssignments.submissions.student',
                'lmsQuizzes.questions',
                'lmsQuizzes.attempts.student',
                'forumThreads.author',
                'forumThreads.replies.author',
            ])
            ->where('code', strtoupper($code))
            ->firstOrFail();

        $this->authGuard->authorizeCourse($user, $course);

        $submissions = collect();
        foreach ($course->lmsAssignments as $ass) {
            foreach ($ass->submissions as $sub) {
                $submissions->push([
                    'id' => $sub->id,
                    'student_name' => $sub->student?->full_name ?? 'Student',
                    'student_number' => $sub->student?->student_number ?? '',
                    'assignment_id' => $ass->id,
                    'assignment_title' => $ass->title,
                    'assignment_instructions' => $ass->instructions,
                    'max_score' => (float) ($ass->max_score ?? 100),
                    'submission_text' => $sub->submission_text,
                    'github_url' => $sub->repository_url,
                    'file_path' => $sub->file_path,
                    'original_filename' => $sub->original_filename,
                    'is_late' => (bool) $sub->is_late,
                    'submitted_at' => $sub->created_at?->diffForHumans() ?? 'Recently',
                    'grade' => $sub->score !== null ? (float) $sub->score : null,
                    'feedback' => $sub->tutor_feedback,
                    'ai_suggested_score' => $sub->ai_suggested_score !== null ? (float) $sub->ai_suggested_score : null,
                    'ai_suggested_feedback' => $sub->ai_suggested_feedback,
                    'ai_model_used' => $sub->ai_model_used,
                ]);
            }
        }

        $quizAttempts = collect();
        foreach ($course->lmsQuizzes as $qz) {
            $maxAttempts = max(1, (int) ($qz->max_attempts ?? 1));
            foreach ($qz->attempts->sortByDesc('submitted_at') as $att) {
                $quizAttempts->push([
                    'id' => $att->id,
                    'lms_quiz_id' => $qz->id,
                    'student_name' => $att->student?->full_name ?? 'Student',
                    'student_number' => $att->student?->student_number ?? '',
                    'quiz_title' => $qz->title,
                    'attempt_number' => (int) ($att->attempt_number ?: 1),
                    'max_attempts' => $maxAttempts,
                    'score' => (float) $att->final_score,
                    'auto_score' => (float) $att->auto_score,
                    'ai_suggested_score' => $att->ai_suggested_score !== null ? (float) $att->ai_suggested_score : null,
                    'ai_review_status' => $att->ai_review_status ?? 'not_applicable',
                    'ai_feedback_summary' => $att->ai_feedback_summary,
                    'ai_model_used' => $att->ai_model_used,
                    'max_score' => (float) ($qz->max_score ?? 100),
                    'status' => $att->status,
                    'is_late' => (bool) $att->is_late,
                    'tutor_feedback' => $att->tutor_feedback,
                    'grading_breakdown' => array_values(is_array($att->grading_breakdown_json) ? $att->grading_breakdown_json : []),
                    'completed_at' => $att->submitted_at?->diffForHumans() ?? 'Recently',
                    'can_retake' => (bool) $att->can_retake,
                ]);
            }
        }

        $totalLessons = (int) $course->modules->sum(fn ($m) => $m->lessons->count());
        $aiCfg = $this->aiService->getConfig();

        $props = [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'course' => $course,
            'submissions' => $submissions->all(),
            'quizAttempts' => $quizAttempts->all(),
            'totalLessons' => $totalLessons,
            'aiStatus' => [
                'provider' => $aiCfg['provider'],
                'enabled' => $aiCfg['enabled'],
                'configured' => $aiCfg['configured'],
                'model' => $aiCfg['model'],
                'draftMode' => $aiCfg['draft_mode'],
            ],
            'studioFeatures' => [
                'Tutor LMS Studio',
                'Inspect Student Answers',
                'Create New Time-Bound Quiz',
                'Assignment Dropbox Submissions',
            ],
            'pageId' => 'instructor',
            'activeSidebar' => 'instructor',
            'title' => "Manage {$course->code} — Tutor LMS Studio | SmartEdge Tech Academy",
            'headerTitle' => "Tutor LMS Studio · {$course->code}",
            'headerSubtitle' => "Manage syllabus modules, time-bound quizzes, assignment dropboxes, forum announcements, and grading for {$course->title}",
        ];

        return Inertia::render('Instructor/LmsStudio', $props);
    }

    /**
     * Student toggles or marks a lesson item as completed (or uncompletes it back to In-Review), triggering automatic course progress sync.
     */
    public function completeLesson(Request $request, LessonItem $lesson): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $lesson->loadMissing('module.course');
        $course = $lesson->module?->course;
        if (! $course) {
            abort(Response::HTTP_NOT_FOUND, 'Course module not found.');
        }

        $studentProfile = $this->authorizeCourseParticipant($user, $course);
        if (! $studentProfile) {
            abort(Response::HTTP_FORBIDDEN, 'Only enrolled students may complete course lessons.');
        }

        $actionMode = (string) $request->input('action_mode', 'complete');

        if ($actionMode === 'uncomplete') {
            LessonCompletion::query()
                ->where('lesson_item_id', $lesson->id)
                ->where('student_id', $studentProfile->id)
                ->delete();
        } else {
            LessonCompletion::query()->firstOrCreate(
                [
                    'lesson_item_id' => $lesson->id,
                    'student_id' => $studentProfile->id,
                ],
                [
                    'completed_at' => now(),
                ]
            );
        }

        $newProgress = $this->progressSync->sync($course, $studentProfile);
        $verb = $actionMode === 'uncomplete' ? 'marked as In-Review' : 'marked complete';

        return back()->with('lms_success', "Lesson '{$lesson->title}' {$verb}. Course progress updated to {$newProgress}%.");
    }

    /**
     * Student submits an Assignment Dropbox deliverable (file upload and/or text/repository URL).
     */
    public function submitAssignment(Request $request, LmsAssignment $assignment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $assignment->loadMissing('course');
        $course = $assignment->course;
        if (! $course) {
            abort(Response::HTTP_NOT_FOUND, 'Course not found.');
        }

        $studentProfile = $this->authorizeCourseParticipant($user, $course);
        if (! $studentProfile) {
            abort(Response::HTTP_FORBIDDEN, 'Only enrolled students may submit assignment deliverables.');
        }

        $validated = $request->validate([
            'submission_text' => ['nullable', 'string', 'max:5000'],
            'repository_url' => ['nullable', 'url', 'max:500'],
            'attachment_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,zip,doc,docx,txt,md,png,jpg,jpeg,py,js,php,sql'],
        ]);

        $submission = $this->submitAssignmentAction->execute(
            $assignment,
            $studentProfile,
            $validated,
            $request->file('attachment_file')
        );

        $lateNotice = $submission->is_late ? ' (Flagged as Late Submission)' : '';

        return back()->with('lms_success', "Assignment deliverable submitted for '{$assignment->title}'{$lateNotice}. Course progress automatically updated.");
    }

    /**
     * Student submits a time-bound Quiz Attempt for instant auto-grading.
     */
    public function submitQuiz(Request $request, LmsQuiz $quiz): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $quiz->loadMissing('course');
        $course = $quiz->course;
        if (! $course) {
            abort(Response::HTTP_NOT_FOUND, 'Course not found.');
        }

        if (! $quiz->is_published) {
            abort(Response::HTTP_FORBIDDEN, 'This quiz is not currently published.');
        }

        $studentProfile = $this->authorizeCourseParticipant($user, $course);
        if (! $studentProfile) {
            abort(Response::HTTP_FORBIDDEN, 'Only enrolled students may submit quizzes.');
        }

        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $attempt = $this->submitQuizAction->execute($quiz, $studentProfile, (array) $validated['answers']);
        $maxAttempts = max(1, (int) ($quiz->max_attempts ?? 1));
        $attemptNumber = (int) ($attempt->attempt_number ?: 1);
        $remaining = max(0, $maxAttempts - $attemptNumber);

        if ($attempt->ai_review_status === 'pending_tutor_approval') {
            return back()->with(
                'lms_success',
                "Quiz '{$quiz->title}' Attempt {$attemptNumber}/{$maxAttempts} submitted! Your responses have been AI pre-assessed and queued for instructor approval before final marks publish ({$remaining} attempt(s) remaining)."
            );
        }

        $bestScore = (float) LmsQuizAttempt::query()
            ->where('lms_quiz_id', $quiz->id)
            ->where('student_id', $studentProfile->id)
            ->whereNotNull('submitted_at')
            ->where('ai_review_status', '!=', 'pending_tutor_approval')
            ->max('final_score');

        return back()->with(
            'lms_success',
            "Quiz '{$quiz->title}' Attempt {$attemptNumber}/{$maxAttempts} auto-graded! Score: {$attempt->final_score} / {$quiz->max_score} pts (Best: {$bestScore} pts · {$remaining} attempt(s) left)."
        );
    }

    /**
     * Tutor creates a new Course Module + Lesson Item (with optional downloadable slide/lab attachment).
     */
    public function storeModuleAndLesson(Request $request, string $code): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $course = Course::query()->where('code', strtoupper($code))->firstOrFail();
        $this->authGuard->authorizeCourse($user, $course);

        if ($request->filled('video_url')) {
            $vUrl = trim((string) $request->input('video_url'));
            if (! preg_match('#^https?://#i', $vUrl)) {
                $vUrl = 'https://' . $vUrl;
            }
            $request->merge(['video_url' => $vUrl]);
        }

        if ($request->filled('drive_url')) {
            $dUrl = trim((string) $request->input('drive_url'));
            if (! preg_match('#^https?://#i', $dUrl)) {
                $dUrl = 'https://' . $dUrl;
            }
            $request->merge(['drive_url' => $dUrl]);
        }

        $validated = $request->validate([
            'week_number' => ['required', 'integer', 'min:1', 'max:52'],
            'module_title' => ['required', 'string', 'max:180'],
            'lesson_title' => ['required', 'string', 'max:180'],
            'item_type' => ['required', 'string', Rule::in(['lecture_notes', 'video_stream', 'resource_link'])],
            'content_body' => ['nullable', 'string', 'max:10000'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'drive_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\/(docs|drive)\.google\.com\//i'],
            'material_label' => ['nullable', 'string', 'max:255'],
            'estimated_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'attachment_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,zip,doc,docx,ppt,pptx,txt,md,png,jpg,jpeg,py,js,php,sql'],
        ]);

        $module = CourseModule::query()->firstOrCreate(
            [
                'course_id' => $course->id,
                'week_number' => (int) $validated['week_number'],
            ],
            [
                'title' => $validated['module_title'],
                'summary' => "Week {$validated['week_number']} curriculum unit.",
                'is_published' => true,
            ]
        );

        $attachmentPath = null;
        $attachmentOriginalName = ! empty($validated['material_label'])
            ? trim((string) $validated['material_label'])
            : (! empty($validated['drive_url']) ? trim((string) $validated['lesson_title']) : null);

        if ($request->hasFile('attachment_file')) {
            $file = $request->file('attachment_file');
            $attachmentPath = $file->store("lms-lessons/{$course->code}", 'local');
            $attachmentOriginalName = $file->getClientOriginalName();
        }

        $nextOrder = ((int) $module->lessons()->max('sort_order')) + 1;

        LessonItem::query()->create([
            'course_module_id' => $module->id,
            'title' => $validated['lesson_title'],
            'item_type' => $validated['item_type'],
            'content_body' => $validated['content_body'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'drive_url' => $validated['drive_url'] ?? null,
            'attachment_path' => $attachmentPath,
            'attachment_original_name' => $attachmentOriginalName,
            'estimated_minutes' => (int) $validated['estimated_minutes'],
            'sort_order' => $nextOrder,
        ]);

        return back()->with('lms_success', "Published lesson '{$validated['lesson_title']}' under Week {$module->week_number} ({$module->title}).");
    }

    /**
     * Tutor toggles a CourseModule between Published and Draft (Unpublished).
     */
    public function toggleModulePublish(Request $request, CourseModule $module): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $module->loadMissing('course');

        if ($module->course) {
            $this->authGuard->authorizeCourse($user, $module->course);
        }

        $module->update([
            'is_published' => ! $module->is_published,
        ]);

        $stateLabel = $module->is_published ? 'Published' : 'Hidden (Draft)';

        return back()->with('lms_success', "Module 'Week {$module->week_number}: {$module->title}' is now {$stateLabel}.");
    }

    /**
     * Tutor updates an existing Lesson Item (title, type, duration, video URL, notes, or attachment).
     */
    public function updateLesson(Request $request, LessonItem $lesson): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $lesson->loadMissing('module.course');
        $course = $lesson->module?->course;

        if ($course) {
            $this->authGuard->authorizeCourse($user, $course);
        }

        if ($request->filled('video_url')) {
            $vUrl = trim((string) $request->input('video_url'));
            if (! preg_match('#^https?://#i', $vUrl)) {
                $vUrl = 'https://' . $vUrl;
            }
            $request->merge(['video_url' => $vUrl]);
        }

        if ($request->filled('drive_url')) {
            $dUrl = trim((string) $request->input('drive_url'));
            if (! preg_match('#^https?://#i', $dUrl)) {
                $dUrl = 'https://' . $dUrl;
            }
            $request->merge(['drive_url' => $dUrl]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'item_type' => ['required', 'string', Rule::in(['lecture_notes', 'video_stream', 'resource_link'])],
            'content_body' => ['nullable', 'string', 'max:10000'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'drive_url' => ['nullable', 'url', 'max:500', 'regex:/^https:\/\/(docs|drive)\.google\.com\//i'],
            'material_label' => ['nullable', 'string', 'max:255'],
            'estimated_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'attachment_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,zip,doc,docx,ppt,pptx,txt,md,png,jpg,jpeg,py,js,php,sql'],
        ]);

        $payload = [
            'title' => trim((string) $validated['title']),
            'item_type' => $validated['item_type'],
            'content_body' => $validated['content_body'] ?? null,
            'video_url' => $validated['video_url'] ?? null,
            'drive_url' => $validated['drive_url'] ?? null,
            'estimated_minutes' => (int) $validated['estimated_minutes'],
        ];

        if ($request->hasFile('attachment_file')) {
            $file = $request->file('attachment_file');
            $code = $course?->code ?? 'COURSE';
            $payload['attachment_path'] = $file->store("lms-lessons/{$code}", 'local');
            $payload['attachment_original_name'] = $file->getClientOriginalName();
        } elseif (array_key_exists('material_label', $validated) && ! empty($validated['material_label'])) {
            $payload['attachment_original_name'] = trim((string) $validated['material_label']);
        }

        $lesson->update($payload);

        return back()->with('lms_success', "Updated lesson '{$lesson->title}'.");
    }

    /**
     * Tutor deletes a Lesson Item and recalculates course progress for enrolled students.
     */
    public function destroyLesson(Request $request, LessonItem $lesson): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $lesson->loadMissing('module.course');
        $course = $lesson->module?->course;

        if ($course) {
            $this->authGuard->authorizeCourse($user, $course);
        }

        $title = $lesson->title;
        $lesson->delete();

        if ($course) {
            $this->recalculateProgressForCourse($course);
        }

        return back()->with('lms_success', "Deleted lesson '{$title}' and synchronized student progress.");
    }

    /**
     * Download a Lesson Item attachment file (local disk or Google Drive export/download link).
     */
    public function downloadLessonAttachment(Request $request, LessonItem $lesson): StreamedResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $lesson->loadMissing('module.course');
        $course = $lesson->module?->course;
        if (! $course) {
            abort(Response::HTTP_NOT_FOUND, 'Course module not found.');
        }

        $this->authorizeCourseParticipant($user, $course);

        if ($lesson->attachment_path && Storage::disk('local')->exists($lesson->attachment_path)) {
            return Storage::disk('local')->download(
                $lesson->attachment_path,
                $lesson->attachment_original_name ?: basename($lesson->attachment_path)
            );
        }

        if ($lesson->drive_download_url) {
            return redirect()->away($lesson->drive_download_url);
        }

        abort(Response::HTTP_NOT_FOUND, 'Lesson attachment file not found.');
    }

    /**
     * Tutor creates a Time-Bound Assignment Dropbox.
     */
    public function storeAssignment(Request $request, string $code): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $course = Course::query()->where('code', strtoupper($code))->firstOrFail();
        $this->authGuard->authorizeCourse($user, $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['required', 'string', 'max:5000'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'available_from' => ['nullable', 'date'],
            'due_at' => ['required', 'date'],
            'allow_late' => ['required', 'boolean'],
            'assessment_id' => ['nullable', 'integer', Rule::exists('assessments', 'id')->where('course_id', $course->id)],
        ]);

        $assessmentId = ! empty($validated['assessment_id']) ? (int) $validated['assessment_id'] : null;

        LmsAssignment::query()->create([
            'course_id' => $course->id,
            'assessment_id' => $assessmentId,
            'title' => $validated['title'],
            'instructions' => $validated['instructions'],
            'max_score' => (float) $validated['max_score'],
            'available_from' => $validated['available_from'] ?? now(),
            'due_at' => $validated['due_at'],
            'allow_late' => (bool) $validated['allow_late'],
        ]);

        return back()->with('lms_success', "Time-bound assignment dropbox '{$validated['title']}' published.");
    }

    /**
     * Tutor updates an existing Time-Bound Assignment Dropbox (extend deadline, toggle late policy, edit instructions/max score).
     */
    public function updateAssignment(Request $request, LmsAssignment $assignment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assignment->loadMissing('course');

        if ($assignment->course) {
            $this->authGuard->authorizeCourse($user, $assignment->course);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['required', 'string', 'max:5000'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'due_at' => ['required', 'date'],
            'allow_late' => ['required', 'boolean'],
            'assessment_id' => ['nullable', 'integer', Rule::exists('assessments', 'id')->where('course_id', $assignment->course_id)],
        ]);

        $assignment->update([
            'title' => trim((string) $validated['title']),
            'instructions' => $validated['instructions'],
            'max_score' => (float) $validated['max_score'],
            'due_at' => $validated['due_at'],
            'allow_late' => (bool) $validated['allow_late'],
            'assessment_id' => ! empty($validated['assessment_id']) ? (int) $validated['assessment_id'] : null,
        ]);

        return back()->with('lms_success', "Updated assignment dropbox '{$assignment->title}'.");
    }

    /**
     * Tutor deletes an Assignment Dropbox and recalculates student course progress.
     */
    public function destroyAssignment(Request $request, LmsAssignment $assignment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assignment->loadMissing('course');
        $course = $assignment->course;

        if ($course) {
            $this->authGuard->authorizeCourse($user, $course);
        }

        $title = $assignment->title;
        $assignment->delete();

        if ($course) {
            $this->recalculateProgressForCourse($course);
        }

        return back()->with('lms_success', "Deleted assignment dropbox '{$title}'.");
    }

    /**
     * Tutor grades a Student Assignment Submission.
     */
    public function gradeAssignmentSubmission(Request $request, LmsAssignmentSubmission $submission): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $submission->loadMissing('assignment.course');

        if ($submission->assignment?->course) {
            $this->authGuard->authorizeCourse($user, $submission->assignment->course);
        }

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:1000'],
            'tutor_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->gradeAssignmentAction->execute(
            $submission,
            (float) $validated['score'],
            $validated['tutor_feedback'] ?? null,
            $user
        );

        return back()->with('lms_success', "Graded submission for {$submission->student?->full_name} ({$validated['score']} pts) and synced with official gradebook.");
    }

    /**
     * Tutor creates a Time-Bound Quiz or adds a Question to an existing Quiz.
     */
    public function storeQuizOrQuestion(Request $request, string $code): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $course = Course::query()->where('code', strtoupper($code))->firstOrFail();
        $this->authGuard->authorizeCourse($user, $course);

        $actionType = (string) $request->input('action_type', 'create_quiz');

        if ($actionType === 'bulk_add_questions') {
            $validated = $request->validate([
                'lms_quiz_id' => ['required', 'integer', 'exists:lms_quizzes,id'],
                'questions' => ['required', 'array', 'min:1', 'max:15'],
                'questions.*.question_type' => ['required', 'string', Rule::in(['multiple_choice', 'true_false', 'short_answer'])],
                'questions.*.question_text' => ['required', 'string', 'max:2000'],
                'questions.*.options_raw' => ['nullable', 'string', 'max:2000'],
                'questions.*.accepted_answers' => ['required', 'string', 'max:1000'],
                'questions.*.points' => ['required', 'numeric', 'min:1', 'max:100'],
                'questions.*.explanation' => ['nullable', 'string', 'max:1000'],
            ]);

            $quiz = LmsQuiz::query()->where('course_id', $course->id)->findOrFail((int) $validated['lms_quiz_id']);
            $nextSort = ((int) $quiz->questions()->max('sort_order')) + 1;
            $addedCount = 0;

            foreach ($validated['questions'] as $qItem) {
                $options = null;
                if ($qItem['question_type'] === 'multiple_choice' && ! empty($qItem['options_raw'])) {
                    $options = array_values(array_filter(array_map('trim', explode('|', (string) $qItem['options_raw']))));
                } elseif ($qItem['question_type'] === 'true_false') {
                    $options = ['True', 'False'];
                }

                LmsQuizQuestion::query()->create([
                    'lms_quiz_id' => $quiz->id,
                    'question_type' => $qItem['question_type'],
                    'question_text' => trim((string) $qItem['question_text']),
                    'options_json' => $options,
                    'accepted_answers' => trim((string) $qItem['accepted_answers']),
                    'is_case_sensitive' => false,
                    'points' => (float) $qItem['points'],
                    'explanation' => ! empty($qItem['explanation']) ? trim((string) $qItem['explanation']) : null,
                    'sort_order' => $nextSort++,
                ]);
                $addedCount++;
            }

            return back()->with('lms_success', "Saved {$addedCount} AI-generated question(s) into '{$quiz->title}'.");
        }

        if ($actionType === 'add_question') {
            $validated = $request->validate([
                'lms_quiz_id' => ['required', 'integer', 'exists:lms_quizzes,id'],
                'question_type' => ['required', 'string', Rule::in(['multiple_choice', 'true_false', 'short_answer'])],
                'question_text' => ['required', 'string', 'max:2000'],
                'options_raw' => ['nullable', 'string', 'max:2000'],
                'accepted_answers' => ['required', 'string', 'max:1000'],
                'is_case_sensitive' => ['nullable', 'boolean'],
                'points' => ['required', 'numeric', 'min:1', 'max:100'],
                'explanation' => ['nullable', 'string', 'max:1000'],
            ]);

            $options = null;
            if ($validated['question_type'] === 'multiple_choice' && ! empty($validated['options_raw'])) {
                $options = array_values(array_filter(array_map('trim', explode('|', (string) $validated['options_raw']))));
            } elseif ($validated['question_type'] === 'true_false') {
                $options = ['True', 'False'];
            }

            $quiz = LmsQuiz::query()->where('course_id', $course->id)->findOrFail((int) $validated['lms_quiz_id']);
            $nextSort = ((int) $quiz->questions()->max('sort_order')) + 1;

            LmsQuizQuestion::query()->create([
                'lms_quiz_id' => $quiz->id,
                'question_type' => $validated['question_type'],
                'question_text' => $validated['question_text'],
                'options_json' => $options,
                'accepted_answers' => trim((string) $validated['accepted_answers']),
                'is_case_sensitive' => (bool) ($validated['is_case_sensitive'] ?? false),
                'points' => (float) $validated['points'],
                'explanation' => $validated['explanation'] ?? null,
                'sort_order' => $nextSort,
            ]);

            return back()->with('lms_success', "Added {$validated['question_type']} question to '{$quiz->title}'.");
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'time_limit_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'due_at' => ['required', 'date'],
            'allow_late' => ['required', 'boolean'],
            'assessment_id' => ['nullable', 'integer', Rule::exists('assessments', 'id')->where('course_id', $course->id)],
        ]);

        $maxAttempts = max(1, (int) ($validated['max_attempts'] ?? 1));

        LmsQuiz::query()->create([
            'course_id' => $course->id,
            'assessment_id' => ! empty($validated['assessment_id']) ? (int) $validated['assessment_id'] : null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'time_limit_minutes' => (int) $validated['time_limit_minutes'],
            'max_attempts' => $maxAttempts,
            'max_score' => (float) $validated['max_score'],
            'available_from' => now(),
            'due_at' => $validated['due_at'],
            'allow_late' => (bool) $validated['allow_late'],
            'is_published' => true,
        ]);

        return back()->with('lms_success', "Created time-bound quiz '{$validated['title']}' ({$validated['time_limit_minutes']} mins · {$maxAttempts} attempt(s)).");
    }

    /**
     * Tutor updates an existing Time-Bound Quiz (deadline, duration, attempts, max score, cutoff policy, published status).
     */
    public function updateQuiz(Request $request, LmsQuiz $quiz): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $quiz->loadMissing('course');

        if ($quiz->course) {
            $this->authGuard->authorizeCourse($user, $quiz->course);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'time_limit_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:50'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'due_at' => ['required', 'date'],
            'allow_late' => ['required', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'assessment_id' => ['nullable', 'integer', Rule::exists('assessments', 'id')->where('course_id', $quiz->course_id)],
        ]);

        $quiz->update([
            'title' => trim((string) $validated['title']),
            'description' => $validated['description'] ?? $quiz->description,
            'time_limit_minutes' => (int) $validated['time_limit_minutes'],
            'max_attempts' => isset($validated['max_attempts']) ? max(1, (int) $validated['max_attempts']) : max(1, (int) ($quiz->max_attempts ?? 1)),
            'max_score' => (float) $validated['max_score'],
            'due_at' => $validated['due_at'],
            'allow_late' => (bool) $validated['allow_late'],
            'is_published' => isset($validated['is_published']) ? (bool) $validated['is_published'] : $quiz->is_published,
            'assessment_id' => array_key_exists('assessment_id', $validated) && ! empty($validated['assessment_id'])
                ? (int) $validated['assessment_id']
                : $quiz->assessment_id,
        ]);

        return back()->with('lms_success', "Updated quiz '{$quiz->title}'.");
    }

    /**
     * Tutor deletes a Time-Bound Quiz and recalculates student course progress.
     */
    public function destroyQuiz(Request $request, LmsQuiz $quiz): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $quiz->loadMissing('course');
        $course = $quiz->course;

        if ($course) {
            $this->authGuard->authorizeCourse($user, $course);
        }

        $title = $quiz->title;
        $quiz->delete();

        if ($course) {
            $this->recalculateProgressForCourse($course);
        }

        return back()->with('lms_success', "Deleted quiz '{$title}'.");
    }

    /**
     * Tutor deletes a Question from a Quiz Bank.
     */
    public function destroyQuizQuestion(Request $request, LmsQuizQuestion $question): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $question->loadMissing('quiz.course');

        if ($question->quiz?->course) {
            $this->authGuard->authorizeCourse($user, $question->quiz->course);
        }

        $quizTitle = $question->quiz?->title ?? 'Quiz';
        $question->delete();

        return back()->with('lms_success', "Removed question from '{$quizTitle}'.");
    }

    /**
     * Tutor overrides a student's auto-graded quiz score.
     */
    public function overrideQuizAttempt(Request $request, LmsQuizAttempt $attempt): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attempt->loadMissing('quiz.course');

        if ($attempt->quiz?->course) {
            $this->authGuard->authorizeCourse($user, $attempt->quiz->course);
        }

        $validated = $request->validate([
            'override_score' => ['required', 'numeric', 'min:0', 'max:1000'],
            'tutor_feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->overrideQuizAction->execute(
            $attempt,
            (float) $validated['override_score'],
            $validated['tutor_feedback'] ?? null,
            $user
        );

        return back()->with('lms_success', "Overrode quiz score for {$attempt->student?->full_name} to {$validated['override_score']} pts.");
    }

    /**
     * Tutor approves (or adjusts & approves) Gemini AI draft marks for a student's quiz attempt.
     */
    public function approveQuizAiDraft(Request $request, LmsQuizAttempt $attempt): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attempt->loadMissing(['quiz.course', 'student']);

        if ($attempt->quiz?->course) {
            $this->authGuard->authorizeCourse($user, $attempt->quiz->course);
        }

        $validated = $request->validate([
            'approved_score' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'tutor_feedback' => ['nullable', 'string', 'max:2000'],
            'question_points' => ['nullable', 'array'],
            'question_points.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $defaultScore = $attempt->ai_suggested_score !== null
            ? (float) $attempt->ai_suggested_score
            : (float) $attempt->final_score;

        $approvedScore = isset($validated['approved_score']) && $validated['approved_score'] !== null
            ? (float) $validated['approved_score']
            : $defaultScore;

        $questionPoints = null;
        if (! empty($validated['question_points']) && is_array($validated['question_points'])) {
            $questionPoints = [];
            foreach ($validated['question_points'] as $qid => $pts) {
                if ($pts !== null && $pts !== '') {
                    $questionPoints[$qid] = (float) $pts;
                }
            }
        }

        $this->overrideQuizAction->execute(
            attempt: $attempt,
            overrideScore: $approvedScore,
            tutorFeedback: $validated['tutor_feedback'] ?? null,
            tutor: $user,
            approveAiDraft: true,
            questionPointsOverride: $questionPoints
        );

        return back()->with(
            'lms_success',
            "Approved and finalized quiz score ({$approvedScore} pts) for {$attempt->student?->full_name} and synced to the gradebook."
        );
    }

    /**
     * Tutor triggers (or re-runs) Gemini AI marking on an existing submitted quiz attempt, saving as a draft for approval.
     */
    public function regradeQuizAttemptWithAi(Request $request, LmsQuizAttempt $attempt): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attempt->loadMissing(['quiz.course', 'quiz.questions', 'student']);

        $quiz = $attempt->quiz;
        if (! $quiz) {
            return response()->json(['ok' => false, 'message' => 'Quiz not found.'], 404);
        }

        if ($quiz->course) {
            $this->authGuard->authorizeCourse($user, $quiz->course);
        }

        if (! $this->aiService->isReady()) {
            return response()->json([
                'ok' => false,
                'message' => 'Gemini AI is not configured yet. Add your Gemini API key in Institutional Settings -> Academic & Grading (or GEMINI_API_KEY in .env).',
            ], 422);
        }

        $questions = $quiz->questions()->orderBy('sort_order')->get();
        $totalQuestionPoints = (float) $questions->sum('points');
        if ($totalQuestionPoints <= 0) {
            $totalQuestionPoints = 100.0;
        }

        $answersMap = is_array($attempt->answers_json) ? $attempt->answers_json : [];
        $cleanAnswers = [];
        $baseBreakdown = [];

        foreach ($questions as $question) {
            $rawAnswer = isset($answersMap[$question->id]) ? (string) $answersMap[$question->id] : '';
            $isCorrect = $question->evaluateAnswer($rawAnswer);
            $pts = (float) $question->points;
            $cleanAnswers[$question->id] = $rawAnswer;
            $baseBreakdown[$question->id] = [
                'question_id' => $question->id,
                'question_type' => $question->question_type,
                'student_answer' => $rawAnswer,
                'is_correct' => $isCorrect,
                'points_awarded' => $isCorrect ? $pts : 0.0,
                'max_points' => $pts,
            ];
        }

        $quizMaxScore = (float) ($quiz->max_score ?? 100.0);
        $aiEval = $this->aiService->evaluateQuizAttempt(
            $quiz,
            $questions,
            $cleanAnswers,
            $baseBreakdown,
            $totalQuestionPoints,
            $quizMaxScore
        );

        $attempt->update([
            'grading_breakdown_json' => $aiEval['breakdown'],
            'auto_score' => $aiEval['deterministic_score'],
            'ai_suggested_score' => $aiEval['ai_suggested_score'],
            'ai_feedback_summary' => $aiEval['ai_feedback_summary'],
            'ai_model_used' => $aiEval['model_used'],
            'ai_graded_at' => now(),
            'ai_review_status' => 'pending_tutor_approval',
        ]);

        return response()->json([
            'ok' => true,
            'ai_suggested_score' => $aiEval['ai_suggested_score'],
            'deterministic_score' => $aiEval['deterministic_score'],
            'ai_feedback_summary' => $aiEval['ai_feedback_summary'],
            'ai_model_used' => $aiEval['model_used'],
            'grading_breakdown' => array_values($aiEval['breakdown']),
        ]);
    }

    /**
     * Tutor generates draft quiz questions (MCQs, Short Answers, True/False) via Gemini AI for review in LMS Studio.
     */
    public function generateAiQuizQuestions(Request $request, string $code, LmsQuiz $quiz): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $course = Course::query()->where('code', strtoupper($code))->firstOrFail();
        $this->authGuard->authorizeCourse($user, $course);

        if ((int) $quiz->course_id !== (int) $course->id) {
            return response()->json(['ok' => false, 'message' => 'Quiz does not belong to this course.'], 422);
        }

        $validated = $request->validate([
            'topic' => ['required', 'string', 'max:500'],
            'lesson_id' => ['nullable', 'integer', 'exists:lesson_items,id'],
            'source_notes' => ['nullable', 'string', 'max:6000'],
            'count' => ['required', 'integer', 'min:1', 'max:10'],
            'question_type_mix' => ['required', 'string', Rule::in(['mixed', 'multiple_choice', 'short_answer', 'true_false'])],
            'difficulty' => ['required', 'string', Rule::in(['foundational', 'intermediate', 'advanced'])],
            'points_per_question' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);

        $combinedNotes = trim((string) ($validated['source_notes'] ?? ''));
        if (! empty($validated['lesson_id'])) {
            $lesson = LessonItem::query()->find((int) $validated['lesson_id']);
            if ($lesson && $lesson->content_body) {
                $combinedNotes = trim("Lesson: {$lesson->title}\n{$lesson->content_body}\n\n{$combinedNotes}");
            }
        }

        try {
            $result = $this->aiService->generateQuizQuestions($course, $quiz, [
                'topic' => $validated['topic'],
                'source_notes' => $combinedNotes,
                'count' => (int) $validated['count'],
                'question_type_mix' => $validated['question_type_mix'],
                'difficulty' => $validated['difficulty'],
                'points_per_question' => (float) $validated['points_per_question'],
            ]);

            return response()->json([
                'ok' => true,
                'model' => $result['model'],
                'questions' => $result['questions'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Tutor generates an AI draft score & rubric feedback for a student's Assignment Submission (Tutor Approval Required).
     */
    public function draftAssignmentAiGrade(Request $request, LmsAssignmentSubmission $submission): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $submission->loadMissing(['assignment.course', 'student']);

        if (! $submission->assignment) {
            return response()->json(['ok' => false, 'message' => 'Assignment not found.'], 404);
        }

        if ($submission->assignment->course) {
            $this->authGuard->authorizeCourse($user, $submission->assignment->course);
        }

        try {
            $draft = $this->aiService->draftAssignmentGrade($submission->assignment, $submission);

            $submission->update([
                'ai_suggested_score' => $draft['suggested_score'],
                'ai_suggested_feedback' => $draft['suggested_feedback'],
                'ai_model_used' => $draft['model'],
                'ai_graded_at' => now(),
            ]);

            return response()->json([
                'ok' => true,
                'model' => $draft['model'],
                'suggested_score' => $draft['suggested_score'],
                'suggested_feedback' => $draft['suggested_feedback'],
                'strengths' => $draft['strengths'],
                'improvements' => $draft['improvements'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Tutor resets/deletes a student's Quiz Attempt to grant a retake opportunity.
     */
    public function resetQuizAttempt(Request $request, LmsQuizAttempt $attempt): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attempt->loadMissing(['quiz.course', 'student']);

        $course = $attempt->quiz?->course;
        if ($course) {
            $this->authGuard->authorizeCourse($user, $course);
        }

        $quiz = $attempt->quiz;
        $student = $attempt->student;
        $studentName = $student?->full_name ?? 'Student';
        $quizTitle = $quiz?->title ?? 'Quiz';
        $attemptUuid = (string) $attempt->uuid;

        $attempt->delete();

        if ($quiz && $quiz->assessment_id !== null && $student) {
            $remainingBest = LmsQuizAttempt::query()
                ->where('lms_quiz_id', $quiz->id)
                ->where('student_id', $student->id)
                ->whereNotNull('submitted_at')
                ->where('ai_review_status', '!=', 'pending_tutor_approval')
                ->max('final_score');

            if ($remainingBest !== null) {
                AssessmentResult::query()->updateOrCreate(
                    [
                        'assessment_id' => $quiz->assessment_id,
                        'student_id' => $student->id,
                    ],
                    [
                        'score' => (float) $remainingBest,
                        'graded_at' => now(),
                    ]
                );
            } else {
                AssessmentResult::query()
                    ->where('assessment_id', $quiz->assessment_id)
                    ->where('student_id', $student->id)
                    ->delete();
            }
        }

        if ($course && $student) {
            $this->progressSync->sync($course, $student);
        }

        if ($student?->user_id) {
            $this->notificationService->notifyUser(
                (int) $student->user_id,
                "Quiz Retake Granted: {$quizTitle}",
                "Your instructor reset your attempt on '{$quizTitle}'. You may now open the classroom and retake the quiz."
            );
        }

        AuditLog::record(
            'lms_quiz_attempt_reset',
            'lms_quiz_attempt',
            $attemptUuid,
            [
                'quiz_title' => $quizTitle,
                'student_number' => $student?->student_number,
                'reset_by' => $user->email,
            ],
            $user->id,
            $request
        );

        return back()->with('lms_success', "Reset quiz attempt on '{$quizTitle}' for {$studentName}. The learner may now retake the quiz.");
    }

    /**
     * Securely download an Assignment Dropbox file submission (accessible by student owner or authorized tutor/staff).
     */
    public function downloadSubmission(Request $request, LmsAssignmentSubmission $submission): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $submission->load('student');

        $isOwner = $submission->student && (
            $submission->student->user_id === $user->id
            || strtolower($submission->student->email) === strtolower($user->email)
        );

        if (! $isOwner) {
            $submission->loadMissing('assignment.course');
            if (! $submission->assignment?->course) {
                abort(Response::HTTP_NOT_FOUND, 'Course assignment not found.');
            }
            $this->authGuard->authorizeCourse($user, $submission->assignment->course);
        }

        if (! $submission->file_path || ! Storage::disk('local')->exists($submission->file_path)) {
            abort(Response::HTTP_NOT_FOUND, 'Submission file not found on storage disk.');
        }

        return Storage::disk('local')->download(
            $submission->file_path,
            $submission->original_filename ?: basename($submission->file_path)
        );
    }

    /**
     * Post a new thread or announcement in the Course Discussion Forum.
     */
    public function storeForumThread(Request $request, string $code): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $course = Course::query()->where('code', strtoupper($code))->firstOrFail();
        $this->authorizeCourseParticipant($user, $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'is_announcement' => ['nullable', 'boolean'],
        ]);

        $isTutor = $user->hasAnyRole(['instructor', 'super_admin', 'academy_director', 'department_lead']);
        $isAnnouncement = $isTutor && ! empty($validated['is_announcement']);

        CourseForumThread::query()->create([
            'course_id' => $course->id,
            'author_user_id' => $user->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'is_pinned' => $isAnnouncement,
            'is_announcement' => $isAnnouncement,
        ]);

        if ($isAnnouncement) {
            $this->notificationService->notifyEnrolledStudents(
                $course,
                "[Course Announcement] ({$course->code}): {$validated['title']}",
                $validated['body']
            );
        } else {
            $this->notificationService->notifyCourseInstructor(
                $course,
                "[New Forum Topic] ({$course->code}): {$validated['title']}",
                "{$user->full_name} posted in {$course->code}: {$validated['body']}"
            );
        }

        return back()->with('lms_success', 'Discussion thread posted to the course forum.');
    }

    /**
     * Reply to a Course Discussion Forum thread.
     */
    public function storeForumReply(Request $request, CourseForumThread $thread): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $thread->loadMissing('course');
        if (! $thread->course) {
            abort(Response::HTTP_NOT_FOUND, 'Discussion forum course not found.');
        }
        $this->authorizeCourseParticipant($user, $thread->course);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
        ]);

        $isTutor = $user->hasAnyRole(['instructor', 'super_admin', 'academy_director', 'department_lead']);

        CourseForumReply::query()->create([
            'thread_id' => $thread->id,
            'author_user_id' => $user->id,
            'body' => $validated['body'],
            'is_instructor_endorsement' => $isTutor,
        ]);

        if ($thread->author_user_id && (int) $thread->author_user_id !== (int) $user->id) {
            $badgeText = $isTutor ? ' (Instructor Endorsed Response)' : '';
            $this->notificationService->notifyUser(
                (int) $thread->author_user_id,
                "[Forum Reply]{$badgeText}: {$thread->title}",
                "{$user->full_name} replied to your discussion thread: {$validated['body']}"
            );
        }

        return back()->with('lms_success', 'Reply posted to discussion thread.');
    }

    /**
     * Tutor toggles Pin / Unpin on a Course Forum Thread.
     */
    public function togglePinForumThread(Request $request, CourseForumThread $thread): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $thread->loadMissing('course');

        if ($thread->course) {
            $this->authGuard->authorizeCourse($user, $thread->course);
        }

        $thread->update([
            'is_pinned' => ! $thread->is_pinned,
        ]);

        $status = $thread->is_pinned ? 'pinned to top of forum' : 'unpinned';

        return back()->with('lms_success', "Thread '{$thread->title}' {$status}.");
    }

    /**
     * Tutor deletes a Course Forum Thread.
     */
    public function destroyForumThread(Request $request, CourseForumThread $thread): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $thread->loadMissing('course');

        if ($thread->course) {
            $this->authGuard->authorizeCourse($user, $thread->course);
        }

        $title = $thread->title;
        $thread->delete();

        return back()->with('lms_success', "Deleted forum thread '{$title}'.");
    }

    /**
     * Tutor deletes a Course Forum Reply.
     */
    public function destroyForumReply(Request $request, CourseForumReply $reply): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $reply->loadMissing('thread.course');

        if ($reply->thread?->course) {
            $this->authGuard->authorizeCourse($user, $reply->thread->course);
        }

        $reply->delete();

        return back()->with('lms_success', 'Removed forum reply.');
    }

    /**
     * Mark all unread portal notifications as read for the authenticated user.
     */
    public function markNotificationsRead(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $count = $this->notificationService->markAllReadForUser($user->id);

        return back()->with('notification_success', "Marked {$count} notification(s) as read.");
    }

    /**
     * Render printable & cryptographically verifiable Course Completion Certificate (/student/courses/{code}/certificate).
     */
    public function courseCertificate(Request $request, string $code): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        $course = Course::query()
            ->with(['instructor.user', 'program'])
            ->where('code', strtoupper($code))
            ->firstOrFail();

        $studentProfile = StudentProfile::query()
            ->forUser($user)
            ->first();

        if (! $studentProfile && $user->hasAnyRole(['super_admin', 'academy_director', 'instructor'])) {
            $studentProfile = StudentProfile::query()->firstOrFail();
        }

        if (! $studentProfile) {
            abort(Response::HTTP_FORBIDDEN, 'Student profile required to view course certificate.');
        }

        $enrollment = CourseEnrollment::query()
            ->where('course_id', $course->id)
            ->where('student_id', $studentProfile->id)
            ->firstOrFail();

        $transcript = $this->transcriptService->generateTranscript($studentProfile);
        $courseRecord = collect($transcript['courses'])->firstWhere('code', $course->code);

        $certificateHash = strtoupper(substr(hash(
            'sha256',
            "SEA-CERT|{$studentProfile->student_number}|{$course->code}|{$enrollment->progress_percent}"
        ), 0, 20));

        $props = [
            'user' => $user,
            'course' => $course,
            'studentProfile' => $studentProfile,
            'enrollment' => $enrollment,
            'courseRecord' => $courseRecord,
            'certificateHash' => $certificateHash,
            'certificateTitle' => 'Certificate of Course Completion',
            'title' => "Certificate of Course Completion — {$course->code} | SmartEdge Tech Academy",
        ];

        return Inertia::render('Student/Certificate', $props);
    }

    /**
     * Recalculate progress percentage for all students enrolled in a course.
     */
    private function recalculateProgressForCourse(Course $course): void
    {
        $enrollments = CourseEnrollment::query()
            ->with('student')
            ->where('course_id', $course->id)
            ->get();

        foreach ($enrollments as $enr) {
            if ($enr->student) {
                $this->progressSync->sync($course, $enr->student);
            }
        }
    }

    /**
     * Authorize that the user is enrolled in the course or is staff authorized to access it.
     */
    protected function authorizeCourseParticipant(User $user, Course $course): ?StudentProfile
    {
        if ($user->hasAnyRole(['super_admin', 'academy_director', 'department_lead'])) {
            return null;
        }

        if ($user->hasRole('instructor') || $user->can('instructor.grade') || $user->can('instructor.view')) {
            $this->authGuard->authorizeCourse($user, $course);
            return null;
        }

        $studentProfile = StudentProfile::query()
            ->forUser($user)
            ->first();

        if (! $studentProfile) {
            abort(Response::HTTP_FORBIDDEN, 'Student profile not found for this account.');
        }

        $isEnrolled = CourseEnrollment::query()
            ->where('course_id', $course->id)
            ->where('student_id', $studentProfile->id)
            ->whereIn('status', ['enrolled', 'completed'])
            ->exists();

        if (! $isEnrolled) {
            abort(Response::HTTP_FORBIDDEN, "Access denied: You are not enrolled in {$course->code}.");
        }

        return $studentProfile;
    }
}
