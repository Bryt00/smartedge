<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Admissions\DenyApplicantAction;
use App\Actions\Admissions\UpdateDossierNotesAction;
use App\Models\Application;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class AdmissionsController extends Controller
{
    /**
     * Get admissions applications list with status, program, and enrollment status.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('viewAny', Application::class)) {
            throw new AccessDeniedHttpException('You are not authorized to view admissions applications.');
        }

        $query = Application::query()
            ->with(['studentProfile.user', 'financeRecord', 'workflowCase'])
            ->orderByDesc('submitted_at');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($program = $request->query('program')) {
            $query->where('program_name', $program);
        }

        if ($search = $request->query('search')) {
            $s = '%' . strtolower(trim((string) $search)) . '%';
            $query->where(static function ($q) use ($s): void {
                $q->whereRaw('LOWER(first_name) LIKE ?', [$s])
                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$s])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$s])
                    ->orWhereRaw('LOWER(application_reference) LIKE ?', [$s]);
            });
        }

        $applications = $query->paginate(25);

        return response()->json([
            'ok' => true,
            'data' => $applications,
        ]);
    }

    /**
     * View detailed application record.
     */
    public function show(Request $request, string $reference): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $application = Application::query()
            ->with(['studentProfile.user', 'financeRecord', 'workflowCase.history'])
            ->where('application_reference', $reference)
            ->first();

        if (! $application) {
            throw new NotFoundHttpException('Application not found.');
        }

        if (! $user->can('view', $application)) {
            throw new AccessDeniedHttpException('You are not authorized to view this application.');
        }

        return response()->json([
            'ok' => true,
            'application' => $application,
        ]);
    }

    /**
     * One-click admit & enroll applicant as an active student.
     */
    public function admit(Request $request, string $reference): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $application = Application::query()
            ->with(['studentProfile', 'financeRecord'])
            ->where('application_reference', $reference)
            ->first();

        if (! $application) {
            return response()->json(['ok' => false, 'error' => 'Application not found.'], 404);
        }

        if (! $user->can('admit', $application)) {
            return response()->json(['ok' => false, 'error' => 'Your account is not authorized to admit applicants.'], 403);
        }

        try {
            $student = $application->enrollAsStudent($user);
            $application->load(['studentProfile.user', 'financeRecord']);

            $finance = $application->financeRecord;

            return response()->json([
                'ok' => true,
                'message' => "Applicant {$student->full_name} has been successfully admitted and enrolled.",
                'enrollment' => [
                    'studentNumber' => $student->student_number,
                    'fullName' => $student->full_name,
                    'email' => $student->email,
                    'temporaryPassword' => $student->temporary_password,
                    'program' => $student->program_name,
                    'awardLevel' => $application->award_level ?: 'Certificate',
                    'deliveryMode' => $application->delivery_mode,
                    'invoiceNumber' => $finance?->invoice_number,
                    'totalAmount' => (float) ($finance?->total_amount ?? 0),
                    'currency' => $finance?->currency ?? 'USD',
                    'dueDate' => $finance?->due_date?->format('Y-m-d'),
                    'status' => $student->status,
                ],
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'error' => 'Enrollment failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Retrieve credentials slip details for an enrolled student.
     */
    public function credentials(Request $request, string $studentNumber): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('viewAny', Application::class)) {
            throw new AccessDeniedHttpException('You are not authorized to view student credentials.');
        }

        $student = StudentProfile::query()
            ->with(['user', 'application', 'financeRecords'])
            ->where('student_number', $studentNumber)
            ->first();

        if (! $student) {
            return response()->json(['ok' => false, 'error' => 'Student record not found.'], 404);
        }

        $primaryInvoice = $student->financeRecords->first();

        return response()->json([
            'ok' => true,
            'student' => [
                'studentNumber' => $student->student_number,
                'fullName' => $student->full_name,
                'email' => $student->email,
                'temporaryPassword' => $student->temporary_password,
                'program' => $student->program_name,
                'status' => $student->status,
                'invoiceNumber' => $primaryInvoice?->invoice_number,
                'totalAmount' => (float) ($primaryInvoice?->total_amount ?? 0),
                'amountPaid' => (float) ($primaryInvoice?->amount_paid ?? 0),
                'balance' => $primaryInvoice?->balance ?? 0,
                'currency' => $primaryInvoice?->currency ?? 'USD',
            ],
        ]);
    }

    /**
     * Formally deny an admissions application by reference.
     */
    public function deny(Request $request, string $reference, DenyApplicantAction $denyAction): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $application = Application::query()
            ->where('application_reference', $reference)
            ->first();

        if (! $application) {
            return response()->json(['ok' => false, 'error' => 'Application not found.'], 404);
        }

        if (! $user->can('deny', $application)) {
            return response()->json(['ok' => false, 'error' => 'Your account is not authorized to deny applicants.'], 403);
        }

        $reason = (string) $request->input('reason', '');
        try {
            $deniedApp = $denyAction->execute($application, $reason, $user);

            return response()->json([
                'ok' => true,
                'message' => "Application {$deniedApp->application_reference} has been formally denied.",
                'application' => [
                    'reference' => $deniedApp->application_reference,
                    'status' => $deniedApp->status,
                    'rejection_reason' => $deniedApp->rejection_reason,
                ],
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'error' => 'Denial failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * One-click admit & enroll applicant as an active student via model binding.
     */
    public function admitDirect(Request $request, Application $application): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('admit', $application)) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Your account is not authorized to admit applicants.'], 403);
            }
            return back()->with('error', 'Your account is not authorized to admit applicants.');
        }

        try {
            $student = $application->enrollAsStudent($user);
            $application->load(['studentProfile.user', 'financeRecord']);

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Applicant {$student->full_name} has been successfully admitted and enrolled.",
                    'student_number' => $student->student_number,
                ]);
            }

            return back()->with('success', "Applicant {$student->full_name} has been successfully admitted! Matriculation Student ID: {$student->student_number}.");
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }

            return back()->with('error', 'Admission failed: ' . $e->getMessage());
        }
    }

    /**
     * Formally deny an admissions application by model binding (web & API).
     */
    public function denyDirect(Request $request, Application $application, DenyApplicantAction $denyAction): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('deny', $application)) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized.'], 403);
            }
            return back()->with('error', 'Your account is not authorized to deny applications.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $denyAction->execute($application, $validated['reason'], $user);

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Application {$application->application_reference} denied successfully.",
                ]);
            }

            return back()->with('success', "Application {$application->application_reference} ({$application->first_name} {$application->last_name}) has been formally denied.");
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }

            return back()->with('error', 'Failed to deny application: ' . $e->getMessage());
        }
    }

    /**
     * Update internal admissions evaluation and dossier review notes on an application.
     */
    public function updateNotes(Request $request, Application $application, UpdateDossierNotesAction $updateNotesAction): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('update', $application)) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized.'], 403);
            }
            return back()->with('error', 'Your account is not authorized to update application notes.');
        }

        $validated = $request->validate([
            'admission_notes' => ['nullable', 'string', 'max:3000'],
        ]);

        try {
            $updateNotesAction->execute($application, (string) ($validated['admission_notes'] ?? ''), $user);

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Dossier notes updated successfully.',
                ]);
            }

            return back()->with('success', "Internal dossier evaluation notes saved for {$application->application_reference}.");
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }

            return back()->with('error', 'Failed to update notes: ' . $e->getMessage());
        }
    }
}
