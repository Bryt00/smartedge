<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Admissions\AdmitApplicantAction;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Cohort;
use App\Models\Program;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

class CohortManagerController extends Controller
{
    /**
     * Display the Dedicated Cohort & Intake Management Dashboard.
     */
    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->authorizeAccess($user);

        // Pre-aggregate counts in single bulk queries to eliminate 150+ N+1 queries per request
        $activeProfiles = StudentProfile::query()
            ->where('status', 'active')
            ->get(['id', 'cohort_id', 'cohort', 'program_name']);

        $waitlistedDirect = Application::query()
            ->where('status', 'waitlisted')
            ->whereNotNull('cohort_id')
            ->groupBy('cohort_id')
            ->selectRaw('cohort_id, count(*) as count')
            ->pluck('count', 'cohort_id')
            ->all();

        $waitlistedFallback = Application::query()
            ->where('status', 'waitlisted')
            ->whereNull('cohort_id')
            ->whereNotNull('program_id')
            ->groupBy('program_id')
            ->selectRaw('program_id, count(*) as count')
            ->pluck('count', 'program_id')
            ->all();

        $enrolledByProgram = $activeProfiles
            ->whereNotNull('program_name')
            ->groupBy('program_name')
            ->map->count();

        $cohorts = Cohort::query()
            ->with('program')
            ->orderBy('start_date')
            ->get()
            ->map(function (Cohort $c) use ($activeProfiles, $waitlistedDirect, $waitlistedFallback): array {
                $enrolled = $activeProfiles->filter(function ($sp) use ($c) {
                    return $sp->cohort_id === $c->id || ($sp->cohort !== null && $sp->cohort === $c->name);
                })->count();

                $waitlisted = ($waitlistedDirect[$c->id] ?? 0)
                    + ($c->program_id ? ($waitlistedFallback[$c->program_id] ?? 0) : 0);

                $cap = max(1, (int) ($c->intake_capacity ?: 40));
                $capacityPct = (int) min(100, round(($enrolled / $cap) * 100));
                $isAtCapacity = $enrolled >= $cap;
                $seatsLeft = max(0, $cap - $enrolled);

                return [
                    'id' => $c->id,
                    'uuid' => $c->uuid,
                    'name' => $c->name,
                    'code' => $c->code,
                    'program_id' => $c->program_id,
                    'program_name' => $c->program?->name ?? 'General Academy',
                    'delivery_mode' => $c->delivery_mode,
                    'study_schedule' => $c->study_schedule,
                    'start_date' => $c->start_date?->format('Y-m-d'),
                    'end_date' => $c->end_date?->format('Y-m-d'),
                    'application_open_date' => $c->application_open_date?->format('Y-m-d'),
                    'application_close_date' => $c->application_close_date?->format('Y-m-d'),
                    'intake_capacity' => $c->intake_capacity,
                    'enrolled_count' => $enrolled,
                    'waitlisted_count' => $waitlisted,
                    'capacity_percentage' => $capacityPct,
                    'is_at_capacity' => $isAtCapacity,
                    'seats_left' => $seatsLeft,
                    'status' => $c->status,
                    'is_open' => $c->isApplicationOpen(),
                    'description' => $c->description,
                ];
            });

