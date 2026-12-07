<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Academic\TransitionStudentStatusAction;
use App\Actions\Staff\ProvisionStaffMemberAction;
use App\Actions\Staff\ToggleUserAccountStatusAction;
use App\Services\Identity\InstitutionalEmailService;
use App\Models\Application;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Department;
use App\Models\DepartmentAssignment;
use App\Models\FinanceRecord;
use App\Models\PaymentTransaction;
use App\Models\Program;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Models\WorkflowCase;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class StaffWorkspaceController extends Controller
{
    /**
     * Unified Staff Workspace overview.
     */
    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Ensure user is not purely a student without staff privileges
        if ($user->primaryRoleSlug() === 'student' && ! $user->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'finance', 'department_officer', 'instructor'])) {
            abort(Response::HTTP_FORBIDDEN, 'Access reserved for authorized staff.');
        }

        $isInstructor = $user->primaryRoleSlug() === 'instructor' || $user->hasRole('instructor');
        $canDepartment = $user->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'department_officer', 'finance']);
        $canAdmissions = $user->can('admissions.view') || $user->hasAnyRole(['admissions_leadership', 'super_admin', 'academy_director']);
        $canFinance = $user->can('finance.view') || $user->hasAnyRole(['finance', 'super_admin', 'academy_director']);
        $canAudit = $user->can('audit.view') || $user->hasAnyRole(['super_admin', 'academy_director']);
        $canTimetable = $user->can('timetable.view') || $user->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'department_officer', 'instructor']);
        $canCohorts = $canAdmissions || $user->hasAnyRole(['academy_director', 'super_admin']);

        $deptSlug = $request->query('dept', $user->primaryDepartmentSlug());
        $statusFilter = $request->query('status');

        // Department query
        $canViewAllDepts = $user->can('viewAll', Department::class) || $user->hasRole('super_admin');
        $deptQuery = Department::query()->orderBy('name');
        if (! $canViewAllDepts) {
            if ($user->primaryDepartmentSlug()) {
                $deptQuery->where('slug', $user->primaryDepartmentSlug());
            } elseif (! $canDepartment) {
                // If user has no department and no department clearance (e.g. instructor), do not return unassigned departments
                $deptQuery->whereRaw('1 = 0');
            }
        }
        $departments = $deptQuery->get();

        // Cases query
        $caseQuery = WorkflowCase::query()
            ->with(['department', 'application'])
            ->orderByDesc('updated_at');

        if (! $canViewAllDepts) {
            if ($user->primaryDepartmentSlug()) {
                $caseQuery->whereHas('department', function ($q) use ($user): void {
                    $q->where('slug', $user->primaryDepartmentSlug());
                });
            } elseif (! $canDepartment) {
                // Instructors or non-department staff only see cases explicitly assigned to them
                $caseQuery->where('assigned_staff_id', $user->id);
            }
        } elseif ($deptSlug && $deptSlug !== 'all') {
            $caseQuery->whereHas('department', function ($q) use ($deptSlug): void {
                $q->where('slug', $deptSlug);
            });
        }

        if ($statusFilter && $statusFilter !== 'all') {
            $caseQuery->where('status', $statusFilter);
        }

        $cases = $caseQuery->paginate(20)->withQueryString();

        // Calculate KPIs safely
        $openCasesCount = WorkflowCase::whereNotIn('status', ['Approved', 'Denied', 'Closed'])->count();
        $pendingCasesCount = WorkflowCase::where('status', 'Pending')->count();

        $admissionsMetrics = null;
        if ($user->can('admissions.view')) {
            $admissionsMetrics = [
                'total_applications' => Application::count(),
                'new_applications' => Application::where('status', 'new')->count(),
                'enrolled_students' => StudentProfile::whereNotNull('application_id')->count(),
            ];
        }

        $financeMetrics = null;
        if ($user->can('finance.view')) {
            $financeMetrics = [
                'pending_invoices' => FinanceRecord::where('status', 'pending_invoice')->count(),
                'cleared_records' => FinanceRecord::whereIn('status', ['paid', 'scholarship_cleared', 'part_payment'])->count(),
                'total_collected' => FinanceRecord::sum('amount_paid'),
            ];
        }

        $instructorSections = [];
        $assignedLearnersCount = 0;
        if ($isInstructor) {
            $instructorProfile = \App\Models\InstructorProfile::query()->where('user_id', $user->id)->first();
            if ($instructorProfile) {
                $instructorSections = CourseSection::query()
                    ->with(['course', 'timetableSlots.classroom'])
                    ->withCount('enrollments')
                    ->where('instructor_id', $instructorProfile->id)
                    ->get()
                    ->map(static function (CourseSection $s): array {
                        $firstSlot = $s->timetableSlots->first();

                        return [
                            'id' => $s->id,
                            'section_code' => $s->section_code,
                            'course_code' => $s->course?->code ?? 'SE',
                            'course_title' => $s->course?->title ?? 'Practical Course',
                            'room_code' => $firstSlot?->classroom?->code ?? 'LAB-1',
                            'room_name' => $firstSlot?->classroom?->name ?? 'Main Computer Lab',
                            'enrollments_count' => (int) $s->enrollments_count,
                            'delivery_mode' => $s->delivery_mode ?? 'In-Person Lab',
                        ];
                    })
                    ->all();
                $assignedLearnersCount = (int) collect($instructorSections)->sum('enrollments_count');
            }
        }

        $academicMetrics = null;
        if ($isInstructor || $user->can('instructor.view')) {
            $academicMetrics = [
                'active_courses' => Course::where('status', 'active')->count(),
                'total_learners' => $assignedLearnersCount ?: StudentProfile::where('status', 'active')->count(),
                'assigned_sections' => count($instructorSections),
            ];
        }

        $auditCount = 0;
        $recentAuditLogs = [];
        if ($canAudit) {
            $auditCount = AuditLog::count();
            $recentAuditLogs = AuditLog::query()
                ->with('user')
                ->orderByDesc('id')
                ->limit(10)
                ->get();
        }

        $props = [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'departments' => $departments,
            'activeDeptSlug' => $deptSlug,
            'activeStatusFilter' => $statusFilter,
            'cases' => $cases,
            'openCasesCount' => $openCasesCount,
            'pendingCasesCount' => $pendingCasesCount,
            'admissionsMetrics' => $admissionsMetrics,
            'financeMetrics' => $financeMetrics,
            'academicMetrics' => $academicMetrics,
            'auditCount' => $auditCount,
            'recentLogs' => $recentAuditLogs,
            'isInstructor' => $isInstructor,
            'canDepartment' => $canDepartment,
            'canAdmissions' => $canAdmissions,
            'canFinance' => $canFinance,
            'canAudit' => $canAudit,
            'canTimetable' => $canTimetable,
            'canCohorts' => $canCohorts,
            'instructorSections' => $instructorSections,
            'title' => 'Unified Staff Workspace | SmartEdge Tech Academy',
            'headerTitle' => 'Staff Workspace',
            'headerSubtitle' => 'Dynamic role-based operations, workflow cases, and institutional controls',
            'activeSidebar' => 'workspace',
            'pageId' => 'workspace',
        ];

        return Inertia::render('Staff/Workspace', $props);
    }

    /**
     * Institutional Audit Trail Viewer with multidimensional filtering.
     */
    public function audit(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('audit.view')) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to view institutional audit logs.');
        }

        $query = AuditLog::query()->with('user')->orderByDesc('id');

        // Search term (searches action_name, entity_type, entity_id, ip_address)
        if ($searchTerm = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($searchTerm): void {
                $q->where('action_name', 'ilike', "%{$searchTerm}%")
                    ->orWhere('entity_type', 'ilike', "%{$searchTerm}%")
                    ->orWhere('entity_id', 'ilike', "%{$searchTerm}%")
                    ->orWhere('ip_address', 'ilike', "%{$searchTerm}%");
            });
        }

        // Action filter
        if ($action = $request->query('action')) {
            $query->where('action_name', $action);
        }

        // Entity type filter
        if ($entityType = $request->query('entity_type')) {
            $query->where('entity_type', $entityType);
        }

        // User / Actor filter
        if ($userId = $request->query('user_id')) {
            if ($userId === 'system') {
                $query->whereNull('user_id');
            } else {
                $query->where('user_id', (int) $userId);
            }
        }

        // Date range filters
        if ($dateFrom = $request->query('date_from')) {
            try {
                $query->where('created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
            } catch (Throwable) {
                // Ignore invalid date
            }
        }

        if ($dateTo = $request->query('date_to')) {
            try {
                $query->where('created_at', '<=', Carbon::parse($dateTo)->endOfDay());
            } catch (Throwable) {
                // Ignore invalid date
            }
        }

        $logs = $query->paginate(25)->withQueryString();

        // Retrieve distinct options for filters
        $actions = AuditLog::distinct()->orderBy('action_name')->pluck('action_name')->all();
        $entityTypes = AuditLog::distinct()->orderBy('entity_type')->pluck('entity_type')->all();
        $actors = User::whereIn('id', AuditLog::whereNotNull('user_id')->distinct()->pluck('user_id'))->get();

        $props = [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'logs' => $logs,
            'actions' => $actions,
            'entityTypes' => $entityTypes,
            'actors' => $actors,
            'filters' => [
                'search' => $searchTerm,
                'action' => $action,
                'entity_type' => $entityType,
                'user_id' => $userId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'title' => 'Institutional Audit Trail | SmartEdge Tech Academy',
            'headerTitle' => 'Institutional Audit Trail',
            'headerSubtitle' => 'Immutable event stream, security activity, and transactional logs',
            'activeSidebar' => 'audit',
            'pageId' => 'audit',
            'auditHeading' => 'System Activity & Transaction Log',
        ];

        return Inertia::render('Staff/AuditLog', $props);
    }

    /**
     * Administrative user account status toggle (active <-> inactive).
     */
    public function toggleUserStatus(Request $request, User $user, ToggleUserAccountStatusAction $action): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->hasAnyRole(['super_admin', 'academy_director'])) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized.'], 403);
            }
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to manage user accounts.');
        }

        try {
            $updatedUser = $action->execute($user, $actor);

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "User {$updatedUser->full_name} account status updated to {$updatedUser->status}.",
                    'status' => $updatedUser->status,
                ]);
            }

            return back()->with('success', "User account for {$updatedUser->full_name} ({$updatedUser->email}) is now " . ucfirst($updatedUser->status) . '.');
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
            }
            return back()->with('error', 'Failed to toggle user status: ' . $e->getMessage());
        }
    }

    /**
     * Transition student academic standing status (active, inactive, graduated, withdrawn).
     */
    public function transitionStudentStatus(
        Request $request,
        StudentProfile $student,
        TransitionStudentStatusAction $action
    ): Response {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership', 'department_lead'])) {
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => 'Unauthorized to update student academic status.'], 403);
            }
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to update student academic status.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,inactive,graduated,withdrawn'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $action->execute($student, $validated['status'], $validated['reason'] ?? null, $actor);

            if ($request->wantsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => "Student {$updated->full_name} status updated to {$updated->status}.",
                    'status' => $updated->status,
                    'status_label' => $updated->statusLabel(),
                    'status_badge' => $updated->statusBadgeClass(),
                ]);
            }

            return back()->with('success', "Student {$updated->full_name} ({$updated->student_number}) is now " . $updated->statusLabel() . '.');
        } catch (Throwable $e) {
            report($e);
            if ($request->wantsJson()) {
                return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Comprehensive Executive Institutional Summary Report.
     */
    public function executiveSummary(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasAnyRole(['super_admin', 'academy_director'])) {
            abort(Response::HTTP_FORBIDDEN, 'Executive summary reports are restricted to Academy Leadership.');
        }

        // 1. Admissions Intake Metrics
        $totalApplications = Application::count();
        $admissionsBreakdown = [
            'total' => $totalApplications,
            'new' => Application::where('status', 'new')->count(),
            'under_review' => Application::where('status', 'under_review')->count(),
            'approved' => Application::where('status', 'approved')->count(),
            'denied' => Application::where('status', 'denied')->count(),
        ];

        // 2. Program Quotas & Enrollment Capacity Tracking
        $programs = Program::query()->orderBy('name')->get()->map(static function (Program $p): array {
            $enrolled = $p->enrolledStudentsCount();
            $cap = max(1, $p->intake_capacity ?: 40);
            $pct = $p->capacityPercentage();
            return [
                'id' => $p->id,
                'name' => $p->name,
                'category' => $p->category,
                'enrolled' => $enrolled,
                'capacity' => $cap,
                'percentage' => $pct,
                'is_full' => $p->isAtCapacity(),
            ];
        })->all();

        // 3. Tuition Revenue & Financial Health
        $totalInvoiced = (float) FinanceRecord::sum('total_amount');
        $totalCollected = (float) FinanceRecord::sum('amount_paid');
        $totalOutstanding = max(0.0, $totalInvoiced - $totalCollected);
        $collectionRate = $totalInvoiced > 0 ? (int) round(($totalCollected / $totalInvoiced) * 100) : 0;

        $paymentChannels = PaymentTransaction::query()
            ->selectRaw('channel, count(*) as count, sum(amount) as total')
            ->groupBy('channel')
            ->orderByDesc('total')
            ->get()
            ->map(static fn ($row): array => [
                'channel' => (string) $row->channel,
                'count' => (int) $row->count,
                'total' => (float) $row->total,
            ])
            ->all();

        // 4. Academic Affairs & Student Body
        $totalStudents = StudentProfile::count();
        $activeStudents = StudentProfile::where('status', 'active')->count();
        $totalCourses = Course::where('status', 'active')->count();
        $totalSections = CourseSection::whereIn('status', ['scheduled', 'active'])->count();
        $totalScheduledSessions = TimetableSlot::count();

        $totalAttendanceRecords = AttendanceRecord::count();
        $presentAttendanceRecords = AttendanceRecord::where('status', 'present')->count();
        $attendanceRate = $totalAttendanceRecords > 0
            ? (int) round(($presentAttendanceRecords / $totalAttendanceRecords) * 100)
            : 100;

        // 5. Governance, Security & Audit
        $totalStaff = StaffProfile::where('status', 'Active')->count();
        $totalUsers = User::count();
        $activeUsers = User::where('status', 'active')->count();
        $suspendedUsers = User::where('status', 'inactive')->count();
        $mfaUsers = User::where('mfa_enabled', true)->count();
        $mfaAdoptionRate = $totalUsers > 0 ? (int) round(($mfaUsers / $totalUsers) * 100) : 0;
        $totalAuditLogs = AuditLog::count();
        $recentAuditLogs = AuditLog::with('user')->orderByDesc('id')->limit(8)->get();

        $usersList = User::query()
            ->with('roles')
            ->orderBy('full_name')
            ->get()
            ->map(static fn (User $u): array => [
                'id' => $u->id,
                'full_name' => $u->full_name,
                'email' => $u->email,
                'role' => $u->primaryRoleSlug(),
                'status' => $u->status,
                'mfa_enabled' => (bool) $u->mfa_enabled,
                'force_password_change' => (bool) $u->force_password_change,
                'created_at' => $u->created_at?->format('Y-m-d') ?? '',
            ])
            ->all();

        $props = [
            'user' => $user,
            'users' => $usersList,
            'generatedAt' => now()->format('Y-m-d H:i:s T'),
            'admissions' => $admissionsBreakdown,
            'programs' => $programs,
            'finance' => [
                'total_invoiced' => $totalInvoiced,
                'total_collected' => $totalCollected,
                'total_outstanding' => $totalOutstanding,
                'collection_rate' => $collectionRate,
                'channels' => $paymentChannels,
            ],
            'academics' => [
                'total_students' => $totalStudents,
                'active_students' => $activeStudents,
                'total_courses' => $totalCourses,
                'total_sections' => $totalSections,
                'scheduled_sessions' => $totalScheduledSessions,
                'attendance_rate' => $attendanceRate,
            ],
            'governance' => [
                'total_staff' => $totalStaff,
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'suspended_users' => $suspendedUsers,
                'mfa_adoption_rate' => $mfaAdoptionRate,
                'total_audit_logs' => $totalAuditLogs,
                'recent_logs' => $recentAuditLogs,
            ],
            'title' => 'Executive Institutional Summary | SmartEdge Tech Academy',
            'headerTitle' => 'Executive Institutional Summary',
            'headerSubtitle' => 'Academy-wide aggregate KPIs, capacity quotas, tuition revenues, and compliance audit',
            'activeSidebar' => 'workspace',
            'pageId' => 'executive-summary',
        ];

        return Inertia::render('Staff/ExecutiveSummary', $props);
    }

    /**
     * Provision a new staff member with auto-generated {firstname}.{lastname}@{domain} email.
     */
    public function storeStaff(Request $request, ProvisionStaffMemberAction $action): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->hasAnyRole(['super_admin', 'academy_director'])) {
            abort(Response::HTTP_FORBIDDEN, 'Only Super Administrators and Academy Directors may provision staff accounts.');
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'custom_email' => ['nullable', 'email', 'max:180', 'unique:users,email'],
            'personal_email' => ['required', 'email', 'max:180'],
            'position' => ['required', 'string', 'max:120'],
            'role_slug' => ['required', 'string', 'in:instructor,admissions_leadership,finance,department_lead,department_officer,academy_director,super_admin'],
            'department_slug' => ['nullable', 'string', 'max:100'],
            'specialization' => ['nullable', 'string', 'max:160'],
        ]);

        try {
            $result = $action->execute($validated, $actor);

            return back()
                ->with(
                    'success',
                    "Account provisioned for {$result['staff']->full_name} ({$result['staff_id']}). Temporary one-time password generated."
                )
                ->with('provisioned_credentials', [
                    'full_name' => $result['staff']->full_name,
                    'staff_id' => $result['staff_id'],
                    'email' => $result['institutional_email'],
                    'personal_email' => $validated['personal_email'] ?? null,
                    'temporary_password' => $result['temporary_password'],
                    'role' => $validated['role_slug'],
                    'is_reset' => false,
                ]);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Failed to provision staff account: ' . $e->getMessage());
        }
    }

    /**
     * Issue a fresh one-time temporary password for any user account and require reset on next login.
     */
    public function issueTemporaryPassword(Request $request, User $user): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        if (! $actor->hasAnyRole(['super_admin', 'academy_director'])) {
            abort(Response::HTTP_FORBIDDEN, 'Only Super Administrators and Academy Directors may issue temporary passwords.');
        }

        if ((int) $actor->id === (int) $user->id) {
            return back()->with('error', 'Use Account Security (/change-password) to update your own password.');
        }

        $validated = $request->validate([
            'personal_email' => ['nullable', 'email', 'max:180'],
        ]);

        $tempPassword = 'SE@' . Str::random(5) . '!' . random_int(10, 99);

        $updatePayload = [
            'password_hash' => Hash::make($tempPassword),
            'force_password_change' => true,
        ];

        if (! empty($validated['personal_email'])) {
            $cleanPersonal = strtolower(trim((string) $validated['personal_email']));
            $updatePayload['personal_email'] = $cleanPersonal;
            StaffProfile::query()
                ->whereRaw('LOWER(email) = ?', [strtolower($user->email)])
                ->update(['personal_email' => $cleanPersonal]);
        }

        $user->update($updatePayload);

        $deliveryTarget = $user->personal_email ?: $user->email;
        if ($deliveryTarget && filter_var($deliveryTarget, FILTER_VALIDATE_EMAIL)) {
            try {
                $loginUrl = url('/login');
                Mail::raw(
                    "Hello {$user->full_name},\n\n"
                    . "An administrator has issued a one-time temporary password for your SmartEdge Tech Academy account.\n\n"
                    . "Login Email: {$user->email}\n"
                    . "Temporary Password: {$tempPassword}\n"
                    . "Portal URL: {$loginUrl}\n\n"
                    . "You will be required to choose a new permanent password immediately on sign-in.",
                    static function ($message) use ($deliveryTarget): void {
                        $message->to($deliveryTarget)->subject('SmartEdge Tech Academy — One-Time Temporary Password');
                    }
                );
            } catch (Throwable $e) {
                report($e);
            }
        }

        AuditLog::record(
            'temporary_password_issued',
            'user',
            (string) $user->id,
            [
                'target_email' => $user->email,
                'target_name' => $user->full_name,
                'force_password_change' => true,
            ],
            (int) $actor->id,
            $request
        );

        return back()
            ->with('success', "Issued a new one-time temporary password for {$user->full_name} ({$user->email}).")
            ->with('provisioned_credentials', [
                'full_name' => $user->full_name,
                'staff_id' => $user->studentProfile?->student_number ?? null,
                'email' => $user->email,
                'personal_email' => $user->personal_email,
                'temporary_password' => $tempPassword,
                'role' => $user->primaryRoleSlug(),
                'is_reset' => true,
            ]);
    }

    /**
     * Preview the collision-checked {firstname}.{lastname}@{domain} staff email in real time.
     */
    public function previewStaffEmail(Request $request, InstitutionalEmailService $emailService): JsonResponse
    {
        $first = trim((string) $request->input('first_name', ''));
        $last = trim((string) $request->input('last_name', ''));

        return response()->json([
            'ok' => true,
            'email' => $emailService->generateStaffEmail($first ?: 'firstname', $last ?: 'lastname'),
            'domain' => $emailService->staffDomain(),
        ]);
    }
}
