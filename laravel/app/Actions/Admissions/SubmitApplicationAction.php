<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationCourse;
use App\Models\AuditLog;
use App\Models\Cohort;
use App\Models\Department;
use App\Models\Program;
use App\Models\WorkflowCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SubmitApplicationAction
{
    /**
     * Submit an admissions application and provision its corresponding workflow case and documents.
     */
    public function execute(array $validated, string $ipAddress, array $uploadedFiles = []): Application
    {
        return DB::transaction(function () use ($validated, $ipAddress, $uploadedFiles): Application {
            // Resolve applied courses/programs (multi-course support)
            $programNames = [];
            if (! empty($validated['programs']) && is_array($validated['programs'])) {
                $programNames = array_values(array_unique(array_filter(array_map('trim', $validated['programs']))));
            }
            if ($programNames === [] && ! empty($validated['program'])) {
                $programNames = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $validated['program'])))));
            }

            $programs = Program::query()
                ->whereIn('name', $programNames)
                ->where('status', 'active')
                ->get();

            if ($programs->isEmpty()) {
                // Try fuzzy lookup by first word or active fallback
                if (! empty($programNames[0])) {
                    $fallback = Program::query()
                        ->where('name', 'like', '%' . $programNames[0] . '%')
                        ->where('status', 'active')
                        ->first();
                    if ($fallback) {
                        $programs = collect([$fallback]);
                    }
                }
            }

            if ($programs->isEmpty()) {
                throw new RuntimeException('Select currently available SmartEdge practical course(s).');
            }

            $primaryProgram = $programs->first();
            $combinedProgramName = $programs->pluck('name')->implode(', ');

            $admissionsDept = Department::query()
                ->where('slug', 'admissions-enrollment')
                ->first();

            if (! $admissionsDept) {
                throw new RuntimeException('Admissions department is not configured.');
            }

            // Resolve Cohort: check explicit cohort_id or find active cohort for primary program or general
            $cohort = null;
            if (! empty($validated['cohort_id'])) {
                $cohort = Cohort::query()->where('id', $validated['cohort_id'])->first();
            } elseif (! empty($validated['cohort'])) {
                $cohort = Cohort::query()->where('name', $validated['cohort'])->first();
            }

            if (! $cohort) {
                $cohort = Cohort::query()
                    ->whereIn('program_id', $programs->pluck('id')->all())
                    ->whereIn('status', ['open', 'closing_soon'])
                    ->orderBy('start_date')
                    ->first();

                if (! $cohort) {
                    $cohort = Cohort::query()
                        ->whereIn('status', ['open', 'closing_soon'])
                        ->orderBy('start_date')
                        ->first();
                }
            }

            // Automated Waitlisting Check across all applied courses and the cohort
            $isWaitlisted = false;
            $waitlistReasons = [];

            if ($cohort && $cohort->isAtCapacity()) {
                $isWaitlisted = true;
                $waitlistReasons[] = "Assigned cohort '{$cohort->name}' has reached capacity ({$cohort->intake_capacity} seats).";
            } elseif ($cohort && ! $cohort->isApplicationOpen()) {
                $isWaitlisted = true;
                $waitlistReasons[] = "Application deadline for cohort '{$cohort->name}' has passed.";
            }

            foreach ($programs as $prog) {
                if ($prog->isAtCapacity()) {
                    $isWaitlisted = true;
                    $waitlistReasons[] = "Course '{$prog->name}' has reached intake capacity ({$prog->intake_capacity} seats).";
                }
            }

            $waitlistReason = $waitlistReasons !== [] ? implode(' ', $waitlistReasons) . ' Placed on priority waitlist.' : null;

            $reference = 'SEA-' . now()->format('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $selectedCoursesPayload = $programs->map(static fn (Program $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category,
                'duration' => $p->duration,
            ])->values()->all();

            /** @var Application $application */
            $application = Application::query()->create([
                'application_reference' => $reference,
                'program_id' => $primaryProgram->id,
                'cohort_id' => $cohort?->id,
                'first_name' => $validated['firstName'],
                'last_name' => $validated['lastName'],
                'email' => strtolower($validated['email']),
                'phone' => $validated['phone'],
                'gender' => $validated['gender'] ?? null,
                'date_of_birth' => $validated['dob'] ?? null,
                'nationality' => $validated['nationality'] ?? null,
                'applicant_type' => $validated['applicantType'] ?? 'New Student',
                'program_category' => $primaryProgram->category,
                'program_name' => $combinedProgramName,
                'selected_courses' => $selectedCoursesPayload,
                'award_level' => $validated['awardLevel'] ?? null,
                'delivery_mode' => $validated['deliveryMode'] ?? 'In-person',
                'study_schedule' => $validated['studySchedule'] ?? null,
                'funding_type' => $validated['fundingType'] ?? null,
                'highest_education' => $validated['highestEducation'] ?? null,
                'emergency_contact' => $validated['emergencyContact'] ?? null,
                'emergency_phone' => $validated['emergencyPhone'] ?? null,
                'address' => $validated['address'] ?? null,
                'message' => $validated['message'] ?? null,
                'consent_at' => now(),
                'ip_address' => $ipAddress,
                'status' => $isWaitlisted ? ApplicationStatus::Waitlisted->value : ApplicationStatus::New->value,
                'submitted_at' => now(),
            ]);

            // Save individual applied courses to pivot table
            foreach ($programs as $prog) {
                ApplicationCourse::query()->create([
                    'application_id' => $application->id,
                    'program_id' => $prog->id,
                    'course_code' => $prog->code ?? 'COURSE',
                    'course_title' => $prog->name,
                    'category' => $prog->category,
                    'tuition_fee' => 450.00,
                ]);
            }

            // Handle file uploads
            $this->storeDocuments($application, $uploadedFiles);

            $caseId = 'APP-' . $reference;

            WorkflowCase::query()->create([
                'case_id' => $caseId,
                'department_id' => $admissionsDept->id,
                'title' => ($isWaitlisted ? '[WAITLIST] ' : 'Admission Application: ') . $application->first_name . ' ' . $application->last_name . ' (' . $combinedProgramName . ')',
                'requester_type' => 'Applicant',
                'status' => 'New',
                'stage' => $isWaitlisted ? 'Waitlist' : 'Under Review',
                'priority' => $isWaitlisted ? 'Low' : 'Normal',
                'confidentiality' => 'standard',
                'source_type' => 'application',
                'source_id' => (string) $application->id,
                'decision_reason' => $waitlistReason ?: $application->message,
            ]);

            AuditLog::record(
                $isWaitlisted ? 'application_waitlisted' : 'application_submitted',
                'application',
                $reference,
                [
                    'program' => $combinedProgramName,
                    'programs' => $programs->pluck('name')->all(),
                    'cohort' => $cohort?->name,
                    'waitlisted' => $isWaitlisted,
                    'waitlist_reason' => $waitlistReason,
                    'ip' => $ipAddress,
                    'documents_count' => $application->documents()->count(),
                ]
            );

            return $application;
        });
    }

    private function storeDocuments(Application $application, array $files): void
    {
        $fileMappings = [
            'transcript_file' => ['type' => 'transcript', 'disk' => 'local', 'dir' => "documents/{$application->id}"],
            'id_document_file' => ['type' => 'national_id', 'disk' => 'local', 'dir' => "documents/{$application->id}"],
            'passport_photo_file' => ['type' => 'passport_photo', 'disk' => 'public', 'dir' => 'photos'],
        ];

        foreach ($fileMappings as $inputKey => $meta) {
            $file = $files[$inputKey] ?? null;
            if ($file instanceof UploadedFile && $file->isValid()) {
                $path = $file->store($meta['dir'], $meta['disk']);
                ApplicationDocument::query()->create([
                    'application_id' => $application->id,
                    'document_type' => $meta['type'],
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size' => $file->getSize(),
                    'mime_type' => (string) ($file->getMimeType() ?? 'application/octet-stream'),
                    'disk' => $meta['disk'],
                ]);
            }
        }
    }
}