        $programs = Program::query()
            ->orderBy('name')
            ->get()
            ->map(function (Program $p) use ($enrolledByProgram): array {
                $enrolled = (int) ($enrolledByProgram[$p->name] ?? 0);
                $cap = max(1, (int) ($p->intake_capacity ?: 40));
                $pct = (int) min(100, round(($enrolled / $cap) * 100));

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'category' => $p->category,
                    'intake_capacity' => $p->intake_capacity ?: 40,
                    'enrolled_count' => $enrolled,
                    'capacity_percentage' => $pct,
                    'is_at_capacity' => $enrolled >= $cap,
                ];
            });

        $waitlistedApplications = Application::query()
            ->with(['program', 'cohort'])
            ->where('status', 'waitlisted')
            ->orderBy('submitted_at')
            ->get()
            ->map(static fn (Application $a): array => [
                'id' => $a->id,
                'reference' => $a->application_reference,
                'first_name' => $a->first_name,
                'last_name' => $a->last_name,
                'full_name' => $a->full_name,
                'email' => $a->email,
                'phone' => $a->phone,
                'program_name' => $a->program_name,
                'cohort_name' => $a->cohort?->name ?? 'Next Available Cohort',
                'study_schedule' => $a->study_schedule,
                'submitted_at' => $a->submitted_at?->format('Y-m-d H:i'),
            ]);

        $totalCapacity = $cohorts->sum('intake_capacity');
        $totalEnrolled = $cohorts->sum('enrolled_count');
        $totalWaitlisted = $waitlistedApplications->count();

        $stats = [
            'totalCohorts' => $cohorts->count(),
            'activeIntakes' => $cohorts->whereIn('status', ['open', 'closing_soon'])->count(),
            'totalCapacity' => $totalCapacity,
            'totalEnrolled' => $totalEnrolled,
            'totalWaitlisted' => $totalWaitlisted,
            'utilizationRate' => $totalCapacity > 0 ? (int) round(($totalEnrolled / $totalCapacity) * 100) : 0,
        ];

        return Inertia::render('Staff/CohortManager', [
            'title' => 'Cohort & Intake Management | SmartEdge Tech Academy',
            'cohorts' => $cohorts,
            'programs' => $programs,
            'waitlistedApplications' => $waitlistedApplications,
            'stats' => $stats,
            'deliveryModes' => config('smartedge.delivery_modes', ['In-person', 'Online', 'Hybrid']),
            'studySchedules' => config('smartedge.study_schedules', ['Day', 'Evening', 'Weekend', 'Flexible / Online']),
            'cohortStatuses' => ['upcoming', 'open', 'closing_soon', 'waitlisting', 'in_progress', 'completed', 'archived'],
            'flash' => [
                'success' => session('success'),
                'error' => session('error'),
            ],
        ]);
    }

    /**
     * Strictly auto-generate a collision-free cohort code on demand.
     */
    public function generateCode(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeAccess($user);

        $code = Cohort::generateUniqueCode(
            $request->filled('program_id') ? (int) $request->input('program_id') : null,
            $request->input('start_date'),
            $request->input('study_schedule'),
            $request->filled('exclude_id') ? (int) $request->input('exclude_id') : null
        );

        return response()->json([
            'ok' => true,
            'code' => $code,
        ]);
    }

    /**
     * Create a new custom cohort with opening/closing dates and intake capacity.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeAccess($user);

        // Strictly auto-generate cohort code if missing, empty, or duplicate
        if (! $request->filled('code')) {
            $generatedCode = Cohort::generateUniqueCode(
                $request->filled('program_id') ? (int) $request->input('program_id') : null,
                $request->input('start_date'),
                $request->input('study_schedule')
            );
            $request->merge(['code' => $generatedCode]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:60'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'delivery_mode' => ['required', 'string', 'max:80'],
            'study_schedule' => ['required', 'string', 'max:80'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'application_open_date' => ['nullable', 'date'],
            'application_close_date' => ['nullable', 'date'],
            'intake_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', 'string', Rule::in(['upcoming', 'open', 'closing_soon', 'waitlisting', 'in_progress', 'completed', 'archived'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        // Ensure collision-free code strictly follows formula
        if (empty($validated['code']) || Cohort::query()->where('code', $validated['code'])->exists()) {
            $validated['code'] = Cohort::generateUniqueCode(
                $validated['program_id'] ?? null,
                $validated['start_date'] ?? null,
                $validated['study_schedule'] ?? null
            );
        }

        $cohort = Cohort::query()->create($validated);

        AuditLog::record(
            'cohort_created',
            'cohort',
            (string) $cohort->id,
            [
                'name' => $cohort->name,
                'code' => $cohort->code,
                'capacity' => $cohort->intake_capacity,
                'program_id' => $cohort->program_id,
            ],
            (int) $user->id,
            $request
        );

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Cohort '{$cohort->name}' created successfully.",
                'cohort' => $cohort,
            ]);
        }

        return back()->with('success', "Cohort '{$cohort->name}' created successfully.");
    }

    /**
     * Update an existing cohort's parameters, dates, or capacity.
     */
    public function update(Request $request, Cohort $cohort): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeAccess($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:60', Rule::unique('cohorts', 'code')->ignore($cohort->id)],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'delivery_mode' => ['required', 'string', 'max:80'],
            'study_schedule' => ['required', 'string', 'max:80'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'application_open_date' => ['nullable', 'date'],
            'application_close_date' => ['nullable', 'date'],
            'intake_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', 'string', Rule::in(['upcoming', 'open', 'closing_soon', 'waitlisting', 'in_progress', 'completed', 'archived'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $cohort->update($validated);

        AuditLog::record(
            'cohort_updated',
            'cohort',
            (string) $cohort->id,
            [
                'name' => $cohort->name,
                'code' => $cohort->code,
                'capacity' => $cohort->intake_capacity,
                'status' => $cohort->status,
            ],
            (int) $user->id,
            $request
        );

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Cohort '{$cohort->name}' updated successfully.",
                'cohort' => $cohort,
            ]);
        }

        return back()->with('success', "Cohort '{$cohort->name}' updated successfully.");
    }

    /**
     * Delete or archive a cohort.
     */
    public function destroy(Request $request, Cohort $cohort): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeAccess($user);

        $hasStudents = StudentProfile::query()->where('cohort_id', $cohort->id)->orWhere('cohort', $cohort->name)->exists();

        if ($hasStudents) {
            $cohort->update(['status' => 'archived']);
            $msg = "Cohort '{$cohort->name}' has enrolled students and was safely archived rather than deleted.";
        } else {
            $cohortName = $cohort->name;
            $cohort->delete();
            $msg = "Cohort '{$cohortName}' was deleted successfully.";
        }

        AuditLog::record(
            'cohort_deleted',
            'cohort',
            (string) $cohort->id,
            ['archived_only' => $hasStudents],
            (int) $user->id,
            $request
        );

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Direct intake capacity adjustment for a program from the dashboard.
     */
    public function adjustProgramCapacity(Request $request, Program $program): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeAccess($user);

        $validated = $request->validate([
            'intake_capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $oldCap = $program->intake_capacity;
        $program->update(['intake_capacity' => $validated['intake_capacity']]);

        AuditLog::record(
            'program_capacity_adjusted',
            'program',
            (string) $program->id,
            [
                'program' => $program->name,
                'old_capacity' => $oldCap,
                'new_capacity' => $program->intake_capacity,
            ],
            (int) $user->id,
            $request
        );

        $msg = "Intake capacity for '{$program->name}' updated to {$program->intake_capacity} seats.";

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $msg,
                'program_id' => $program->id,
                'intake_capacity' => $program->intake_capacity,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Direct intake capacity adjustment for a cohort from the dashboard.
     */
    public function adjustCohortCapacity(Request $request, Cohort $cohort): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeAccess($user);

        $validated = $request->validate([
            'intake_capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $oldCap = $cohort->intake_capacity;
        $cohort->update(['intake_capacity' => $validated['intake_capacity']]);

        AuditLog::record(
            'cohort_capacity_adjusted',
            'cohort',
            (string) $cohort->id,
            [
                'cohort' => $cohort->name,
                'old_capacity' => $oldCap,
                'new_capacity' => $cohort->intake_capacity,
            ],
            (int) $user->id,
            $request
        );

        $msg = "Capacity for cohort '{$cohort->name}' updated to {$cohort->intake_capacity} seats.";

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $msg,
                'cohort_id' => $cohort->id,
                'intake_capacity' => $cohort->intake_capacity,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * One-click promote an applicant from the Priority Waitlist to Admitted.
     */
    public function promoteWaitlisted(Request $request, Application $application, AdmitApplicantAction $admitAction): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->authorizeAccess($user);

        if ($application->status !== 'waitlisted') {
            $msg = 'This applicant is not currently in the waitlist pool.';
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        try {
            $student = $admitAction->execute($application, $user);

            AuditLog::record(
                'waitlist_promoted',
                'application',
                $application->application_reference,
                [
                    'student_number' => $student->student_number,
                    'program' => $application->program_name,
                    'cohort' => $student->cohort,
                ],
                (int) $user->id,
                $request
            );

            $msg = "Applicant {$student->full_name} promoted from waitlist and officially admitted! Student ID: {$student->student_number}.";

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => $msg,
                    'student_number' => $student->student_number,
                ]);
            }

            return back()->with('success', $msg);
        } catch (Throwable $e) {
            report($e);
            $msg = 'Failed to promote applicant: ' . $e->getMessage();
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $msg], 500);
            }
            return back()->with('error', $msg);
        }
    }

    private function authorizeAccess(User $user): void
    {
        $hasAccess = $user->hasRole(['super_admin', 'academy_director', 'admissions_leadership'])
            || $user->can('viewAny', Application::class);

        if (! $hasAccess) {
            throw new AccessDeniedHttpException('You do not have administrative authority to manage cohorts and intake quotas.');
        }
    }
}

