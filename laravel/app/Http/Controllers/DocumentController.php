<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Admissions\RejectDocumentAction;
use App\Actions\Admissions\VerifyDocumentAction;
use App\Models\ApplicationDocument;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DocumentController extends Controller
{
    /**
     * Securely stream or download an application document.
     */
    public function show(Request $request, ApplicationDocument $document): Response
    {
        /** @var User $user */
        $user = $request->user();

        // Check authorization: staff with admissions.view or the applicant/student owner
        $isStaff = $user->can('admissions.view') || $user->hasRole('super_admin') || $user->hasRole('academy_director');
        $isOwner = strtolower($document->application?->email ?? '') === strtolower($user->email)
            || ($document->application?->studentProfile?->user_id === $user->id);

        if (! $isStaff && ! $isOwner) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to view this document.');
        }

        if (! Storage::disk($document->disk)->exists($document->file_path)) {
            abort(Response::HTTP_NOT_FOUND, 'The requested document file could not be found in storage.');
        }

        return Storage::disk($document->disk)->response(
            $document->file_path,
            $document->original_name,
            [
                'Content-Type' => $document->mime_type,
                'Cache-Control' => 'private, no-cache, must-revalidate',
            ]
        );
    }

    /**
     * Mark an applicant's document as verified.
     */
    public function verify(Request $request, ApplicationDocument $document, VerifyDocumentAction $action): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership'])) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized.'], 403);
            }
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized.');
        }

        try {
            $verified = $action->execute($document, $user);

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "{$verified->type_label} verified successfully.",
                    'status' => $verified->status,
                ]);
            }

            return back()->with('success', "{$verified->type_label} verified successfully.");
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }

            return back()->with('error', 'Failed to verify document: ' . $e->getMessage());
        }
    }

    /**
     * Mark an applicant's document as rejected and request re-upload.
     */
    public function reject(Request $request, ApplicationDocument $document, RejectDocumentAction $action): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership'])) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized.'], 403);
            }
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $rejected = $action->execute($document, $validated['reason'], $user);

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "{$rejected->type_label} marked rejected. Re-upload request dispatched.",
                    'status' => $rejected->status,
                ]);
            }

            return back()->with('success', "{$rejected->type_label} marked rejected. Notice sent to applicant.");
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }

            return back()->with('error', 'Failed to reject document: ' . $e->getMessage());
        }
    }
}
