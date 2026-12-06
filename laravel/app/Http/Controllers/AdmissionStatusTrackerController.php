<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Admissions\ReuploadDocumentAction;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Services\Admissions\AdmissionLetterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class AdmissionStatusTrackerController extends Controller
{
    public function show(Request $request): InertiaResponse
    {
        $reference = trim((string) $request->query('reference', $request->query('ref', '')));
        $identifier = strtolower(trim((string) $request->query('identifier', $request->query('email', ''))));

        $application = null;
        $searched = false;
        $error = null;

        if ($reference !== '' && $identifier !== '') {
            $searched = true;
            $query = Application::query()
                ->with(['studentProfile', 'financeRecord', 'program', 'documents'])
                ->where('application_reference', strtoupper($reference));

            $this->applyIdentifierScope($query, $identifier);
            $application = $query->first();

            if (! $application) {
                $error = 'No matching application found with those credentials. Please check your reference number and email.';
            }
        }

        $applicationPayload = null;
        if ($application) {
            $student = $application->studentProfile;
            $finance = $application->financeRecord;
            $isNotified = $application->status === 'approved' && $student && $student->admission_notified_at !== null;
            $letterPreview = null;
            $downloadBase = null;

            if ($isNotified) {
                $letterPreview = app(AdmissionLetterService::class)->buildPortalLetterPreview($application, $student, $finance);
                $downloadBase = '/admissions/status/letter/download?reference='
                    . urlencode($application->application_reference)
                    . '&identifier=' . urlencode($identifier ?: $application->email);
            }

            $applicationPayload = [
                'id' => $application->id,
                'application_reference' => $application->application_reference,
                'first_name' => $application->first_name,
                'last_name' => $application->last_name,
                'email' => $application->email,
                'phone' => $application->phone,
                'program_name' => $application->program_name,
                'applied_courses_list' => $application->applied_courses_list,
                'selected_courses' => $application->selected_courses,
                'award_level' => $application->award_level ?: 'Certificate',
                'delivery_mode' => $application->delivery_mode,
                'study_schedule' => $application->study_schedule,
                'status' => $application->status,
                'rejection_reason' => $application->rejection_reason,
                'submitted_at' => $application->submitted_at?->format('Y-m-d H:i') ?? '',
                'documents' => $application->documents->map(static fn (ApplicationDocument $d): array => [
                    'id' => $d->id,
                    'document_type' => $d->document_type,
                    'original_name' => $d->original_name,
                    'status' => $d->status,
                    'rejection_reason' => $d->rejection_reason,
                    'uploaded_at' => $d->created_at?->format('M d, Y'),
                    'file_size' => $d->file_size,
                ])->all(),
                'student_profile' => $student ? [
                    'id' => $student->id,
                    'student_number' => $student->student_number,
                    'institutional_email' => $student->email,
                    'personal_email' => $student->personal_email ?: $application->email,
                    'cohort' => $student->cohort,
                    'matriculation_date' => $student->created_at?->format('M d, Y'),
                    'created_at' => $student->created_at?->format('M d, Y'),
                    'admission_notified' => $isNotified,
                    'admission_notified_at' => $student->admission_notified_at?->format('M d, Y H:i'),
                ] : null,
                'admission_letter' => $letterPreview ? array_merge($letterPreview, [
                    'downloadUrl' => $downloadBase,
                    'pdfDownloadUrl' => $downloadBase . '&format=pdf',
                ]) : null,
                'finance_record' => $finance ? [
                    'id' => $finance->id,
                    'invoice_number' => $finance->invoice_number,
                    'total_amount' => (float) $finance->total_amount,
                    'amount_paid' => (float) $finance->amount_paid,
                    'status' => $finance->status,
                    'currency' => $finance->currency,
                    'due_date' => $finance->due_date?->format('Y-m-d'),
                ] : null,
            ];
        }

        return Inertia::render('Public/AdmissionsStatus', [
            'reference' => $reference,
            'identifier' => $identifier,
            'application' => $applicationPayload,
            'searched' => $searched,
            'error' => $error,
            'guidanceHeader' => $application?->status === 'denied' ? 'Application Not Selected for Current Intake' : null,
            'title' => 'Admissions Clearance & Status Tracker | SmartEdge Tech Academy',
        ]);
    }

    public function checkApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string'],
            'identifier' => ['required', 'string'],
        ]);

        $ref = strtoupper(trim($validated['reference']));
        $id = strtolower(trim($validated['identifier']));

        $query = Application::query()
            ->with(['studentProfile', 'financeRecord', 'program', 'documents'])
            ->where('application_reference', $ref);

        $this->applyIdentifierScope($query, $id);
        $application = $query->first();

        if (! $application) {
            return response()->json([
                'ok' => false,
                'error' => 'No application record found matching reference ' . $ref,
            ], 404);
        }

        $student = $application->studentProfile;
        $finance = $application->financeRecord;

        return response()->json([
            'ok' => true,
            'data' => [
                'reference' => $application->application_reference,
                'fullName' => $application->first_name . ' ' . $application->last_name,
                'program' => $application->program_name,
                'awardLevel' => $application->award_level ?: 'Certificate',
                'deliveryMode' => $application->delivery_mode,
                'status' => $application->status,
                'submittedAt' => $application->submitted_at?->format('Y-m-d H:i') ?? '',
                'studentNumber' => $student?->student_number,
                'cohort' => $student?->cohort ?? (now()->format('Y') . ' Cohort A'),
                'isAdmitted' => $application->status === 'approved',
                'invoiceNumber' => $finance?->invoice_number,
                'tuitionAmount' => (float) ($finance?->total_amount ?? 0),
                'currency' => $finance?->currency ?? 'USD',
                'dueDate' => $finance?->due_date?->format('Y-m-d'),
                'portalUrl' => url('/login?portal=student'),
                'documents' => $application->documents->map(fn (ApplicationDocument $d) => [
                    'id' => $d->id,
                    'type' => $d->document_type,
                    'label' => $d->type_label,
                    'status' => $d->status,
                    'rejection_reason' => $d->rejection_reason,
                ]),
            ],
        ]);
    }

    /**
     * Applicant self-service document replacement upload.
     */
    public function reupload(Request $request, ReuploadDocumentAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string'],
            'identifier' => ['required', 'string'],
            'document_id' => ['required', 'integer'],
            'replacement_file' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        $ref = strtoupper(trim($validated['reference']));
        $id = strtolower(trim($validated['identifier']));

        $query = Application::query()->where('application_reference', $ref);
        $this->applyIdentifierScope($query, $id);
        $application = $query->first();

        if (! $application) {
            return back()->with('error', 'Authentication failed. Please verify your reference and email address.');
        }

        $document = ApplicationDocument::query()
            ->where('id', $validated['document_id'])
            ->where('application_id', $application->id)
            ->first();

        if (! $document) {
            return back()->with('error', 'Document record not found for this application.');
        }

        if ($document->document_type === 'passport_photo') {
            $ext = strtolower($request->file('replacement_file')->getClientOriginalExtension());
            $mime = (string) $request->file('replacement_file')->getMimeType();
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ! str_starts_with($mime, 'image/')) {
                return back()->with('error', 'Passport photo replacements must be an image file (JPG, JPEG, PNG, or WEBP).');
            }
        }

        try {
            $action->execute($document, $request->file('replacement_file'));

            return redirect()->to(url('/admissions/status') . '?reference=' . urlencode($ref) . '&identifier=' . urlencode($id))
                ->with('reupload_success', "Replacement {$document->type_label} uploaded successfully. Your file is now pending admissions verification.");
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Scope application lookup by email (exact case-insensitive match) or phone (normalized digits match, min 7 digits).
     */
    private function applyIdentifierScope($query, string $identifier): void
    {
        $identifier = trim($identifier);
        if (str_contains($identifier, '@')) {
            $lower = strtolower($identifier);
            $query->where(static function ($q) use ($lower): void {
                $q->whereRaw('LOWER(email) = ?', [$lower])
                    ->orWhereHas('studentProfile', static function ($sq) use ($lower): void {
                        $sq->whereRaw('LOWER(email) = ?', [$lower])
                            ->orWhereRaw('LOWER(personal_email) = ?', [$lower]);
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
                $query->whereRaw('1 = 0');
            }
        }
    }
}
