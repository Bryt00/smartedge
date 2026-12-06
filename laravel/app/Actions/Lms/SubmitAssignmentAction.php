<?php

declare(strict_types=1);

namespace App\Actions\Lms;

use App\Models\AuditLog;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\StudentProfile;
use App\Services\Academic\AcademicNotificationService;
use App\Services\Lms\CourseProgressSynchronizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitAssignmentAction
{
    public function __construct(
        private readonly CourseProgressSynchronizer $progressSync,
        private readonly AcademicNotificationService $notificationService
    ) {}

    /**
     * Submit or update a student's assignment deliverable (file upload and/or text/repo URL) with deadline enforcement.
     *
     * @param  array{submission_text?: string|null, repository_url?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function execute(
        LmsAssignment $assignment,
        StudentProfile $student,
        array $data,
        ?UploadedFile $uploadedFile = null
    ): LmsAssignmentSubmission {
        $now = now();

        if ($assignment->available_from !== null && $now->lessThan($assignment->available_from)) {
            throw ValidationException::withMessages([
                'assignment' => "This assignment dropbox is not open yet. It opens on {$assignment->available_from->format('M d, Y H:i')}.",
            ]);
        }

        $isPastDue = $assignment->due_at !== null && $now->greaterThan($assignment->due_at);
        if ($isPastDue && ! $assignment->allow_late) {
            throw ValidationException::withMessages([
                'assignment' => "Deadline Expired: The submission window for '{$assignment->title}' closed on {$assignment->due_at->format('M d, Y H:i')} and late uploads are locked by the tutor.",
            ]);
        }

        $submissionText = isset($data['submission_text']) ? trim((string) $data['submission_text']) : '';
        $repositoryUrl = isset($data['repository_url']) ? trim((string) $data['repository_url']) : '';

        if ($submissionText === '' && $repositoryUrl === '' && $uploadedFile === null) {
            throw ValidationException::withMessages([
                'submission_text' => 'Please provide a file upload, repository URL, or written submission notes.',
            ]);
        }

        return DB::transaction(function () use ($assignment, $student, $submissionText, $repositoryUrl, $uploadedFile, $isPastDue, $now): LmsAssignmentSubmission {
            $existing = LmsAssignmentSubmission::query()
                ->where('lms_assignment_id', $assignment->id)
                ->where('student_id', $student->id)
                ->first();

            $filePath = $existing?->file_path;
            $originalFilename = $existing?->original_filename;
            $fileSize = $existing?->file_size;

            if ($uploadedFile !== null) {
                $filePath = $uploadedFile->store("lms_submissions/{$assignment->course_id}/{$assignment->id}", 'local');
                $originalFilename = $uploadedFile->getClientOriginalName();
                $fileSize = (int) $uploadedFile->getSize();
            }

            $submission = LmsAssignmentSubmission::query()->updateOrCreate(
                [
                    'lms_assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                ],
                [
                    'submission_text' => $submissionText !== '' ? $submissionText : ($existing?->submission_text),
                    'repository_url' => $repositoryUrl !== '' ? $repositoryUrl : ($existing?->repository_url),
                    'file_path' => $filePath,
                    'original_filename' => $originalFilename,
                    'file_size' => $fileSize,
                    'is_late' => $isPastDue,
                    'status' => 'submitted',
                    'submitted_at' => $now,
                ]
            );

            $assignment->load('course');
            if ($assignment->course) {
                $this->progressSync->sync($assignment->course, $student);
                $this->notificationService->notifyCourseInstructor(
                    $assignment->course,
                    "Assignment Deliverable Submitted: {$assignment->title}",
                    "{$student->full_name} ({$student->student_number}) submitted a deliverable for '{$assignment->title}'" . ($isPastDue ? ' (Flagged Late).' : '.')
                );
            }

            AuditLog::record(
                'lms_assignment_submitted',
                'lms_assignment_submission',
                (string) $submission->id,
                [
                    'assignment_id' => $assignment->id,
                    'assignment_title' => $assignment->title,
                    'student_number' => $student->student_number,
                    'has_file' => $filePath !== null,
                    'repository_url' => $repositoryUrl ?: null,
                    'is_late' => $isPastDue,
                ],
                $student->user_id
            );

            return $submission;
        });
    }
}

