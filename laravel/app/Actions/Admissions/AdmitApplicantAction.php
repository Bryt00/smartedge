<?php

declare(strict_types=1);

namespace App\Actions\Admissions;

use App\Enums\ApplicationStatus;
use App\Enums\ClearanceStatus;
use App\Events\ApplicantAdmitted;
use App\Models\AcademicTerm;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Cohort;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseSection;
use App\Models\FinanceRecord;
use App\Models\Program;
use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\WorkflowCase;
use App\Services\Admissions\IndexNumberGenerator;
use App\Services\Identity\InstitutionalEmailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdmitApplicantAction
{
    /**
     * Admit an applicant, provision their official StudentProfile, User SIP account, and FinanceRecord.
     */
    public function execute(Application $application, User $admittedBy): StudentProfile
    {
        if ($application->status === ApplicationStatus::Approved->value && $application->studentProfile) {
            return $application->studentProfile;
        }

        return DB::transaction(function () use ($application, $admittedBy): StudentProfile {
            $emailService = app(InstitutionalEmailService::class);
            $personalEmail = strtolower(trim((string) $application->email));

            $existingProfile = StudentProfile::query()->where('application_id', $application->id)->first();
            $studentNumber = $existingProfile?->student_number ?: app(IndexNumberGenerator::class)->generate($application);
            $institutionalEmail = $emailService->generateStudentEmail($studentNumber, $existingProfile?->user_id ? (int) $existingProfile->user_id : null);

            // 1. Provision SIP User Account using institutional {indexnumber}@{domain} email
            $user = ($existingProfile?->user_id ? User::query()->find($existingProfile->user_id) : null)
                ?? User::query()->whereRaw('LOWER(email) = ?', [$institutionalEmail])->first()
                ?? User::query()->whereRaw('LOWER(personal_email) = ?', [$personalEmail])->first()
                ?? User::query()->whereRaw('LOWER(email) = ?', [$personalEmail])->first();

            $tempPassword = 'SE@' . Str::random(6) . '!' . random_int(10, 99);

            if (! $user) {
                $user = User::query()->create([
                    'full_name' => $application->first_name . ' ' . $application->last_name,
                    'email' => $institutionalEmail,
                    'personal_email' => $personalEmail,
                    'password_hash' => Hash::make($tempPassword),
                    'status' => 'active',
                    'force_password_change' => true,
                ]);
            } else {
                $isStaffAccount = $user->hasAnyRole([
                    'super_admin',
                    'academy_director',
                    'admissions_leadership',
                    'department_lead',
                    'finance',
                    'department_officer',
                    'instructor',
                ]);
                $updateAttrs = [
                    'email' => $isStaffAccount ? $user->email : $institutionalEmail,
                    'personal_email' => $user->personal_email ?: $personalEmail,
                    'status' => 'active',
                ];
                if (! $isStaffAccount) {
                    $updateAttrs['password_hash'] = Hash::make($tempPassword);
                    $updateAttrs['force_password_change'] = true;
                }
                $user->update($updateAttrs);
                if ($isStaffAccount) {
                    $institutionalEmail = $user->email;
                }
            }

            // Attach student role (Priority 20)
            $studentRole = Role::query()->where('slug', 'student')->first();
            if ($studentRole && ! $user->roles()->where('roles.id', $studentRole->id)->exists()) {
                $user->roles()->attach($studentRole->id);
            }

            // Assign Cohort based on application's assigned cohort, or active program cohort, or academic intake
            $cohortName = null;
            $cohortId = $application->cohort_id;

            if ($cohortId) {
                $cohortObj = Cohort::query()->find($cohortId);
                $cohortName = $cohortObj?->name;
            }

            if (! $cohortName && $application->program_id) {
                $candidateCohorts = Cohort::query()
                    ->where('program_id', $application->program_id)
                    ->whereIn('status', ['open', 'closing_soon', 'in_progress'])
                    ->orderBy('start_date')
                    ->get();

                $schedTerm = strtolower(trim((string) $application->study_schedule));
                $programCohort = $candidateCohorts->first(static fn (Cohort $c): bool => ! $c->isAtCapacity() && $schedTerm !== '' && str_contains(strtolower((string) ($c->study_schedule . ' ' . $c->name)), explode(' ', $schedTerm)[0]))
                    ?? $candidateCohorts->first(static fn (Cohort $c): bool => ! $c->isAtCapacity())
                    ?? $candidateCohorts->first();

                if ($programCohort) {
                    $cohortId = $programCohort->id;
                    $cohortName = $programCohort->name;
                    $application->update(['cohort_id' => $cohortId]);
                }
            }

            if (! $cohortName) {
                $cohortMonth = now()->month;
                $cohortName = now()->format('Y') . ' Cohort ' . ($cohortMonth <= 6 ? 'A' : 'B');
            }

            // Check if application has passport photo
            $photoDoc = $application->documents()->where('document_type', 'passport_photo')->first();
            $photoPath = $photoDoc?->file_path;

            // 2. Provision or update Official Student Profile
            $existingProfile = $existingProfile
                ?? StudentProfile::query()->where('user_id', $user->id)->first();

            if ($existingProfile) {
                $studentNumber = $existingProfile->student_number ?: $studentNumber;
                $existingProfile->update([
                    'application_id' => $application->id,
                    'first_name' => $application->first_name,
                    'last_name' => $application->last_name,
                    'email' => $institutionalEmail,
                    'personal_email' => $personalEmail,
                    'phone' => $application->phone,
                    'program_name' => $application->program_name ?? $existingProfile->program_name,
                    'photo_path' => $photoPath ?? $existingProfile->photo_path,
                    'cohort' => $cohortName ?? $existingProfile->cohort,
                    'cohort_id' => $cohortId ?? $existingProfile->cohort_id,
                    'status' => 'active',
                    'temporary_password' => $tempPassword,
                ]);
                $student = $existingProfile;
            } else {
                $student = StudentProfile::query()->create([
                    'student_number' => $studentNumber,
                    'application_id' => $application->id,
                    'user_id' => $user->id,
                    'first_name' => $application->first_name,
                    'last_name' => $application->last_name,
                    'email' => $institutionalEmail,
                    'personal_email' => $personalEmail,
                    'phone' => $application->phone,
                    'program_name' => $application->program_name,
                    'photo_path' => $photoPath,
                    'cohort' => $cohortName,
                    'cohort_id' => $cohortId,
                    'status' => 'active',
                    'temporary_password' => $tempPassword,
                ]);
            }

            // Provision real domain mailbox / email routing rule if configured
            $emailService->provisionDomainMailbox(
                $institutionalEmail,
                $tempPassword,
                $personalEmail,
                trim($application->first_name . ' ' . $application->last_name),
                'student',
                (int) $admittedBy->id
            );

            // 3. Auto-enroll student in all applied accelerated practical short courses
            $allProgramIds = collect();
            if ($application->applicationCourses()->exists()) {
                $allProgramIds = $application->applicationCourses()->whereNotNull('program_id')->pluck('program_id');
            }

            if ($allProgramIds->isEmpty() && is_array($application->selected_courses)) {
                $allProgramIds = collect($application->selected_courses)->pluck('id')->filter();
            }

            if ($allProgramIds->isEmpty() && $application->program_name) {
                $names = array_map('trim', explode(',', (string) $application->program_name));
                $allProgramIds = Program::query()->whereIn('name', $names)->pluck('id');
            }

            if ($allProgramIds->isEmpty() && $application->program_id) {
                $allProgramIds = collect([$application->program_id]);
            }

            $allCourses = collect();
            if ($allProgramIds->isNotEmpty()) {
                $allCourses = Course::query()
                    ->whereIn('program_id', $allProgramIds->all())
                    ->where('status', 'active')
                    ->get();
            }

            if ($allCourses->isEmpty() && $application->program_name) {
                $allCourses = Course::query()
                    ->where('title', 'like', '%' . $application->program_name . '%')
                    ->where('status', 'active')
                    ->get();
            }

            if ($allCourses->isEmpty()) {
                $firstCourse = Course::query()->where('status', 'active')->first();
                if ($firstCourse) {
                    $allCourses = collect([$firstCourse]);
                }
            }

            $currentTerm = AcademicTerm::query()->where('is_current', true)->first();

            foreach ($allCourses as $course) {
                $section = null;
                if ($currentTerm) {
                    $section = CourseSection::query()
                        ->where('course_id', $course->id)
                        ->where('academic_term_id', $currentTerm->id)
                        ->whereIn('status', ['scheduled', 'active'])
                        ->first();
                }

                CourseEnrollment::query()->firstOrCreate(
                    [
                        'course_id' => $course->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'course_section_id' => $section?->id,
                        'progress_percent' => 0,
                        'status' => 'enrolled',
                        'enrolled_at' => now(),
                    ]
                );
            }

            // 4. Provision Initial Tuition Ledger Entry (multi-course prorated)
            $appliedCount = max(1, $allProgramIds->unique()->count());
            $baseTuition = match (strtolower((string) $application->award_level)) {
                'diploma' => 650.00,
                'degree' => 850.00,
                'bootcamp' => 350.00,
                default => 450.00,
            };
            $tuitionAmount = $baseTuition * $appliedCount;

            $dueDate = now()->addDays(30)->toDateString();
            $finance = FinanceRecord::query()->updateOrCreate(
                ['application_id' => $application->id],
                [
                    'student_id' => $student->id,
                    'invoice_number' => 'INV-' . now()->format('Y') . '-' . str_pad((string) $application->id, 5, '0', STR_PAD_LEFT),
                    'currency' => 'USD',
                    'due_date' => $dueDate,
                    'total_amount' => $tuitionAmount,
                    'amount_paid' => 0.00,
                    'status' => ClearanceStatus::PendingInvoice->value,
                ]
            );

            // 4. Update Application Status to Approved
            $application->update([
                'status' => ApplicationStatus::Approved->value,
            ]);

            // 5. Update Workflow Case if exists
            $case = WorkflowCase::query()
                ->where('source_type', 'application')
                ->where('source_id', (string) $application->id)
                ->first();

            if ($case) {
                $case->update([
                    'status' => 'Approved',
                    'stage' => 'Approved / Denied',
                    'resolved_at' => now(),
                    'decision_reason' => 'Applicant admitted and enrolled by ' . $admittedBy->full_name,
                ]);
            }

            // 6. Record Immutable Audit Log
            AuditLog::record('applicant_admitted', 'student_profile', $studentNumber, [
                'application_reference' => $application->application_reference,
                'student_id' => $student->id,
                'invoice_number' => $finance->invoice_number,
                'admitted_by' => $admittedBy->email,
            ], $admittedBy->id);

            // 7. Fire Domain Event
            event(new ApplicantAdmitted(
                $application,
                $student,
                $finance
            ));

            return $student;
        });
    }
}
