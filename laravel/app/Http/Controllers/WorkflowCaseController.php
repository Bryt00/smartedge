<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Workflow\AddCaseNoteAction;
use App\Actions\Workflow\AssignCaseStaffAction;
use App\Http\Requests\CaseActionRequest;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\StaffProfile;
use App\Models\User;
use App\Models\WorkflowCase;
use App\Models\WorkflowCaseNote;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Throwable;

class WorkflowCaseController extends Controller
{
    /**
     * Log a new workflow case or internal support ticket directly inside a department portal.
     */
    public function store(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('act', WorkflowCase::class)) {
            abort(403, 'Your account is not authorized to log department cases.');
        }

        $validated = $request->validate([
            'department_id' => ['required', 'string', 'exists:departments,id'],
            'title' => ['required', 'string', 'min:4', 'max:200'],
            'requester_type' => ['required', 'string', 'in:Student,Staff,Applicant,Partner,Campus Ops'],
            'priority' => ['required', 'string', 'in:Low,Normal,High,Urgent'],
            'assigned_staff_id' => ['nullable', 'string', 'exists:staff_profiles,staff_id'],
            'initial_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $department = Department::query()->findOrFail($validated['department_id']);
        $canViewAll = $actor->can('viewAll', Department::class);
        if (! $canViewAll && $actor->primaryDepartmentSlug() !== $department->slug) {
            abort(403, 'You may only log cases inside your assigned department.');
        }

        $staff = ! empty($validated['assigned_staff_id'])
            ? StaffProfile::query()->where('staff_id', $validated['assigned_staff_id'])->first()
            : null;

        $caseId = 'CAS-' . now()->format('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $case = WorkflowCase::query()->create([
            'case_id' => $caseId,
            'department_id' => $department->id,
            'title' => trim($validated['title']),
            'requester_type' => $validated['requester_type'],
            'status' => $staff ? 'Under Review' : 'Pending',
            'stage' => $staff ? 'Assigned' : 'Submitted',
            'assigned_staff_id' => $staff?->staff_id,
            'assigned_name' => $staff?->full_name ?? 'Unassigned',
            'priority' => $validated['priority'],
            'confidentiality' => 'standard',
            'source_type' => 'department_portal',
            'source_id' => (string) $actor->id,
        ]);

        if (! empty(trim((string) ($validated['initial_note'] ?? '')))) {
            WorkflowCaseNote::query()->create([
                'case_id' => $case->case_id,
                'user_id' => $actor->id,
                'author_name' => $actor->full_name,
                'note' => trim((string) $validated['initial_note']),
                'is_internal' => true,
            ]);
        }

        AuditLog::record('department_case_created', 'workflow_case', $case->case_id, [
            'department_id' => $department->id,
            'department_slug' => $department->slug,
            'priority' => $case->priority,
            'assigned_staff_id' => $case->assigned_staff_id,
        ], $actor->id, $request);

        return back()->with('success', "Logged case {$case->case_id} in {$department->name}.");
    }

    public function handleAction(CaseActionRequest $request): JsonResponse
    {
        return $this->update($request);
    }

