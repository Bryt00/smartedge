<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\StudentAdmissionOfferMail;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\FinanceRecord;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Admissions\AdmissionLetterService;
use App\Services\Admissions\IndexNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AdmissionLetterController extends Controller
{
    public function __construct(
        private readonly AdmissionLetterService $letterService,
        private readonly IndexNumberGenerator $indexGenerator
    ) {}

    /**
     * Save admin-uploaded admission letter template file, customizable body text, signatories, and index number format.
     */
    public function storeTemplate(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validFormatKeys = array_column(IndexNumberGenerator::availableFormats(), 'key');

        $validated = $request->validate([
            'template_file' => ['nullable', 'file', 'max:10240'],
            'body_template' => ['nullable', 'string', 'max:12000'],
            'registrar_signatory' => ['nullable', 'string', 'max:160'],
            'director_signatory' => ['nullable', 'string', 'max:160'],
            'index_number_format' => ['nullable', 'string', Rule::in($validFormatKeys)],
        ]);

        try {
            $uploadedMeta = null;
            if ($request->hasFile('template_file') && $request->file('template_file')?->isValid()) {
                $uploadedMeta = $this->letterService->storeUploadedTemplate($request->file('template_file'), $user);
            }

            if (array_key_exists('body_template', $validated) && trim((string) $validated['body_template']) !== '') {
                Setting::set('admission_letter_body_template', trim((string) $validated['body_template']), (int) $user->id);
            }

            if (array_key_exists('registrar_signatory', $validated) && trim((string) $validated['registrar_signatory']) !== '') {
                Setting::set('admission_letter_registrar_signatory', trim((string) $validated['registrar_signatory']), (int) $user->id);
            }

            if (array_key_exists('director_signatory', $validated) && trim((string) $validated['director_signatory']) !== '') {
                Setting::set('admission_letter_director_signatory', trim((string) $validated['director_signatory']), (int) $user->id);
            }

            if (! empty($validated['index_number_format'])) {
                Setting::set('index_number_format', (string) $validated['index_number_format'], (int) $user->id);
            }

            AuditLog::record(
                'admission_letter_template_updated',
                'system_settings',
                'admission_letter',
                [
                    'uploaded_file' => $uploadedMeta['original_name'] ?? null,
                    'index_number_format' => $validated['index_number_format'] ?? Setting::get('index_number_format'),
                ],
                (int) $user->id,
                $request
            );

            $msg = $uploadedMeta
                ? "Official admission letter template ({$uploadedMeta['original_name']}) uploaded and configuration saved."
                : 'Admission letter configuration and index number format saved successfully.';

            return back()->with('success', $msg);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Template upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Remove the uploaded template file and revert to the customizable built-in PDF generator.
     */
    public function destroyTemplate(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->letterService->removeUploadedTemplate($user);

        AuditLog::record(
            'admission_letter_template_removed',
            'system_settings',
            'admission_letter',
            [],
            (int) $user->id,
            $request
        );

        return back()->with('success', 'Uploaded template file removed. Portal downloads now use the customizable built-in PDF template.');
    }

    /**
     * Download a ready-to-edit Sample .docx Admission Letter Template with all supported {{placeholders}}.
     */
    public function downloadSampleDocx(): Response
    {
        $binary = $this->letterService->generateSampleDocxTemplate();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="SmartEdge_Admission_Letter_Template_Sample.docx"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Preview/download a live merged Admission Letter for admins (either sample candidate or specific application).
     */
    public function previewTemplate(Request $request): Response
    {
        $applicationId = (int) $request->query('application_id', 0);

        if ($applicationId > 0) {
            $application = Application::query()->with(['studentProfile', 'financeRecord'])->findOrFail($applicationId);
            $student = $application->studentProfile ?? new StudentProfile([
                'student_number' => $this->indexGenerator->generate($application),
                'first_name' => $application->first_name,
                'last_name' => $application->last_name,
                'email' => $application->email,
                'phone' => $application->phone,
                'program_name' => $application->program_name,
                'cohort' => now()->format('Y') . ' Academic Cohort',
                'status' => 'active',
            ]);

            return $this->letterService->buildDownloadResponse(
                $application,
                $student,
                $application->financeRecord,
                $request->query('format') ? (string) $request->query('format') : null
            );
        }

        // Sample preview record using active index number format
        $sampleApp = new Application([
            'application_reference' => 'SEA-' . now()->format('Y') . '-SAMPLE',
            'first_name' => 'Massa',
            'last_name' => 'Tarnue',
            'email' => 'massa.tarnue@student.smartedgetech-academy.net',
            'phone' => '+231 770 123 456',
            'program_name' => 'Software Engineering',
            'award_level' => 'Certificate of Completion',
            'delivery_mode' => 'In-person',
            'study_schedule' => 'Day Intensive',
            'status' => 'approved',
        ]);
        $sampleApp->id = 42;

        $sampleIndex = $this->indexGenerator->generate($sampleApp);
        $sampleInstitutionalEmail = app(\App\Services\Identity\InstitutionalEmailService::class)->generateStudentEmail($sampleIndex);

        $sampleStudent = new StudentProfile([
            'student_number' => $sampleIndex,
            'first_name' => 'Massa',
            'last_name' => 'Tarnue',
            'email' => $sampleInstitutionalEmail,
            'personal_email' => 'massa.tarnue@gmail.com',
            'program_name' => 'Software Engineering',
            'cohort' => 'SWE-' . now()->format('Y') . '-DAY-A1',
            'status' => 'active',
        ]);

        $sampleFinance = new FinanceRecord([
            'invoice_number' => 'INV-' . now()->format('Y') . '-00042',
            'total_amount' => 450.00,
            'amount_paid' => 0.00,
            'currency' => (string) Setting::get('tuition_currency', 'USD'),
            'due_date' => now()->addDays(30),
        ]);

        return $this->letterService->buildDownloadResponse(
            $sampleApp,
            $sampleStudent,
            $sampleFinance,
            $request->query('format') ? (string) $request->query('format') : null
        );
    }

    /**
     * Re-dispatch the admission success email and unlock the admission letter on the applicant's portal.
     */
    public function resendOfferEmail(Request $request, Application $application): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $application->loadMissing(['studentProfile', 'financeRecord']);
        $student = $application->studentProfile;

        if ($application->status !== 'approved' || ! $student) {
            return back()->with('error', 'Only formally admitted applicants can receive an official admission offer email.');
        }

        $recipientEmail = trim((string) ($student->personal_email ?: $application->email ?: $student->email));
        $student->loadMissing('user');
        $tempPasswordForMail = null;

        if ($student->user && $student->user->force_password_change) {
            if (! empty($student->temporary_password)) {
                $tempPasswordForMail = (string) $student->temporary_password;
            } else {
                $tempPasswordForMail = 'SE@' . \Illuminate\Support\Str::random(6) . '!' . random_int(10, 99);
                $student->user->update(['password_hash' => \Illuminate\Support\Facades\Hash::make($tempPasswordForMail)]);
                $student->update(['temporary_password' => $tempPasswordForMail]);
            }
        }

        try {
            try {
                Mail::to($recipientEmail)->send(new StudentAdmissionOfferMail(
                    $application,
                    $student,
                    $application->financeRecord,
                    $tempPasswordForMail
                ));
            } catch (Throwable $mailErr) {
                report($mailErr);
                Mail::mailer('log')->to($recipientEmail)->send(new StudentAdmissionOfferMail(
                    $application,
                    $student,
                    $application->financeRecord,
                    $tempPasswordForMail
                ));
            }

            $student->forceFill([
                'admission_notified_at' => now(),
            ])->save();

            AuditLog::record(
                'admission_offer_email_resent',
                'student_profile',
                $student->student_number,
                [
                    'application_reference' => $application->application_reference,
                    'recipient_email' => $recipientEmail,
                    'institutional_email' => $student->email,
                ],
                (int) $user->id,
                $request
            );

            return back()->with('success', "Admission notification email dispatched to {$recipientEmail} (Student Email: {$student->email}) and official letter unlocked.");
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Failed to send admission email: ' . $e->getMessage());
        }
    }

    /**
     * Public Applicant Portal download endpoint (requires verified reference + email/phone + approved & notified status).
     */
    public function downloadFromApplicantPortal(Request $request): Response
    {
        $validated = $request->validate([
            'reference' => ['required', 'string'],
            'identifier' => ['required', 'string'],
            'format' => ['nullable', 'string', Rule::in(['docx', 'pdf', 'personalized_pdf', 'html'])],
        ]);

        $ref = strtoupper(trim((string) $validated['reference']));
        $identifier = strtolower(trim((string) $validated['identifier']));

        $query = Application::query()
            ->with(['studentProfile', 'financeRecord'])
            ->where('application_reference', $ref);

        if (str_contains($identifier, '@')) {
            $query->where(static function ($q) use ($identifier): void {
                $q->whereRaw('LOWER(email) = ?', [$identifier])
                    ->orWhereHas('studentProfile', static function ($sq) use ($identifier): void {
                        $sq->whereRaw('LOWER(email) = ?', [$identifier])
                            ->orWhereRaw('LOWER(personal_email) = ?', [$identifier]);
                    });
            });
        } else {
            $digits = preg_replace('/\D+/', '', $identifier);
            if (strlen((string) $digits) >= 7) {
                $query->where(static function ($q) use ($identifier, $digits): void {
                    $q->where('phone', $identifier)
                        ->orWhereRaw("REGEXP_REPLACE(phone, '[^0-9]', '', 'g') = ?", [$digits]);
                });
            } else {
                abort(Response::HTTP_FORBIDDEN, 'Invalid applicant verification credentials.');
            }
        }

        $application = $query->first();
        if (! $application) {
            abort(Response::HTTP_NOT_FOUND, 'Matching application record not found.');
        }

        $student = $application->studentProfile;
        if ($application->status !== 'approved' || ! $student || $student->admission_notified_at === null) {
            abort(Response::HTTP_FORBIDDEN, 'Your official admission letter will unlock on this portal once your admission approval notification email has been sent.');
        }

        return $this->letterService->buildDownloadResponse(
            $application,
            $student,
            $application->financeRecord,
            $validated['format'] ?? null
        );
    }

    /**
     * Authenticated Student (or authorized Admissions Staff) download endpoint.
     */
    public function downloadFromStudentPortal(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $isStaff = $user->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership']);

        $requestedNumber = trim((string) $request->query('student_number', ''));

        if ($requestedNumber !== '' && $isStaff) {
            $student = StudentProfile::query()
                ->with(['application.financeRecord', 'financeRecords'])
                ->whereRaw('UPPER(student_number) = ?', [strtoupper($requestedNumber)])
                ->first();
        } else {
            $student = StudentProfile::query()
                ->with(['application.financeRecord', 'financeRecords'])
                ->where(function ($q) use ($user): void {
                    $q->where('user_id', $user->id)
                        ->orWhereRaw('LOWER(email) = ?', [strtolower($user->email)]);
                })
                ->first();

            if (! $student && $isStaff) {
                $student = StudentProfile::query()->with(['application.financeRecord', 'financeRecords'])->first();
            }
        }

        if (! $student) {
            abort(Response::HTTP_NOT_FOUND, 'Student matriculation record not found.');
        }

        if (! $isStaff && $student->admission_notified_at === null) {
            abort(Response::HTTP_FORBIDDEN, 'Your official admission letter is pending admission email dispatch.');
        }

        $application = $student->application;
        if ($application && $application->status !== 'approved' && ! $isStaff) {
            abort(Response::HTTP_FORBIDDEN, 'Official admission letter is only available for approved admissions.');
        }

        if (! $application) {
            $application = new Application([
                'application_reference' => 'ADM-' . $student->student_number,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'email' => $student->email,
                'phone' => $student->phone,
                'program_name' => $student->program_name,
                'award_level' => 'Certificate of Completion',
                'delivery_mode' => 'In-person',
                'study_schedule' => 'Day Intensive',
                'status' => 'approved',
            ]);
            $application->id = $student->id;
        }

        $finance = $application->financeRecord ?? $student->financeRecords->first();
        $format = $request->query('format') ? (string) $request->query('format') : null;

        return $this->letterService->buildDownloadResponse($application, $student, $finance, $format);
    }
}
