<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Student\CompleteOnboardingAction;
use App\Actions\Student\SubmitHelpdeskTicketAction;
use App\Http\Requests\Student\CompleteOnboardingRequest;
use App\Http\Requests\Student\SubmitSupportTicketRequest;
use App\Models\AuditLog;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\WorkflowCase;
use App\Models\WorkflowCaseNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class StudentWorkspaceController extends Controller
{
    public function __construct(
        private readonly CompleteOnboardingAction $onboardingAction,
        private readonly SubmitHelpdeskTicketAction $ticketAction
    ) {}

    /**
     * Complete student onboarding and Code of Conduct acceptance.
     */
    public function completeOnboarding(CompleteOnboardingRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->onboardingAction->execute($user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Academic Honor Code and Code of Conduct agreement recorded successfully.',
            ]);
        }

        return back()->with('onboarding_success', 'Academic Honor Code and Code of Conduct agreement recorded. Welcome to the SmartEdge academic community!');
    }

    /**
     * Submit an official inquiry or service request ticket from the student workspace.
     */
    public function submitTicket(SubmitSupportTicketRequest $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $ticket = $this->ticketAction->execute($user, $request->validated());

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Support inquiry submitted. Ticket ID: ' . $ticket->case_id,
                    'caseId' => $ticket->case_id,
                ]);
            }

            return back()->with('ticket_success', "Support inquiry submitted. Tracking Reference: {$ticket->case_id}");
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }

            return back()->withErrors(['department' => $e->getMessage()]);
        }
    }

    /**
     * Retrieve a support ticket conversation thread including all public staff notes.
     */
    public function getTicketThread(Request $request, string $caseId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $case = WorkflowCase::query()
            ->with(['department', 'notes'])
            ->where('case_id', $caseId)
            ->first();

        if (! $case) {
            return response()->json(['ok' => false, 'error' => 'Support ticket not found.'], Response::HTTP_NOT_FOUND);
        }

        $student = StudentProfile::query()->forUser($user)->first();
        $isStaff = $user->hasAnyRole(['super_admin', 'academy_director', 'department_lead', 'department_officer']);
        $isOwner = false;

        if ($student && (string) $case->source_id === (string) $student->id) {
            $isOwner = true;
        } elseif (strtolower((string) $case->contact_email) === strtolower((string) $user->email)) {
            $isOwner = true;
        } elseif ($case->source_type === 'user' && (string) $case->source_id === (string) $user->id) {
            $isOwner = true;
        }

        if (! $isOwner && ! $isStaff) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized to view this ticket.'], Response::HTTP_FORBIDDEN);
        }

        $notes = $case->notes()
            ->where('is_internal', false)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(static fn (WorkflowCaseNote $n): array => [
                'id' => $n->id,
                'author' => $n->author_name,
                'is_student' => ($n->author_user_id === $user->id) || str_contains(strtolower($n->author_name), '(student)'),
                'note' => $n->note,
                'created_at' => $n->created_at?->format('M d, Y H:i') ?? '',
            ]);

        return response()->json([
            'ok' => true,
            'ticket' => [
                'caseId' => $case->case_id,
                'title' => $case->title,
                'department' => $case->department?->name ?? 'General Services',
                'status' => $case->status,
                'stage' => $case->stage,
                'priority' => $case->priority,
                'description' => $case->description,
                'created_at' => $case->created_at?->format('M d, Y H:i') ?? '',
                'notes' => $notes,
            ],
        ]);
    }

    /**
     * Post a follow-up reply to an active support ticket.
     */
    public function replyTicket(Request $request, string $caseId): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $case = WorkflowCase::query()
            ->with('department')
            ->where('case_id', $caseId)
            ->first();

        if (! $case) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Support ticket not found.'], Response::HTTP_NOT_FOUND);
            }
            return back()->withErrors(['message' => 'Support ticket not found.']);
        }

        $student = StudentProfile::query()->forUser($user)->first();
        $isStaff = $user->hasAnyRole(['super_admin', 'academy_director', 'department_lead', 'department_officer']);
        $isOwner = false;

        if ($student && (string) $case->source_id === (string) $student->id) {
            $isOwner = true;
        } elseif (strtolower((string) $case->contact_email) === strtolower((string) $user->email)) {
            $isOwner = true;
        } elseif ($case->source_type === 'user' && (string) $case->source_id === (string) $user->id) {
            $isOwner = true;
        }

        if (! $isOwner && ! $isStaff) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized to reply to this ticket.'], Response::HTTP_FORBIDDEN);
            }
            return back()->withErrors(['message' => 'Unauthorized to reply to this ticket.']);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:3000'],
        ]);

        $authorName = $student?->full_name ?? $user->full_name;
        $note = WorkflowCaseNote::query()->create([
            'case_id' => $case->case_id,
            'author_user_id' => $user->id,
            'author_name' => $authorName . ' (Student)',
            'note' => trim($validated['message']),
            'is_internal' => false,
            'created_at' => now(),
        ]);

        if (in_array(strtolower($case->status), ['resolved', 'closed', 'completed'], true)) {
            $case->status = 'In Progress';
            $case->save();
        }

        AuditLog::record(
            'student_ticket_reply',
            'workflow_case',
            $case->case_id,
            [
                'note_id' => $note->id,
                'author' => $authorName,
                'preview' => strlen($validated['message']) > 80 ? (substr($validated['message'], 0, 77) . '...') : $validated['message'],
            ],
            $user->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Reply posted successfully.',
                'note' => [
                    'id' => $note->id,
                    'author' => $note->author_name,
                    'is_student' => true,
                    'note' => $note->note,
                    'created_at' => $note->created_at?->format('M d, Y H:i') ?? now()->format('M d, Y H:i'),
                ],
            ]);
        }

        return back()->with('ticket_success', "Reply posted to Ticket #{$case->case_id}.");
    }
}