    public function update(CaseActionRequest $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        try {
            $case = WorkflowCase::query()->with('department')->findOrFail($validated['caseId']);

            if (! $actor->can('transition', [$case, $validated['action']])) {
                return response()->json([
                    'ok' => false,
                    'error' => 'Your account is not authorized for this action.',
                ], 403);
            }

            $case->applyTransition(
                $actor,
                $validated['action'],
                (string) ($validated['reason'] ?? '')
            );

            $enrollment = null;
            if ($validated['action'] === 'approve' && $case->source_type === 'application' && ! empty($case->source_id)) {
                $application = Application::query()
                    ->with(['studentProfile.user', 'financeRecord'])
                    ->find((int) $case->source_id);

                if ($application && $application->studentProfile) {
                    $student = $application->studentProfile;
                    $finance = $application->financeRecord;

                    $enrollment = [
                        'studentNumber' => $student->student_number,
                        'fullName' => $student->full_name,
                        'email' => $student->email,
                        'temporaryPassword' => $student->temporary_password,
                        'program' => $student->program_name,
                        'awardLevel' => $application->award_level ?: 'Certificate',
                        'invoiceNumber' => $finance?->invoice_number,
                        'totalAmount' => (float) ($finance?->total_amount ?? 0),
                        'currency' => $finance?->currency ?? 'USD',
                        'dueDate' => $finance?->due_date?->format('Y-m-d'),
                    ];
                }
            }

            return response()->json([
                'ok' => true,
                'message' => $enrollment
                    ? "Applicant {$enrollment['fullName']} admitted & enrolled as {$enrollment['studentNumber']}."
                    : 'Case updated and permanently stored.',
                'enrollment' => $enrollment,
            ]);
        } catch (ModelNotFoundException) {
            return response()->json(['ok' => false, 'error' => 'Case not found.'], 404);
        } catch (ConflictHttpException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 409);
        } catch (AccessDeniedHttpException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'The case could not be updated.'], 500);
        }
    }

    /**
     * Assign a case to an active staff member.
     */
    public function assignStaff(Request $request, string $caseId, AssignCaseStaffAction $action): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $case = WorkflowCase::query()->with('department')->where('case_id', $caseId)->first();
        if (! $case) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Case not found.'], 404);
            }
            return back()->with('error', 'Workflow case not found.');
        }

        if (! $actor->can('assignStaff', $case)) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized to assign staff to this case.'], 403);
            }
            return back()->with('error', 'Unauthorized to assign staff to this case.');
        }

        $validated = $request->validate([
            'staff_id' => ['required', 'string', 'exists:staff_profiles,staff_id'],
        ]);

        $staff = StaffProfile::query()->where('staff_id', $validated['staff_id'])->firstOrFail();

        try {
            $updatedCase = $action->execute($case, $staff, $actor);

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Case {$case->case_id} assigned to {$staff->full_name}.",
                    'assigned_staff_id' => $updatedCase->assigned_staff_id,
                    'assigned_name' => $updatedCase->assigned_name,
                    'stage' => $updatedCase->stage,
                    'status' => $updatedCase->status,
                ]);
            }

            return back()->with('success', "Case {$case->case_id} assigned to {$staff->full_name}.");
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }

            return back()->with('error', 'Failed to assign staff: ' . $e->getMessage());
        }
    }

    /**
     * Add an internal discussion note to a workflow case.
     */
    public function addNote(Request $request, string $caseId, AddCaseNoteAction $action): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $case = WorkflowCase::query()->with('department')->where('case_id', $caseId)->first();
        if (! $case) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Case not found.'], 404);
            }
            return back()->with('error', 'Workflow case not found.');
        }

        if (! $actor->can('addNote', $case)) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized to comment on this case.'], 403);
            }
            return back()->with('error', 'Unauthorized to comment on this case.');
        }

        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:2000'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        try {
            $note = $action->execute(
                $case,
                $validated['note'],
                $actor,
                (bool) ($validated['is_internal'] ?? true)
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => 'Discussion note added successfully.',
                    'note' => [
                        'id' => $note->id,
                        'author_name' => $note->author_name,
                        'note' => $note->note,
                        'is_internal' => $note->is_internal,
                        'created_at' => $note->created_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i'),
                    ],
                ]);
            }

            return back()->with('success', "Note added to case {$case->case_id}.");
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }

            return back()->with('error', 'Failed to add note: ' . $e->getMessage());
        }
    }

    /**
     * Retrieve all discussion notes for a case as JSON.
     */
    public function getNotes(Request $request, string $caseId): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $case = WorkflowCase::query()->where('case_id', $caseId)->first();
        if (! $case) {
            return response()->json(['ok' => false, 'error' => 'Case not found.'], 404);
        }

        if (! $actor->can('view', $case)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized.'], 403);
        }

        $notes = $case->notes()->with('author')->get()->map(static fn (WorkflowCaseNote $n): array => [
            'id' => $n->id,
            'author_name' => $n->author_name,
            'note' => $n->note,
            'is_internal' => $n->is_internal,
            'created_at' => $n->created_at?->format('Y-m-d H:i') ?? '',
        ]);

        return response()->json([
            'ok' => true,
            'case_id' => $case->case_id,
            'is_sla_breached' => $case->isSlaBreached(),
            'notes' => $notes,
        ]);
    }

    /**
     * Advance a case to the next workflow stage (web & API).
     */
    public function advanceDirect(Request $request, int|string $caseId): Response
    {
        $case = WorkflowCase::query()
            ->where('case_id', (string) $caseId)
            ->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->can('transition', [$case, 'next'])) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized to advance this case.'], 403);
            }
            return back()->with('error', 'Unauthorized to advance this case.');
        }

        $case->applyTransition($actor, 'next', (string) $request->input('reason', 'Advanced to next stage'));

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => "Case {$case->case_id} advanced to next stage."]);
        }

        return back()->with('success', "Case {$case->case_id} advanced to next stage.");
    }

    /**
     * Execute a formal decision on a case (approve / deny).
     */
    public function decisionDirect(Request $request, int|string $caseId): Response
    {
        $case = WorkflowCase::query()
            ->where('case_id', (string) $caseId)
            ->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();
        $decision = strtolower((string) $request->input('decision', ''));
        $action = $decision === 'approved' ? 'approve' : ($decision === 'denied' ? 'deny' : $decision);

        if (! $actor->can('transition', [$case, $action])) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized to execute this decision.'], 403);
            }
            return back()->with('error', 'Unauthorized to execute this decision.');
        }

        $case->applyTransition($actor, $action, (string) $request->input('reason', "Decision: {$decision}"));

        if ($action === 'approve' && $case->source_type === 'application' && ! empty($case->source_id)) {
            $application = Application::query()->find((int) $case->source_id);
            if ($application && ! $application->studentProfile) {
                $application->enrollAsStudent($actor);
            }
        }

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => "Case {$case->case_id} decision executed ({$decision})."]);
        }

        return back()->with('success', "Case {$case->case_id} decision executed ({$decision}).");
    }
}
