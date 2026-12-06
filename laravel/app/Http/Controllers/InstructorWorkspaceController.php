<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Instructor\PublishGradesAction;
use App\Actions\Instructor\RecordAttendanceAction;
use App\Http\Requests\Instructor\PublishGradesRequest;
use App\Http\Requests\Instructor\RecordAttendanceRequest;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseSection;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Academic\ExcelGradebookService;
use App\Services\Academic\InstructorAuthorizationGuard;
use App\Services\Academic\TranscriptCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstructorWorkspaceController extends Controller
{
    public function __construct(
        private readonly RecordAttendanceAction $recordAttendanceAction,
        private readonly PublishGradesAction $publishGradesAction,
        private readonly TranscriptCalculatorService $transcriptService,
        private readonly InstructorAuthorizationGuard $authGuard,
        private readonly ExcelGradebookService $excelGradebookService
    ) {}

    /**
     * Save or update a course section attendance roster (including per-learner remarks) for a specific session date.
     */
    public function storeAttendance(RecordAttendanceRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $section = CourseSection::query()->findOrFail((int) $validated['course_section_id']);
        $this->authGuard->authorizeSection($user, $section);

        $sessionDate = (string) $validated['session_date'];
        $attendanceMap = (array) $validated['attendance'];
        $remarksMap = (array) ($validated['remarks'] ?? []);

        $result = $this->recordAttendanceAction->execute($section, $sessionDate, $attendanceMap, $user, $remarksMap);

        return redirect()
            ->route('portal.instructor', [
                'section_id' => $section->id,
                'session_date' => $sessionDate,
            ])
            ->with('instructor_success', "Attendance roster saved for {$result['section_code']} on {$result['session_date']} ({$result['recorded_count']} learners updated).");
    }

    /**
     * Store inline attendance for an individual student (as triggered by dashboard fast-action).
     */
    public function markSingle(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'section_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'status' => ['required', 'in:present,late,absent'],
        ]);

        $section = CourseSection::query()->findOrFail((int) $validated['section_id']);
        $this->authGuard->authorizeSection($user, $section);

        $sessionDate = now()->format('Y-m-d');
        $this->recordAttendanceAction->execute(
            $section,
            $sessionDate,
            [(int) $validated['student_id'] => (string) $validated['status']],
            $user
        );

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => 'Attendance recorded successfully.']);
        }

        return back()->with('instructor_success', "Attendance marked as {$validated['status']}.");
    }

    /**
     * Publish spreadsheet-style assessment scores and feedback for a course.
     */
    public function storeGrades(PublishGradesRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $course = Course::query()->findOrFail((int) $validated['course_id']);
        $this->authGuard->authorizeCourse($user, $course);

        $gradesMatrix = (array) $validated['grades'];

        $result = $this->publishGradesAction->execute($course, $gradesMatrix, $user);

        $redirectParams = [];
        if (! empty($validated['section_id'])) {
            $redirectParams['section_id'] = (int) $validated['section_id'];
        }

        return redirect()
            ->route('portal.instructor', $redirectParams)
            ->with('instructor_success', "Published {$result['updated_count']} assessment grade entries for {$result['course_code']} and updated learner GPA transcripts.");
    }

    /**
     * Create a new Official Gradebook Assessment column for a course.
     */
    public function storeAssessment(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'section_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'maximum_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'due_at' => ['nullable', 'date'],
        ]);

        $course = Course::query()->findOrFail((int) $validated['course_id']);
        $this->authGuard->authorizeCourse($user, $course);

        $assessment = Assessment::query()->create([
            'course_id' => $course->id,
            'title' => trim((string) $validated['title']),
            'maximum_score' => (float) $validated['maximum_score'],
            'due_at' => $validated['due_at'] ?? now()->addDays(14),
            'created_at' => now(),
        ]);

        AuditLog::record(
            'assessment_created',
            'assessment',
            (string) $assessment->uuid,
            [
                'course_code' => $course->code,
                'title' => $assessment->title,
                'maximum_score' => (float) $assessment->maximum_score,
            ],
            $user->id,
            $request
        );

        $redirectParams = ! empty($validated['section_id']) ? ['section_id' => (int) $validated['section_id']] : [];

        return redirect()
            ->route('portal.instructor', $redirectParams)
            ->with('instructor_success', "Added official gradebook assessment '{$assessment->title}' (Max: {$assessment->maximum_score} pts) to {$course->code}.");
    }

    /**
     * Update an existing Official Gradebook Assessment column.
     */
    public function updateAssessment(Request $request, Assessment $assessment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assessment->loadMissing('course');

        if ($assessment->course) {
            $this->authGuard->authorizeCourse($user, $assessment->course);
        }

        $validated = $request->validate([
            'section_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'maximum_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'due_at' => ['nullable', 'date'],
        ]);

        $assessment->update([
            'title' => trim((string) $validated['title']),
            'maximum_score' => (float) $validated['maximum_score'],
            'due_at' => $validated['due_at'] ?? $assessment->due_at,
        ]);

        AuditLog::record(
            'assessment_updated',
            'assessment',
            (string) $assessment->uuid,
            [
                'title' => $assessment->title,
                'maximum_score' => (float) $assessment->maximum_score,
            ],
            $user->id,
            $request
        );

        $redirectParams = ! empty($validated['section_id']) ? ['section_id' => (int) $validated['section_id']] : [];

        return redirect()
            ->route('portal.instructor', $redirectParams)
            ->with('instructor_success', "Updated official assessment '{$assessment->title}'.");
    }

    /**
     * Delete an Official Gradebook Assessment column.
     */
    public function destroyAssessment(Request $request, Assessment $assessment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assessment->loadMissing('course');

        if ($assessment->course) {
            $this->authGuard->authorizeCourse($user, $assessment->course);
        }

        $title = $assessment->title;
        $uuid = (string) $assessment->uuid;
        $assessment->delete();

        AuditLog::record(
            'assessment_deleted',
            'assessment',
            $uuid,
            ['title' => $title],
            $user->id,
            $request
        );

        $sectionId = $request->input('section_id');
        $redirectParams = $sectionId ? ['section_id' => (int) $sectionId] : [];

        return redirect()
            ->route('portal.instructor', $redirectParams)
            ->with('instructor_success', "Removed assessment '{$title}' from the course gradebook.");
    }

    /**
     * Export a Course Section's Official Gradebook Matrix as a CSV file.
     */
    public function exportGradebookCsv(Request $request, CourseSection $section): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $section->loadMissing('course.assessments');
        $this->authGuard->authorizeSection($user, $section);

        $course = $section->course;
        $assessments = $course ? $course->assessments()->orderBy('id')->get() : collect();

        $enrollments = CourseEnrollment::query()
            ->with('student')
            ->where('course_id', $section->course_id)
            ->where(function ($q) use ($section): void {
                $q->where('course_section_id', $section->id)
                    ->orWhereNull('course_section_id');
            })
            ->orderBy('id')
            ->get();

        $studentIds = $enrollments->pluck('student_id')->all();
        $existingResults = AssessmentResult::query()
            ->whereIn('student_id', $studentIds)
            ->whereIn('assessment_id', $assessments->pluck('id')->all())
            ->get()
            ->groupBy('student_id');

        $totalMax = (float) $assessments->sum('maximum_score');
        if ($totalMax <= 0) {
            $totalMax = 100.0;
        }

        $filename = sprintf('SmartEdge_Gradebook_%s_%s.csv', $section->section_code, now()->format('Ymd'));

        return response()->streamDownload(function () use ($section, $assessments, $enrollments, $existingResults, $totalMax): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            // UTF-8 BOM for Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");

            $headers = ['Student Number', 'Full Name', 'Cohort', 'Section Code'];
            foreach ($assessments as $ass) {
                $headers[] = "{$ass->title} (Max {$ass->maximum_score})";
                $headers[] = "{$ass->title} Feedback";
            }
            $headers[] = "Total Earned (Max {$totalMax})";
            $headers[] = 'Percentage (%)';
            $headers[] = 'Letter Grade';
            $headers[] = 'GPA Points (4.0)';
            $headers[] = 'Standing Remark';

            fputcsv($out, $headers);

            foreach ($enrollments as $enr) {
                $stu = $enr->student;
                if (! $stu) {
                    continue;
                }
                $stuResults = $existingResults->get($stu->id, collect())->keyBy('assessment_id');
                $earned = 0.0;
                $hasAny = false;

                $row = [
                    $stu->student_number,
                    $stu->full_name,
                    $stu->cohort ?? '2026 Cohort',
                    $section->section_code,
                ];

                foreach ($assessments as $ass) {
                    $res = $stuResults->get($ass->id);
                    $score = $res?->score !== null ? (float) $res->score : null;
                    if ($score !== null) {
                        $earned += $score;
                        $hasAny = true;
                    }
                    $row[] = $score !== null ? number_format($score, 2, '.', '') : '';
                    $row[] = $res?->feedback ?? '';
                }

                $pct = $hasAny ? round(($earned / $totalMax) * 100.0, 1) : null;
                $eval = $pct !== null
                    ? $this->transcriptService->evaluatePercentage($pct)
                    : ['letter' => 'IP', 'gpa_points' => 0.0, 'remark' => 'In Progress'];

                $row[] = number_format($earned, 2, '.', '');
                $row[] = $pct !== null ? number_format($pct, 1, '.', '') : 'N/A';
                $row[] = $eval['letter'];
                $row[] = number_format((float) $eval['gpa_points'], 2, '.', '');
                $row[] = $eval['remark'];

                fputcsv($out, ExportController::sanitizeCsvRow($row));
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export a Course Section's Attendance Register as a CSV file.
     */
    public function exportAttendanceCsv(Request $request, CourseSection $section): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authGuard->authorizeSection($user, $section);

        $enrollments = CourseEnrollment::query()
            ->with('student')
            ->where('course_id', $section->course_id)
            ->where(function ($q) use ($section): void {
                $q->where('course_section_id', $section->id)
                    ->orWhereNull('course_section_id');
            })
            ->orderBy('id')
            ->get();

        $enrollmentIds = $enrollments->pluck('id')->all();
        $records = AttendanceRecord::query()
            ->whereIn('enrollment_id', $enrollmentIds)
            ->orderByDesc('session_date')
            ->get();

        $byEnrollment = $records->groupBy('enrollment_id');
        $filename = sprintf('SmartEdge_Attendance_%s_%s.csv', $section->section_code, now()->format('Ymd'));

        return response()->streamDownload(function () use ($section, $enrollments, $byEnrollment): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Student Number',
                'Full Name',
                'Cohort',
                'Section Code',
                'Session Date',
                'Attendance Status',
                'Remarks / Notes',
                'Cumulative Attendance Rate (%)',
            ]);

            foreach ($enrollments as $enr) {
                $stu = $enr->student;
                if (! $stu) {
                    continue;
                }
                $history = $byEnrollment->get($enr->id, collect());
                $totalSess = $history->count();
                $presSess = $history->whereIn('status', ['present', 'late'])->count();
                $rate = $totalSess > 0 ? (int) round(($presSess / $totalSess) * 100) : 100;

                if ($history->isEmpty()) {
                    fputcsv($out, ExportController::sanitizeCsvRow([
                        $stu->student_number,
                        $stu->full_name,
                        $stu->cohort ?? '2026 Cohort',
                        $section->section_code,
                        'No sessions recorded',
                        'N/A',
                        '',
                        "{$rate}%",
                    ]));
                    continue;
                }

                foreach ($history as $rec) {
                    fputcsv($out, ExportController::sanitizeCsvRow([
                        $stu->student_number,
                        $stu->full_name,
                        $stu->cohort ?? '2026 Cohort',
                        $section->section_code,
                        $rec->session_date?->format('Y-m-d') ?? '',
                        strtoupper((string) $rec->status),
                        (string) ($rec->remarks ?? ''),
                        "{$rate}%",
                    ]));
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * View printable Official Academic Transcript (Accessible by the student owner, instructors, admissions, or leadership).
     */
    public function showTranscript(Request $request, ?string $studentNumber = null): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        $studentProfile = null;
        if ($studentNumber !== null && $studentNumber !== '') {
            $studentProfile = StudentProfile::query()
                ->where('student_number', $studentNumber)
                ->firstOrFail();
        } else {
            $studentProfile = StudentProfile::query()
                ->forUser($user)
                ->first();

            if (! $studentProfile && $user->hasAnyRole(['super_admin', 'academy_director', 'instructor', 'admissions_leadership'])) {
                $studentProfile = StudentProfile::query()->firstOrFail();
            }
        }

        if (! $studentProfile) {
            abort(Response::HTTP_NOT_FOUND, 'Student profile not found.');
        }

        // Authorization check: Student can only view their own transcript; staff with academic/admissions/leadership privileges can view any
        $isOwner = $studentProfile->user_id === $user->id || strtolower($studentProfile->email) === strtolower($user->email);
        $isAuthorizedStaff = $user->can('instructor.view')
            || $user->can('instructor.grade')
            || $user->can('admissions.view')
            || $user->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'instructor']);

        if (! $isOwner && ! $isAuthorizedStaff) {
            abort(Response::HTTP_FORBIDDEN, 'You are not authorized to view this student academic transcript.');
        }

        $transcript = $this->transcriptService->generateTranscript($studentProfile);

        return Inertia::render('Student/Transcript', [
            'user' => $user,
            'institutionHeading' => 'SMARTEDGE TECH ACADEMY',
            'studentProfile' => $studentProfile,
            'transcript' => $transcript,
            'activeSidebar' => 'transcript',
            'pageId' => 'student-transcript',
            'title' => 'Official Course Completion Record — ' . $studentProfile->student_number . ' | SmartEdge Tech Academy',
        ]);
    }

    /**
     * Download pre-populated Excel (.xlsx) Grade Entry Template for a Course Section.
     */
    public function downloadSectionGradeTemplate(Request $request, CourseSection $section): Response
    {
        /** @var User $user */
        $user = $request->user();
        $section->loadMissing('course');
        $this->authGuard->authorizeSection($user, $section);

        if (! $section->course) {
            abort(Response::HTTP_NOT_FOUND, 'Course not found for this section.');
        }

        $workbook = $this->excelGradebookService->generateTemplateWorkbook(
            $section->course,
            $section,
            $user->full_name
        );

        return response($workbook['content'], 200, [
            'Content-Type' => $workbook['mime'],
            'Content-Disposition' => 'attachment; filename="' . $workbook['filename'] . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Download pre-populated Excel (.xlsx) Grade Entry Template for an LMS Course by course code.
     */
    public function downloadCourseGradeTemplate(Request $request, string $code): Response
    {
        /** @var User $user */
        $user = $request->user();
        $course = Course::query()->where('code', strtoupper($code))->firstOrFail();
        $this->authGuard->authorizeCourse($user, $course);

        $workbook = $this->excelGradebookService->generateTemplateWorkbook(
            $course,
            null,
            $user->full_name
        );

        return response($workbook['content'], 200, [
            'Content-Type' => $workbook['mime'],
            'Content-Disposition' => 'attachment; filename="' . $workbook['filename'] . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Import a tutor's completed Excel (.xlsx) or CSV grade sheet for a Course Section.
     */
    public function importSectionGrades(Request $request, CourseSection $section): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $section->loadMissing('course');
        $this->authGuard->authorizeSection($user, $section);

        if (! $section->course) {
            abort(Response::HTTP_NOT_FOUND, 'Course not found for this section.');
        }

        $request->validate([
            'grade_file' => ['required', 'file', 'max:5120'],
        ]);

        $file = $request->file('grade_file');
        $ext = strtolower((string) $file?->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', 'Please upload a valid Excel (.xlsx) or CSV (.csv) grade template.');
        }

        try {
            $parsed = $this->excelGradebookService->parseUploadedGradebook($section->course, $file);
            $result = $this->publishGradesAction->execute($section->course, $parsed['grades_matrix'], $user);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            $firstMessage = collect($ve->errors())->flatten()->first() ?: 'Grade sheet validation failed.';

            return redirect()
                ->route('portal.instructor', ['section_id' => $section->id])
                ->with('error', (string) $firstMessage);
        }

        AuditLog::record(
            'excel_gradebook_imported',
            'course_section',
            $section->section_code,
            [
                'course_code' => $section->course->code,
                'filename' => $file->getClientOriginalName(),
                'students_matched' => $parsed['matched_students'],
                'scores_imported' => $result['updated_count'],
            ],
            $user->id,
            $request
        );

        return redirect()
            ->route('portal.instructor', ['section_id' => $section->id])
            ->with(
                'instructor_success',
                "Excel grade sheet imported! Published {$result['updated_count']} assessment score(s) across {$parsed['matched_students']} learner(s) in {$section->section_code} and updated transcripts."
            );
    }

    /**
     * Import a tutor's completed Excel (.xlsx) or CSV grade sheet directly from LMS Course Studio.
     */
    public function importCourseGrades(Request $request, string $code): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $course = Course::query()->where('code', strtoupper($code))->firstOrFail();
        $this->authGuard->authorizeCourse($user, $course);

        $request->validate([
            'grade_file' => ['required', 'file', 'max:5120'],
        ]);

        $file = $request->file('grade_file');
        $ext = strtolower((string) $file?->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', 'Please upload a valid Excel (.xlsx) or CSV (.csv) grade template.');
        }

        try {
            $parsed = $this->excelGradebookService->parseUploadedGradebook($course, $file);
            $result = $this->publishGradesAction->execute($course, $parsed['grades_matrix'], $user);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            $firstMessage = collect($ve->errors())->flatten()->first() ?: 'Grade sheet validation failed.';

            return back()->with('error', (string) $firstMessage);
        }

        AuditLog::record(
            'excel_gradebook_imported',
            'course',
            $course->code,
            [
                'filename' => $file->getClientOriginalName(),
                'students_matched' => $parsed['matched_students'],
                'scores_imported' => $result['updated_count'],
            ],
            $user->id,
            $request
        );

        return back()->with(
            'lms_success',
            "Excel grade sheet imported! Published {$result['updated_count']} official assessment score(s) across {$parsed['matched_students']} learner(s) in {$course->code}."
        );
    }
}
