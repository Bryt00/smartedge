<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ApplicationSubmissionRequest;
use App\Http\Requests\ContactSubmissionRequest;
use App\Models\Application;
use App\Models\ContactRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use RuntimeException;
use Throwable;

class IntakeController extends Controller
{
    public function submitApplication(ApplicationSubmissionRequest $request): JsonResponse|RedirectResponse
    {
        return $this->storeApplication($request);
    }

    public function storeApplication(ApplicationSubmissionRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['website'])) {
            return response()->json(['ok' => true, 'reference' => '']);
        }

        $ip = (string) ($request->ip() ?? 'unknown');

        try {
            $recentCount = Application::query()
                ->where('ip_address', $ip)
                ->where('submitted_at', '>=', now()->subHour())
                ->count();

            if ($recentCount >= 3) {
                return $this->intakeError(
                    $request,
                    'Too many applications were submitted from this connection. Contact Admissions for help.',
                    429
                );
            }

            $uploadedFiles = [
                'transcript_file' => $request->file('transcript_file'),
                'id_document_file' => $request->file('id_document_file'),
                'passport_photo_file' => $request->file('passport_photo_file'),
            ];

            $application = Application::submitWithCase($validated, $ip, $uploadedFiles);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => true,
                    'reference' => $application->application_reference,
                    'message' => 'Your application has been received securely.',
                ]);
            }

            return back()
                ->with('application_success', 'Thank you! Your admissions application has been received securely.')
                ->with('application_reference', $application->application_reference);
        } catch (RuntimeException $e) {
            return $this->intakeError($request, $e->getMessage(), 422);
        } catch (Throwable $e) {
            report($e);

            return $this->intakeError(
                $request,
                'The application service is temporarily unavailable. Contact applications@smartedgetech-academy.net.',
                500
            );
        }
    }

    public function submitContact(ContactSubmissionRequest $request): JsonResponse|RedirectResponse
    {
        return $this->storeContact($request);
    }

    public function storeContact(ContactSubmissionRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['website'])) {
            return response()->json(['ok' => true, 'reference' => '']);
        }

        $ip = (string) ($request->ip() ?? 'unknown');

        try {
            $recentCount = ContactRequest::query()
                ->where('ip_address', $ip)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($recentCount >= 5) {
                return $this->intakeError(
                    $request,
                    'Too many messages submitted from this connection. Please reach out via phone or email directly.',
                    429
                );
            }

            $contact = ContactRequest::submitWithCase($validated, $ip);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => true,
                    'reference' => $contact->request_reference,
                    'message' => 'Thank you. Admissions & Support will follow up promptly.',
                ]);
            }

            return back()
                ->with('contact_success', 'Thank you. Admissions & Support will follow up promptly.')
                ->with('contact_reference', $contact->request_reference);
        } catch (RuntimeException $e) {
            return $this->intakeError($request, $e->getMessage(), 422);
        } catch (Throwable $e) {
            report($e);

            return $this->intakeError(
                $request,
                'The contact service is temporarily unavailable. Reach us at info@smartedgetech-academy.net.',
                500
            );
        }
    }

    private function intakeError(ApplicationSubmissionRequest|ContactSubmissionRequest $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'ok' => false,
                'error' => $message,
            ], $status);
        }

        return back()
            ->withInput($request->input())
            ->withErrors(['intake_error' => $message]);
    }
}
