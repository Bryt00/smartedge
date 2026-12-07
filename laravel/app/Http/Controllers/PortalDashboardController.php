<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseSection;
use App\Models\Department;
use App\Models\DepartmentAssignment;
use App\Models\FinanceRecord;
use App\Models\InstructorProfile;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\Notification;
use App\Models\PaymentTransaction;
use App\Models\Program;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Models\WorkflowCase;
use App\Services\Academic\TranscriptCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PortalDashboardController extends Controller
{
    public function managementRedirect(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->force_password_change) {
            return redirect('/change-password');
        }

        return redirect('/dashboard');
    }

    /**
     * Unified Central Dashboard with dynamic RBAC controls.
     */
    public function dashboard(Request $request): InertiaResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->force_password_change) {
            return redirect('/change-password');
        }

        $roles = $user->roleSlugs();
        $primaryRole = $user->primaryRoleSlug();

        $isSuperAdmin = $user->hasRole('super_admin');
        $isDirector = $user->hasRole('academy_director');
        $isAdmin = $isSuperAdmin || $isDirector;
        $isAdmissions = $user->hasRole('admissions_leadership') || $isAdmin;
        $isFinance = $user->hasRole('finance') || $isAdmin;
        $isInstructor = $user->hasRole('instructor') || $isAdmin;
        $isStudent = $user->hasRole('student');
        $isDepartment = $user->hasAnyRole(['department_lead', 'department_officer']) || $isAdmin;

        $availableViews = [];
        if ($isStudent) {
            $availableViews[] = 'student';
        }
        if ($isInstructor) {
            $availableViews[] = 'instructor';
        }
        if ($isAdmissions) {
            $availableViews[] = 'admissions';
        }
        if ($isFinance) {
            $availableViews[] = 'finance';
        }
        if ($isAdmin) {
            $availableViews[] = 'executive';
        }
        if ($isDepartment) {
            $availableViews[] = 'department';
        }

        if ($availableViews === []) {
            $availableViews = ['student'];
        }

        $requestedView = (string) $request->query('view', '');
        if ($requestedView && in_array($requestedView, $availableViews, true)) {
            $activeView = $requestedView;
        } else {
            $activeView = match ($primaryRole) {
                'student' => 'student',
                'instructor' => 'instructor',
                'finance' => 'finance',
                'admissions_leadership' => 'admissions',
                'super_admin', 'academy_director' => 'executive',
                default => $availableViews[0],
            };
        }

        // Common operational departments and stats
        $payload = $this->buildOperationalPayload($user, true);

        // Accelerated Hands-On Short Course Offerings Catalog
        $courseOfferings = Program::query()->orderBy('name')->get()->map(static function (Program $p): array {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'code' => strtoupper(substr((string) preg_replace('/[^A-Za-z]/', '', $p->name), 0, 4)) . '-EXP',
                'duration' => $p->duration ?: '8-12 Weeks Hands-On',
                'category' => $p->category,
                'tagline' => $p->tagline,
                'description' => $p->description,
                'capacity' => $p->intake_capacity ?: 30,
                'enrolled' => $p->enrolledStudentsCount(),
                'capacityPercent' => $p->capacityPercentage(),
                'isFull' => $p->isAtCapacity(),
                'status' => $p->status ?: 'active',
            ];
        })->all();

        // 1. Student Data Section
        $studentData = null;
        if ($isStudent || $activeView === 'student' || $isAdmin) {
            $studentProfile = StudentProfile::query()
                ->with(['application.financeRecord', 'enrollments.course.modules.lessons'])
                ->forUser($user)
                ->first();

            if (! $studentProfile && $isAdmin) {
                $studentProfile = StudentProfile::query()->with(['application.financeRecord', 'enrollments.course'])->first();
            }

            if ($studentProfile) {
                $enrollmentRows = CourseEnrollment::query()
                    ->with(['course.modules.lessons', 'courseSection'])
                    ->where('student_id', $studentProfile->id)
                    ->get();

                $enrollmentIds = $enrollmentRows->pluck('id')->all();
                $totalAttendance = AttendanceRecord::query()->whereIn('enrollment_id', $enrollmentIds)->count();
                $attendanceRate = 100;
                if ($totalAttendance > 0) {
                    $presentCount = AttendanceRecord::query()->whereIn('enrollment_id', $enrollmentIds)->whereIn('status', ['present', 'late'])->count();
                    $attendanceRate = (int) round(($presentCount / $totalAttendance) * 100);
                }

                $studentFinanceQuery = FinanceRecord::query()->where('student_id', $studentProfile->id);
                if ($studentProfile->application_id !== null) {
                    $studentFinanceQuery->orWhere('application_id', $studentProfile->application_id);
                }
                $studentFinance = $studentFinanceQuery->first();

                $studentTxsQuery = PaymentTransaction::query()->where('student_id', $studentProfile->id);
                if ($studentFinance?->id !== null) {
                    $studentTxsQuery->orWhere('finance_record_id', $studentFinance->id);
                }
                $studentTxs = $studentTxsQuery->orderByDesc('created_at')->limit(10)->get();

                $studentTickets = WorkflowCase::query()
                    ->where('source_id', (string) $studentProfile->id)
                    ->with('department')
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get();

                $studentData = [
                    'profile' => [
                        'id' => $studentProfile->id,
                        'studentNumber' => $studentProfile->student_number,
                        'name' => $studentProfile->full_name,
                        'email' => $studentProfile->email,
                        'programName' => $studentProfile->program_name,
                        'cohort' => $studentProfile->cohort,
                        'status' => $studentProfile->status,
                        'onboardingCompleted' => (bool) $studentProfile->onboarding_completed,
                        'admissionLetterAvailable' => $studentProfile->admission_notified_at !== null,
                        'admissionLetterUrl' => '/student/admission-letter/download',
                    ],
                    'attendanceRate' => $attendanceRate,
                    'avgProgress' => (int) round((float) $enrollmentRows->avg('progress_percent')),
                    'enrollments' => $enrollmentRows->map(static fn (CourseEnrollment $e): array => [
                        'id' => $e->id,
                        'courseCode' => $e->course?->code ?? 'COURSE',
                        'courseTitle' => $e->course?->title ?? $studentProfile->program_name,
                        'duration' => '8-12 Weeks Hands-On',
                        'progress' => (int) $e->progress_percent,
                        'status' => $e->status,
                        'certificateUrl' => '/student/courses/' . ($e->course?->code ?? 'SE-101') . '/certificate',
                        'lmsUrl' => '/student/courses/' . ($e->course?->code ?? 'SE-101'),
                    ])->all(),
                    'finance' => [
                        'invoiceNumber' => $studentFinance?->invoice_number ?? 'N/A',
                        'totalAmount' => (float) ($studentFinance?->total_amount ?? 0),
                        'amountPaid' => (float) ($studentFinance?->amount_paid ?? 0),
                        'balance' => (float) ($studentFinance?->balance ?? 0),
                        'status' => $studentFinance?->status ?? 'cleared',
                    ],
                    'transactions' => $studentTxs->map(static fn (PaymentTransaction $tx): array => [
                        'reference' => $tx->transaction_reference,
                        'channel' => $tx->channel,
                        'amount' => (float) $tx->amount,
                        'status' => $tx->status,
                        'date' => $tx->created_at?->format('M d, Y') ?? '',
                        'receiptUrl' => '/student/receipt/' . $tx->transaction_reference,
                    ])->all(),
                    'tickets' => $studentTickets->map(static fn (WorkflowCase $c): array => [
                        'caseId' => $c->case_id,
                        'title' => $c->title,
                        'department' => $c->department?->name ?? 'General Support',
                        'status' => $c->status,
                        'stage' => $c->stage,
                    ])->all(),
                ];
            }
        }

        // 2. Instructor Data Section
        $instructorData = null;
        if ($isInstructor || $activeView === 'instructor') {
            $instructorProfile = InstructorProfile::query()->where('user_id', $user->id)->first();
            $isAdminFaculty = $user->hasAnyRole(['super_admin', 'academy_director', 'department_lead']);

            if ($instructorProfile) {
                $sections = CourseSection::query()
                    ->where('instructor_id', $instructorProfile->id)
                    ->orWhereHas('course', function ($q) use ($instructorProfile): void {
                        $q->where('instructor_id', $instructorProfile->id);
                    })
                    ->with(['course', 'academicTerm'])
                    ->limit(10)
                    ->get();

                $courseIds = Course::query()->where('instructor_id', $instructorProfile->id)->pluck('id');
                $sectionCourseIds = $sections->pluck('course_id');
                $allCourseIds = $courseIds->merge($sectionCourseIds)->unique()->filter();

                $activeLearnersCount = CourseEnrollment::query()
                    ->whereIn('course_id', $allCourseIds)
                    ->where('status', 'enrolled')
                    ->distinct('student_id')
                    ->count('student_id');
            } elseif ($isAdminFaculty) {
                $sections = CourseSection::query()->with(['course', 'academicTerm'])->limit(10)->get();
                $activeLearnersCount = StudentProfile::where('status', 'active')->count();
            } else {
                $sections = collect();
                $activeLearnersCount = 0;
            }

            $instructorData = [
                'profile' => $instructorProfile ? [
                    'id' => $instructorProfile->id,
                    'staffId' => $instructorProfile->staff_id,
                    'specialization' => $instructorProfile->specialization,
                ] : null,
                'sections' => $sections->map(static fn (CourseSection $s): array => [
                    'id' => $s->id,
                    'sectionCode' => $s->section_code,
                    'courseCode' => $s->course?->code ?? 'CRS',
                    'courseTitle' => $s->course?->title ?? 'Short Course',
                    'term' => $s->academicTerm?->name ?? 'Current Term',
                    'deliveryMode' => $s->delivery_mode ?? 'Practical Lab',
                ])->all(),
                'activeLearnersCount' => $activeLearnersCount,
            ];
        }

        // 3. Admissions Data Section
        $admissionsData = null;
        if ($isAdmissions || $activeView === 'admissions') {
            $applications = Application::query()
                ->with(['studentProfile.user', 'financeRecord', 'documents'])
                ->orderByDesc('submitted_at')
                ->limit(20)
                ->get();

            $admissionsData = [
                'totalApplications' => Application::count(),
                'pendingCount' => Application::where('status', 'submitted')->count(),
                'approvedCount' => Application::where('status', 'approved')->count(),
                'deniedCount' => Application::where('status', 'denied')->count(),
                'recentApplications' => $applications->map(static fn (Application $a): array => [
                    'id' => $a->id,
                    'reference' => $a->application_reference,
                    'applicantName' => $a->first_name . ' ' . $a->last_name,
                    'email' => $a->email,
                    'phone' => $a->phone,
                    'courseName' => $a->program_name,
                    'deliveryMode' => $a->delivery_mode,
                    'status' => $a->status,
                    'submittedAt' => $a->submitted_at?->format('M d, Y') ?? 'Recently',
                ])->all(),
            ];
        }

        // 4. Finance Data Section
        $financeData = null;
        if ($isFinance || $activeView === 'finance') {
            $recentTxs = PaymentTransaction::query()->with('financeRecord.student')->orderByDesc('created_at')->limit(15)->get();
            $invoices = FinanceRecord::query()->with('student')->orderByDesc('created_at')->limit(15)->get();

            $financeData = [
                'totalBilled' => (float) FinanceRecord::sum('total_amount'),
                'totalCollected' => (float) FinanceRecord::sum('amount_paid'),
                'totalOutstanding' => (float) (FinanceRecord::sum('total_amount') - FinanceRecord::sum('amount_paid')),
                'recentTransactions' => $recentTxs->map(static fn (PaymentTransaction $tx): array => [
                    'reference' => $tx->transaction_reference,
                    'studentName' => $tx->financeRecord?->student?->full_name ?? ($tx->student?->full_name ?? 'Student'),
                    'studentNumber' => $tx->financeRecord?->student?->student_number ?? 'Unlinked',
                    'channel' => $tx->channel,
                    'amount' => (float) $tx->amount,
                    'status' => $tx->status,
                    'date' => $tx->created_at?->format('M d, Y') ?? '',
                ])->all(),
                'invoices' => $invoices->map(static fn (FinanceRecord $inv): array => [
                    'id' => $inv->id,
                    'invoiceNumber' => $inv->invoice_number,
                    'studentName' => $inv->student?->full_name ?? 'Student',
                    'totalAmount' => (float) $inv->total_amount,
                    'amountPaid' => (float) $inv->amount_paid,
                    'balance' => (float) $inv->balance,
                    'status' => $inv->status,
                ])->all(),
            ];
        }

        // 5. Executive / Administration Data Section
        $adminData = null;
        if ($isAdmin || $activeView === 'executive') {
            $users = User::query()->with('roles')->orderBy('full_name')->get();
            $recentAudits = AuditLog::query()->orderByDesc('created_at')->limit(12)->get();

            $adminData = [
                'totalUsers' => $users->count(),
                'activeLearners' => StudentProfile::where('status', 'active')->count(),
                'totalApplications' => Application::count(),
                'pendingApplications' => Application::where('status', 'submitted')->count(),
                'approvedApplications' => Application::where('status', 'approved')->count(),
                'totalBilled' => (float) FinanceRecord::sum('total_amount'),
                'totalCollected' => (float) FinanceRecord::sum('amount_paid'),
                'openWorkflowCases' => WorkflowCase::whereNotIn('status', ['Approved', 'Denied', 'Closed'])->count(),
                'pendingWorkflowCases' => WorkflowCase::where('status', 'Pending')->count(),
                'activeStaffCount' => StaffProfile::where('status', 'Active')->count(),
                'totalDepartmentsCount' => Department::count(),
                'users' => $users->map(static fn (User $u): array => [
                    'id' => $u->id,
                    'name' => $u->full_name,
                    'email' => $u->email,
                    'roles' => $u->roleSlugs(),
                    'primaryRole' => $u->primaryRoleSlug(),
                    'status' => $u->status,
                    'mfaEnabled' => (bool) $u->mfa_enabled,
                    'lastLogin' => $u->last_login_at?->diffForHumans() ?? 'Never',
                ])->all(),
                'recentAudits' => $recentAudits->map(static fn (AuditLog $a): array => [
                    'id' => $a->id,
                    'action' => $a->action_name,
                    'entity' => $a->entity_type . ' #' . $a->entity_id,
                    'performedBy' => $a->user_id ? 'User #' . $a->user_id : 'System',
                    'timestamp' => $a->created_at?->format('M d, H:i') ?? '',
                ])->all(),
            ];
        }

        $props = array_merge($payload, [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'roles' => $roles,
            'primaryRole' => $primaryRole,
            'availableViews' => $availableViews,
            'activeView' => $activeView,
            'courseOfferings' => $courseOfferings,
            'studentData' => $studentData,
            'instructorData' => $instructorData,
            'admissionsData' => $admissionsData,
            'financeData' => $financeData,
            'adminData' => $adminData,
            'pageId' => 'dashboard',
            'activeSidebar' => 'dashboard',
            'title' => 'Central Dashboard | SmartEdge Tech Academy',
            'headerTitle' => 'Central Command Dashboard',
            'headerSubtitle' => 'Unified role-based institutional management and hands-on short course controls',
        ]);

        return Inertia::render('Dashboard/Index', $props);
    }

    public function superAdmin(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $payload = $this->buildOperationalPayload($user);
        $users = User::query()
            ->with('roles')
            ->orderBy('full_name')
            ->get()
            ->map(static fn (User $u): array => [
                'id' => $u->id,
                'full_name' => $u->full_name,
                'email' => $u->email,
                'personal_email' => $u->personal_email,
                'role' => $u->primaryRoleSlug(),
                'status' => $u->status,
                'mfa_enabled' => (bool) $u->mfa_enabled,
                'force_password_change' => (bool) $u->force_password_change,
                'created_at' => $u->created_at?->format('Y-m-d') ?? '',
            ])
            ->all();

        $emailService = app(\App\Services\Identity\InstitutionalEmailService::class);

        $data = array_merge($payload, [
            'pageId' => 'super-admin',
            'activeSidebar' => 'super-admin',
            'users' => $users,
            'staffEmailDomain' => $emailService->staffDomain(),
            'studentEmailDomain' => $emailService->studentDomain(),
            'title' => 'Super Administrator | SmartEdge Tech Academy',
            'headerTitle' => 'Super Administrator',
            'headerSubtitle' => 'Institution-wide visibility and staffing support',
        ]);

        return Inertia::render('Portals/SuperAdmin', $data);
    }

    public function academyDirector(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $payload = $this->buildOperationalPayload($user);

        $data = array_merge($payload, [
            'pageId' => 'academy-director',
            'activeSidebar' => 'academy-director',
            'title' => 'Academy Director | SmartEdge Tech Academy',
            'headerTitle' => 'Academy Director',
            'headerSubtitle' => 'Full management authority across departmental workflows',
        ]);

        return Inertia::render('Portals/AcademyDirector', $data);
    }

    public function admissionsControl(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $payload = $this->buildOperationalPayload($user);

        $applications = [];
        $enrolledStudents = [];
        $programs = [];
        $totalApplicants = 0;
        $enrolledCount = 0;
        $pendingCases = 0;
        try {
            $applications = Application::query()
                ->with(['studentProfile.user', 'financeRecord', 'workflowCase', 'documents'])
                ->orderByDesc('submitted_at')
                ->paginate(15)
                ->withQueryString();

            $enrolledStudents = StudentProfile::query()
                ->with(['application.financeRecord', 'user'])
                ->whereNotNull('application_id')
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();

            $programs = Program::query()->orderBy('name')->get()->map(static function (Program $p): array {
                $enrolled = $p->enrolledStudentsCount();
                $cap = max(1, (int) ($p->intake_capacity ?: 40));

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'category' => $p->category,
                    'duration' => $p->duration,
                    'intake_capacity' => $cap,
                    'enrolled_count' => $enrolled,
                    'percentage' => $p->capacityPercentage(),
                    'is_full' => $p->isAtCapacity(),
                ];
            })->all();

            $totalApplicants = Application::query()->count();
            $enrolledCount = StudentProfile::query()->where('status', 'active')->count();
            $pendingCases = Application::query()->whereIn('status', ['new', 'review', 'waitlisted'])->count();
        } catch (Throwable) {
            // Keep empty arrays if query fails
        }

        $data = array_merge($payload, [
            'pageId' => 'admissions-control',
            'activeSidebar' => 'admissions-control',
            'applications' => $applications,
            'enrolledStudents' => $enrolledStudents,
            'programs' => $programs,
            'totalApplicants' => $totalApplicants,
            'enrolledCount' => $enrolledCount,
            'pendingCases' => $pendingCases,
            'letterConfig' => app(\App\Services\Admissions\AdmissionLetterService::class)->getConfigurationPayload(),
            'title' => 'Admissions Leadership | SmartEdge Tech Academy',
            'headerTitle' => 'Admissions Leadership',
            'headerSubtitle' => 'Academy-wide visibility with Admissions & Enrollment decision authority',
        ]);

        return Inertia::render('Portals/AdmissionsControl', $data);
    }

    public function department(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $requestedSlug = trim((string) $request->query('dept', $user->primaryDepartmentSlug() ?? 'academic-advising'));

        $slugAliases = [
            'it-helpdesk' => 'helpdesk-technology',
            'helpdesk-technology' => 'it-helpdesk',
            'registration-records' => 'registrar-records',
            'registrar-records' => 'registration-records',
        ];

        if (! $user->can('viewAll', Department::class) && $user->primaryDepartmentSlug()) {
            $requestedSlug = $user->primaryDepartmentSlug();
        }

        $payload = $this->buildOperationalPayload($user, false, $requestedSlug);
        $deptCollection = collect($payload['departments']);

        $activeDepartment = $deptCollection->firstWhere('slug', $requestedSlug)
            ?? (isset($slugAliases[$requestedSlug]) ? $deptCollection->firstWhere('slug', $slugAliases[$requestedSlug]) : null)
            ?? $deptCollection->first();

        $activeSlug = (string) ($activeDepartment['slug'] ?? $requestedSlug);
        $role = $user->primaryRoleSlug();

        $canAssignStaff = in_array($role, ['super_admin', 'academy_director'], true)
            || ($role === 'admissions_leadership' && $activeSlug === 'admissions-enrollment')
            || ($role === 'department_lead' && $user->primaryDepartmentSlug() === $activeSlug);

        $data = array_merge($payload, [
            'pageId' => 'department',
            'activeSidebar' => 'portals',
            'activeDepartment' => $activeDepartment,
            'allowDecision' => $user->canDecideDepartment($activeSlug),
            'canAdvance' => $user->canAdvanceDepartment($activeSlug),
            'canAssignStaff' => $canAssignStaff,
            'canCreateCase' => $user->can('act', WorkflowCase::class),
            'canSwitchDepartments' => $user->can('viewAll', Department::class) || count($payload['departments']) > 1,
            'title' => ($activeDepartment['name'] ?? 'Department Portal') . ' | SmartEdge Tech Academy',
            'headerTitle' => $activeDepartment['name'] ?? 'Department Portal',
            'headerSubtitle' => ($activeDepartment['category'] ?? 'Department') . ' department portal',
        ]);

        return Inertia::render('Portals/Department', $data);
    }

    public function finance(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('viewFinancePortal', Department::class)) {
            abort(403, 'This account is not assigned to Finance & Student Accounts.');
        }

        $payload = $this->buildOperationalPayload($user, true);
        $financeDept = collect($payload['departments'])->firstWhere('slug', 'finance-student-accounts')
            ?? collect($payload['departments'])->first();

        $financeRecords = [];
        try {
            if ($user->can('viewAny', FinanceRecord::class)) {
                $financeRecords = FinanceRecord::query()
                    ->with('student')
                    ->orderByDesc('updated_at')
                    ->get()
                    ->map(static fn (FinanceRecord $r): array => [
                        'id' => $r->id,
                        'studentNumber' => $r->student?->student_number ?? 'Unlinked',
                        'studentName' => $r->student?->full_name ?? 'Applicant',
                        'program' => $r->student?->program_name ?? 'N/A',
                        'invoiceNumber' => $r->invoice_number ?? 'Pending',
                        'totalAmount' => (float) $r->total_amount,
                        'amountPaid' => (float) $r->amount_paid,
                        'balance' => $r->balance,
                        'status' => $r->status,
                        'updated' => $r->updated_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    ])->all();
            }
            $paymentTransactions = PaymentTransaction::query()
                ->with(['financeRecord.student'])
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();

            $invoicesList = FinanceRecord::query()
                ->with('student')
                ->orderByDesc('created_at')
                ->get();
        } catch (Throwable) {
            $financeRecords = [];
            $paymentTransactions = collect();
            $invoicesList = collect();
        }

        $data = array_merge($payload, [
            'pageId' => 'finance',
            'activeSidebar' => 'portals',
            'activeDepartment' => $financeDept,
            'financeRecords' => $financeRecords,
            'paymentTransactions' => $paymentTransactions ?? collect(),
            'invoicesList' => $invoicesList ?? collect(),
            'title' => 'Finance & Student Accounts | SmartEdge Tech Academy',
            'headerTitle' => 'Finance & Student Accounts',
            'headerSubtitle' => 'Finance department portal & student account ledger',
        ]);

        return Inertia::render('Portals/Finance', $data);
    }

    /**
     * Build standard student data package shared across student portal pages.
     */
    private function buildStudentDataPackage(User $user, Request $request): array
    {
        $payload = $this->buildOperationalPayload($user);

        $studentProfile = null;
        $enrollments = [];
        $weeklyTimetable = [];
        $activeTermName = 'Term 1 (2026/2027)';
        $upcomingAssessments = [];
        $lmsActivities = [];
        $attendanceLog = [];
        $attendancePaginated = null;
        $studentRiskAlerts = [];
        $portalNotifications = [];
        $unreadNotificationsCount = 0;
        $gradedResults = [];
        $financeSummary = [];
        $financeRecords = [];
        $studentTransactions = collect();
        $transactionsPaginated = null;
        $supportTickets = [];
        $ticketsPaginated = null;
        $transcriptSummary = null;
        $attendanceRate = 100;
        $avgProgress = 0;

        try {
            $currentTerm = AcademicTerm::with('academicYear')->where('is_current', true)->first();
            if ($currentTerm) {
                $activeTermName = $currentTerm->code . ' · ' . $currentTerm->name;
            }

            $studentProfile = StudentProfile::query()
                ->with('application')
                ->forUser($user)
                ->first();

            if (! $studentProfile && in_array($user->primaryRoleSlug(), ['super_admin', 'academy_director'], true)) {
                $studentProfile = StudentProfile::query()->with('application')->first();
            }

            if ($studentProfile) {
                $enrollmentRows = CourseEnrollment::query()
                    ->with(['course', 'courseSection'])
                    ->where('student_id', $studentProfile->id)
                    ->get();

                if ($enrollmentRows->isNotEmpty()) {
                    $avgProgress = (int) round((float) $enrollmentRows->avg('progress_percent'));
                    $enrollments = $enrollmentRows->map(static fn (CourseEnrollment $e): array => [
                        'id' => $e->id,
                        'code' => $e->course?->code ?? 'CRS',
                        'course_code' => $e->course?->code ?? 'CRS',
                        'sectionCode' => $e->courseSection?->section_code ?? (($e->course?->code ?? 'CRS') . '-A'),
                        'section_code' => $e->courseSection?->section_code ?? (($e->course?->code ?? 'CRS') . '-A'),
                        'title' => $e->course?->title ?? 'Course',
                        'course_title' => $e->course?->title ?? 'Course',
                        'progress' => (int) $e->progress_percent,
                        'progress_percent' => (int) $e->progress_percent,
                        'status' => $e->status,
                        'enrolledAt' => $e->enrolled_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                        'instructor_name' => $e->courseSection?->instructor?->user?->full_name ?? 'Faculty Member',
                        'lmsUrl' => '/student/courses/' . ($e->course?->code ?? 'CRS'),
                        'certificateUrl' => '/student/courses/' . ($e->course?->code ?? 'CRS') . '/certificate',
                    ])->all();

                    $enrollmentIds = $enrollmentRows->pluck('id')->all();
                    $totalAttendance = AttendanceRecord::query()->whereIn('enrollment_id', $enrollmentIds)->count();
                    if ($totalAttendance > 0) {
                        $presentCount = AttendanceRecord::query()->whereIn('enrollment_id', $enrollmentIds)->whereIn('status', ['present', 'late'])->count();
                        $attendanceRate = (int) round(($presentCount / $totalAttendance) * 100);
                    }

                    $attendanceLog = AttendanceRecord::query()
                        ->with(['enrollment.course', 'enrollment.courseSection'])
                        ->whereIn('enrollment_id', $enrollmentIds)
                        ->orderByDesc('session_date')
                        ->limit(25)
                        ->get()
                        ->map(static fn (AttendanceRecord $rec): array => [
                            'sessionDate' => $rec->session_date?->format('M d, Y') ?? 'N/A',
                            'courseCode' => $rec->enrollment?->course?->code ?? 'CRS',
                            'courseTitle' => $rec->enrollment?->course?->title ?? 'Course',
                            'sectionCode' => $rec->enrollment?->courseSection?->section_code ?? (($rec->enrollment?->course?->code ?? 'CRS') . '-A'),
                            'status' => $rec->status,
                            'remarks' => $rec->remarks ?? '',
                        ])->all();

                    $attendancePaginated = AttendanceRecord::query()
                        ->with(['enrollment.course', 'enrollment.courseSection'])
                        ->whereIn('enrollment_id', $enrollmentIds)
                        ->orderByDesc('session_date')
                        ->paginate(10, ['*'], 'att_page')
                        ->withQueryString()
                        ->through(static fn (AttendanceRecord $rec): array => [
                            'id' => $rec->id,
                            'sessionDate' => $rec->session_date?->format('M d, Y') ?? 'N/A',
                            'courseCode' => $rec->enrollment?->course?->code ?? 'CRS',
                            'courseTitle' => $rec->enrollment?->course?->title ?? 'Course',
                            'sectionCode' => $rec->enrollment?->courseSection?->section_code ?? (($rec->enrollment?->course?->code ?? 'CRS') . '-A'),
                            'status' => $rec->status,
                            'remarks' => $rec->remarks ?? '',
                        ]);
                }

                $courseIds = $enrollmentRows->pluck('course_id')->all();
                $sectionIds = $enrollmentRows->pluck('course_section_id')->filter()->values()->all();

                if ($sectionIds === [] && $courseIds !== []) {
                    $sectionIds = CourseSection::query()
                        ->whereIn('course_id', $courseIds)
                        ->pluck('id')
                        ->all();
                }

                if ($sectionIds === [] && $studentProfile->program_name) {
                    $progId = Program::query()->where('name', $studentProfile->program_name)->value('id');
                    if ($progId) {
                        $progCourseIds = Course::query()->where('program_id', $progId)->pluck('id')->all();
                        $sectionIds = CourseSection::query()->whereIn('course_id', $progCourseIds)->pluck('id')->all();
                    }
                }

                if ($sectionIds !== []) {
                    $slotModels = TimetableSlot::query()
                        ->with(['courseSection.course', 'courseSection.instructor.user', 'classroom'])
                        ->whereIn('course_section_id', $sectionIds)
                        ->orderBy('start_time')
                        ->get()
                        ->sortBy(fn (TimetableSlot $s): string => $s->day_order . '-' . $s->start_time)
                        ->values();

                    $weeklyTimetable = $slotModels->map(static fn (TimetableSlot $s): array => [
                        'day_of_week' => $s->day_of_week,
                        'timeRange' => $s->formatted_time_range,
                        'sessionType' => $s->session_type,
                        'sectionCode' => $s->courseSection?->section_code ?? 'SEC',
                        'courseTitle' => $s->courseSection?->course?->title ?? 'Course',
                        'roomCode' => $s->classroom?->code ?? 'TBA',
                        'roomName' => $s->classroom?->name ?? 'Classroom',
                        'instructorName' => $s->courseSection?->instructor?->user?->full_name ?? 'Faculty',
                        'deliveryMode' => $s->courseSection?->delivery_mode ?? 'Hybrid',
                        'notes' => $s->notes,
                    ])->all();
                }

                if ($courseIds !== []) {
                    $upcomingAssessments = Assessment::query()
                        ->with('course')
                        ->whereIn('course_id', $courseIds)
                        ->orderBy('due_at')
                        ->get()
                        ->map(static fn (Assessment $a): array => [
                            'course' => $a->course?->code ?? 'CRS',
                            'title' => $a->title,
                            'maxScore' => (float) $a->maximum_score,
                            'dueAt' => $a->due_at?->format('Y-m-d') ?? 'Flexible',
                        ])->all();

                    // Load published LMS Quizzes & Assignment Dropboxes with Student Completion Status
                    $quizzes = LmsQuiz::query()
                        ->with('course')
                        ->whereIn('course_id', $courseIds)
                        ->where('is_published', true)
                        ->orderBy('due_at')
                        ->get();

                    $quizAttemptsMap = LmsQuizAttempt::query()
                        ->where('student_id', $studentProfile->id)
                        ->whereIn('lms_quiz_id', $quizzes->pluck('id')->all())
                        ->whereNotNull('submitted_at')
                        ->orderBy('attempt_number')
                        ->get()
                        ->groupBy('lms_quiz_id');

                    foreach ($quizzes as $qz) {
                        $attemptsForQuiz = $quizAttemptsMap->get($qz->id, collect());
                        $attemptsUsed = $attemptsForQuiz->count();
                        $maxAttempts = max(1, (int) ($qz->max_attempts ?? 1));
                        $bestAttempt = $attemptsForQuiz->sortByDesc('final_score')->first();
                        $bestScore = $bestAttempt ? (float) $bestAttempt->final_score : null;

                        $statusLabel = 'Pending';
                        $badgeClass = 'badge-new';
                        if ($attemptsUsed > 0 && $bestAttempt) {
                            $statusLabel = $attemptsUsed < $maxAttempts
                                ? "Attempt {$attemptsUsed}/{$maxAttempts}"
                                : ($bestAttempt->status === 'overridden' ? 'Reviewed' : 'Completed');
                            $badgeClass = 'badge-approved';
                        } elseif ($qz->isHardLocked()) {
                            $statusLabel = 'Hard Locked';
                            $badgeClass = 'badge-denied';
                        } elseif ($qz->isPastDue()) {
                            $statusLabel = 'Past Due';
                            $badgeClass = 'badge-review';
                        }

                        $lmsActivities[] = [
                            'id' => $qz->id,
                            'type' => 'Timed Quiz',
                            'courseCode' => $qz->course?->code ?? 'CRS',
                            'courseTitle' => $qz->course?->title ?? 'Course',
                            'title' => $qz->title,
                            'dueAt' => $qz->due_at?->format('M d, Y H:i') ?? 'Flexible',
                            'cutoffPolicy' => ($qz->allow_late ? 'Late Flagged' : 'Hard Cutoff') . " · {$maxAttempts} Try Limit",
                            'statusLabel' => $statusLabel,
                            'badgeClass' => $badgeClass,
                            'scoreText' => $bestScore !== null
                                ? ($maxAttempts > 1 ? 'Best: ' : '') . number_format($bestScore, 1) . ' / ' . number_format((float) $qz->max_score, 0) . ' pts'
                                : 'Max ' . number_format((float) $qz->max_score, 0) . ' pts',
                            'actionUrl' => '/student/courses/' . ($qz->course?->code ?? 'CRS'),
                        ];
                    }

                    $assignments = LmsAssignment::query()
                        ->with('course')
                        ->whereIn('course_id', $courseIds)
                        ->orderBy('due_at')
                        ->get();

                    $submissionsMap = LmsAssignmentSubmission::query()
                        ->where('student_id', $studentProfile->id)
                        ->whereIn('lms_assignment_id', $assignments->pluck('id')->all())
                        ->get()
                        ->keyBy('lms_assignment_id');

                    foreach ($assignments as $asg) {
                        $sub = $submissionsMap->get($asg->id);
                        $statusLabel = 'Pending';
                        $badgeClass = 'badge-new';
                        if ($sub) {
                            $statusLabel = $sub->status === 'graded' ? 'Graded' : 'Submitted';
                            $badgeClass = $sub->status === 'graded' ? 'badge-approved' : 'badge-info';
                        } elseif ($asg->isHardLocked()) {
                            $statusLabel = 'Hard Locked';
                            $badgeClass = 'badge-denied';
                        } elseif ($asg->isPastDue()) {
                            $statusLabel = 'Past Due';
                            $badgeClass = 'badge-review';
                        }

                        $lmsActivities[] = [
                            'id' => $asg->id,
                            'type' => 'Dropbox',
                            'courseCode' => $asg->course?->code ?? 'CRS',
                            'courseTitle' => $asg->course?->title ?? 'Course',
                            'title' => $asg->title,
                            'dueAt' => $asg->due_at?->format('M d, Y H:i') ?? 'Flexible',
                            'cutoffPolicy' => $asg->allow_late ? 'Late Flagged' : 'Hard Cutoff',
                            'statusLabel' => $statusLabel,
                            'badgeClass' => $badgeClass,
                            'scoreText' => ($sub && $sub->score !== null)
                                ? number_format((float) $sub->score, 1) . ' / ' . number_format((float) $asg->max_score, 0) . ' pts'
                                : 'Max ' . number_format((float) $asg->max_score, 0) . ' pts',
                            'actionUrl' => '/student/courses/' . ($asg->course?->code ?? 'CRS'),
                        ];
                    }
                }

                $gradedResults = AssessmentResult::query()
                    ->with(['assessment.course'])
                    ->where('student_id', $studentProfile->id)
                    ->orderByDesc('graded_at')
                    ->get();

                $financeRecords = FinanceRecord::query()
                    ->with('paymentTransactions')
                    ->where('student_id', $studentProfile->id)
                    ->orderByDesc('created_at')
                    ->get();

                $financeSummary = $financeRecords->map(static fn (FinanceRecord $f): array => [
                    'id' => $f->id,
                    'invoiceNumber' => $f->invoice_number ?? 'Pending',
                    'invoice_number' => $f->invoice_number ?? 'Pending',
                    'currency' => $f->currency ?? 'USD',
                    'totalAmount' => (float) $f->total_amount,
                    'total_amount' => (float) $f->total_amount,
                    'amountPaid' => (float) $f->amount_paid,
                    'amount_paid' => (float) $f->amount_paid,
                    'balance' => (float) $f->balance,
                    'dueDate' => $f->due_date?->format('M d, Y') ?? 'Due in 30 days',
                    'due_date' => $f->due_date?->format('M d, Y') ?? 'Due in 30 days',
                    'status' => $f->status,
                    'transactions' => $f->paymentTransactions->map(static fn (PaymentTransaction $tx): array => [
                        'id' => $tx->id,
                        'reference' => $tx->transaction_reference,
                        'amount' => (float) $tx->amount,
                        'currency' => $tx->currency,
                        'channel' => $tx->channel,
                        'status' => $tx->status,
                        'paidAt' => $tx->paid_at?->format('M d, Y H:i') ?? $tx->created_at->format('M d, Y H:i'),
                        'receiptUrl' => '/student/receipt/' . $tx->transaction_reference,
                    ])->all(),
                ])->all();

                $studentTransactions = PaymentTransaction::query()
                    ->with('financeRecord')
                    ->where(function ($q) use ($studentProfile) {
                        $q->where('student_id', $studentProfile->id)
                          ->orWhereHas('financeRecord', fn ($f) => $f->where('student_id', $studentProfile->id));
                    })
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(static fn (PaymentTransaction $tx): array => [
                        'id' => $tx->id,
                        'reference' => $tx->transaction_reference,
                        'amount' => (float) $tx->amount,
                        'currency' => $tx->currency,
                        'channel' => $tx->channel,
                        'status' => $tx->status,
                        'date' => $tx->paid_at?->format('M d, Y H:i') ?? $tx->created_at->format('M d, Y H:i'),
                        'paidAt' => $tx->paid_at?->format('M d, Y H:i') ?? $tx->created_at->format('M d, Y H:i'),
                        'receiptUrl' => '/student/receipt/' . $tx->transaction_reference,
                    ]);

                $transactionsPaginated = PaymentTransaction::query()
                    ->with('financeRecord')
                    ->where(function ($q) use ($studentProfile) {
                        $q->where('student_id', $studentProfile->id)
                          ->orWhereHas('financeRecord', fn ($f) => $f->where('student_id', $studentProfile->id));
                    })
                    ->orderByDesc('created_at')
                    ->paginate(10, ['*'], 'tx_page')
                    ->withQueryString()
                    ->through(static fn (PaymentTransaction $tx): array => [
                        'id' => $tx->id,
                        'reference' => $tx->transaction_reference,
                        'amount' => (float) $tx->amount,
                        'currency' => $tx->currency,
                        'channel' => $tx->channel,
                        'status' => $tx->status,
                        'date' => $tx->paid_at?->format('M d, Y H:i') ?? $tx->created_at->format('M d, Y H:i'),
                        'paidAt' => $tx->paid_at?->format('M d, Y H:i') ?? $tx->created_at->format('M d, Y H:i'),
                        'receiptUrl' => '/student/receipt/' . $tx->transaction_reference,
                    ]);

                $supportTickets = WorkflowCase::query()
                    ->with('department')
                    ->where('source_type', 'student')
                    ->where('source_id', (string) $studentProfile->id)
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(static fn (WorkflowCase $tc): array => [
                        'id' => $tc->id,
                        'caseId' => $tc->case_id,
                        'ticket_number' => $tc->case_id,
                        'department' => $tc->department?->name ?? 'Student Services',
                        'title' => $tc->title,
                        'subject' => $tc->title,
                        'priority' => $tc->priority,
                        'status' => $tc->status,
                        'stage' => $tc->stage,
                        'date' => $tc->created_at?->format('M d, Y') ?? now()->format('M d, Y'),
                        'created_at' => $tc->created_at?->format('M d, Y') ?? now()->format('M d, Y'),
                    ])->all();

                $ticketsPaginated = WorkflowCase::query()
                    ->with('department')
                    ->where('source_type', 'student')
                    ->where('source_id', (string) $studentProfile->id)
                    ->orderByDesc('created_at')
                    ->paginate(8, ['*'], 'ticket_page')
                    ->withQueryString()
                    ->through(static fn (WorkflowCase $tc): array => [
                        'id' => $tc->id,
                        'caseId' => $tc->case_id,
                        'ticket_number' => $tc->case_id,
                        'department' => $tc->department?->name ?? 'Student Services',
                        'title' => $tc->title,
                        'subject' => $tc->title,
                        'priority' => $tc->priority,
                        'status' => $tc->status,
                        'stage' => $tc->stage,
                        'date' => $tc->created_at?->format('M d, Y') ?? now()->format('M d, Y'),
                        'created_at' => $tc->created_at?->format('M d, Y') ?? now()->format('M d, Y'),
                    ]);

                $transcriptSummary = app(TranscriptCalculatorService::class)->generateTranscript($studentProfile);

                // Compute Student Early Warning Alerts mirroring the Tutor's At-Risk Monitor
                if ($attendanceRate < 80) {
                    $studentRiskAlerts[] = "Your workstation attendance ({$attendanceRate}%) is below the 80% practical requirement for course certification.";
                }
                if ($avgProgress < 50 && count($enrollments) > 0) {
                    $studentRiskAlerts[] = "Your course progress ({$avgProgress}%) is behind schedule. Complete lab assignments to maintain eligibility for your certificate.";
                }
            }

            $portalNotifications = Notification::query()
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(20)
                ->get()
                ->map(static function (Notification $n): array {
                    $cleanedSubject = trim(preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', '', (string) $n->subject_name));
                    $lower = strtolower($cleanedSubject);
                    $category = 'academic';
                    if (str_contains($lower, 'announcement')) {
                        $category = 'announcement';
                    } elseif (str_contains($lower, 'maintenance') || str_contains($lower, 'alert') || str_contains($lower, 'sms')) {
                        $category = 'system';
                    } elseif (str_contains($lower, 'tuition') || str_contains($lower, 'bursary') || str_contains($lower, 'payment') || str_contains($lower, 'receipt')) {
                        $category = 'finance';
                    }

                    return [
                        'id' => $n->id,
                        'subject_name' => $cleanedSubject,
                        'message' => (string) $n->message,
                        'status' => (string) $n->status,
                        'category' => $category,
                        'created_at' => $n->created_at?->diffForHumans() ?? 'Recently',
                        'timestamp' => $n->created_at?->format('M d, H:i') ?? '',
                    ];
                })
                ->all();
            $unreadNotificationsCount = (int) Notification::query()
                ->where('user_id', $user->id)
                ->where('status', '!=', 'read')
                ->count();
        } catch (Throwable) {
            // Keep default metrics if database tables are empty
        }

        return array_merge($payload, [
            'studentProfile' => $studentProfile,
            'admissionLetterAvailable' => $studentProfile ? ($studentProfile->admission_notified_at !== null) : false,
            'admissionLetterUrl' => '/student/admission-letter/download',
            'enrollments' => $enrollments,
            'weeklyTimetable' => $weeklyTimetable,
            'teachingTimetableHeading' => 'My Weekly Teaching Timetable',
            'attendanceCaptureHeading' => 'Mobile 3-Tap Attendance Capture',
            'gradebookHeading' => 'Spreadsheet Gradebook Matrix',
            'atRiskMonitorTitle' => 'At-Risk Learner Early Warning Monitor',
            'manageGradebookTitle' => 'Manage Official Gradebook Assessments',
            'activeTermName' => $activeTermName,
            'transcriptSummary' => $transcriptSummary,
            'avgProgress' => $avgProgress,
            'attendanceRate' => $attendanceRate,
            'attendanceLog' => $attendanceLog,
            'attendancePaginated' => $attendancePaginated,
            'studentRiskAlerts' => $studentRiskAlerts,
            'lmsActivities' => $lmsActivities,
            'portalNotifications' => $portalNotifications,
            'recentNotifications' => $portalNotifications,
            'unreadNotificationsCount' => $unreadNotificationsCount,
            'upcomingAssessments' => $upcomingAssessments,
            'gradedResults' => $gradedResults,
            'financeSummary' => $financeSummary,
            'financeRecords' => $financeRecords,
            'studentTransactions' => $studentTransactions,
            'transactionsPaginated' => $transactionsPaginated,
            'paymentHistoryTitle' => 'Tuition Receipts & Payment History (All Channels)',
            'idCardTitle' => 'Digital Student Identity Card',
            'timetableHeading' => 'My Weekly Class Timetable',
            'supportTickets' => $supportTickets,
            'tickets' => $supportTickets,
            'ticketsPaginated' => $ticketsPaginated,
        ]);
    }

    public function student(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->buildStudentDataPackage($user, $request);
        $data['pageId'] = 'student';
        $data['activeSidebar'] = 'student';
        $data['title'] = 'Student Portal | SmartEdge Tech Academy';
        $data['headerTitle'] = 'Student Portal';
        $data['headerSubtitle'] = 'Workstation progress, timetable and academic overview';

        return Inertia::render('Student/Dashboard', $data);
    }

    public function studentCourses(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->buildStudentDataPackage($user, $request);
        $data['pageId'] = 'student-courses';
        $data['activeSidebar'] = 'courses';
        $data['title'] = 'Active Short Courses | SmartEdge Tech Academy';
        $data['headerTitle'] = 'Active Short Courses';
        $data['headerSubtitle'] = 'Hands-on practical tracks and LMS classroom launchpad';

        return Inertia::render('Student/Courses', $data);
    }

    public function studentTimetable(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->buildStudentDataPackage($user, $request);
        $data['pageId'] = 'student-timetable';
        $data['activeSidebar'] = 'timetable';
        $data['title'] = 'Weekly Lab Timetable | SmartEdge Tech Academy';
        $data['headerTitle'] = 'Weekly Lab Timetable';
        $data['headerSubtitle'] = 'Paynesville Campus workstation lab shifts and schedule';

        return Inertia::render('Student/Timetable', $data);
    }

    public function studentAttendance(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->buildStudentDataPackage($user, $request);
        $data['pageId'] = 'student-attendance';
        $data['activeSidebar'] = 'attendance';
        $data['title'] = 'Workstation Attendance | SmartEdge Tech Academy';
        $data['headerTitle'] = 'Workstation Attendance Ledger';
        $data['headerSubtitle'] = 'Track lab check-ins and maintain 80%+ certification compliance';

        return Inertia::render('Student/Attendance', $data);
    }

    public function studentActivities(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->buildStudentDataPackage($user, $request);
        $data['pageId'] = 'student-activities';
        $data['activeSidebar'] = 'activities';
        $data['title'] = 'Quizzes & Capstones | SmartEdge Tech Academy';
        $data['headerTitle'] = 'Practical Quizzes & Capstones';
        $data['headerSubtitle'] = 'Milestone dropboxes, time-bound quizzes, and submission feedback';

        return Inertia::render('Student/Activities', $data);
    }

    public function studentTuition(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->buildStudentDataPackage($user, $request);
        $data['pageId'] = 'student-tuition';
        $data['activeSidebar'] = 'tuition';
        $data['title'] = 'Tuition & Bursary Ledger | SmartEdge Tech Academy';
        $data['headerTitle'] = 'Tuition & Bursary Clearance';
        $data['headerSubtitle'] = 'Settlement ledger, instant MoMo checkout, and printable receipt vouchers';

        return Inertia::render('Student/Tuition', $data);
    }

    public function studentSupport(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $this->buildStudentDataPackage($user, $request);
        $data['pageId'] = 'student-support';
        $data['activeSidebar'] = 'support';
        $data['title'] = 'Student Services & Helpdesk | SmartEdge Tech Academy';
        $data['headerTitle'] = 'Student Services & Helpdesk';
        $data['headerSubtitle'] = 'Direct 2-way dialogue with advising, finance, and workstation lab staff';

        return Inertia::render('Student/Support', $data);
    }

    public function instructor(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();
        $payload = $this->buildOperationalPayload($user);

        $courses = [];
        $weeklyTimetable = [];
        $activeTermName = 'Term 1 (2026/2027)';
        $activeLearnersCount = 0;
        $attendanceRate = 91;
        $assessmentsCount = 0;
        $sections = collect();
        $activeSection = null;
        $sessionDate = (string) $request->query('session_date', now()->toDateString());
        $attendanceRoster = [];
        $gradebookAssessments = collect();
        $gradebookRows = [];
        $atRiskLearners = [];
        $portalNotifications = [];
        $unreadNotificationsCount = 0;

        try {
            $currentTerm = AcademicTerm::with('academicYear')->where('is_current', true)->first();
            if ($currentTerm) {
                $activeTermName = $currentTerm->code . ' · ' . $currentTerm->name;
            }

            $instructorProfile = InstructorProfile::query()->where('user_id', $user->id)->first();
            $isAdminFaculty = $user->hasAnyRole(['super_admin', 'academy_director', 'department_lead']);

            $courseQuery = Course::query()->withCount('enrollments')->where('status', 'active');
            if ($instructorProfile && ! $isAdminFaculty) {
                $courseQuery->where('instructor_id', $instructorProfile->id);
            } elseif (! $isAdminFaculty) {
                $courseQuery->whereRaw('1 = 0');
            }
            $courseRows = $courseQuery->get();

            $courses = $courseRows->map(static fn (Course $c): array => [
                'id' => $c->id,
                'code' => $c->code,
                'title' => $c->title,
                'status' => $c->status,
                'enrollmentsCount' => (int) $c->enrollments_count,
            ])->all();

            // Load Course Sections for Attendance & Gradebook
            $sectionQuery = CourseSection::query()
                ->with(['course.assessments', 'academicTerm', 'instructor.user'])
                ->withCount('enrollments')
                ->orderBy('section_code');

            if ($instructorProfile && ! $isAdminFaculty) {
                $sectionQuery->where(function ($q) use ($instructorProfile): void {
                    $q->where('instructor_id', $instructorProfile->id)
                        ->orWhereHas('course', function ($cq) use ($instructorProfile): void {
                            $cq->where('instructor_id', $instructorProfile->id);
                        });
                });
            } elseif (! $isAdminFaculty) {
                $sectionQuery->whereRaw('1 = 0');
            }
            $sections = $sectionQuery->get();

            $requestedSectionId = (int) $request->query('section_id', 0);
            if ($requestedSectionId > 0) {
                $activeSection = $sections->firstWhere('id', $requestedSectionId);
            }
            if (! $activeSection) {
                // Prefer a section that has enrollments so the roster & gradebook are immediately populated
                $activeSection = $sections->firstWhere('enrollments_count', '>', 0) ?? $sections->first();
            }

            if ($activeSection && $activeSection->course) {
                $activeCourse = $activeSection->course;
                $gradebookAssessments = $activeCourse->assessments()->orderBy('id')->get();

                $sectionEnrollments = CourseEnrollment::query()
                    ->with('student')
                    ->where('course_id', $activeCourse->id)
                    ->where(function ($q) use ($activeSection): void {
                        $q->where('course_section_id', $activeSection->id)
                            ->orWhereNull('course_section_id');
                    })
                    ->orderBy('id')
                    ->get();

                $enrollmentIds = $sectionEnrollments->pluck('id')->all();
                $studentIds = $sectionEnrollments->pluck('student_id')->all();

                $existingAttendance = AttendanceRecord::query()
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->where('session_date', $sessionDate)
                    ->get()
                    ->keyBy('enrollment_id');

                $allAttendanceByEnrollment = AttendanceRecord::query()
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->get()
                    ->groupBy('enrollment_id');

                foreach ($sectionEnrollments as $enr) {
                    $stu = $enr->student;
                    if (! $stu) {
                        continue;
                    }
                    $attRecord = $existingAttendance->get($enr->id);
                    $history = $allAttendanceByEnrollment->get($enr->id, collect());
                    $totalSess = $history->count();
                    $presSess = $history->whereIn('status', ['present', 'late'])->count();
                    $stuAttRate = $totalSess > 0 ? (int) round(($presSess / $totalSess) * 100) : 100;

                    $attendanceRoster[] = [
                        'enrollment_id' => $enr->id,
                        'student_id' => $stu->id,
                        'student_number' => $stu->student_number,
                        'full_name' => $stu->full_name,
                        'cohort' => $stu->cohort ?? '2026 Cohort B',
                        'status' => $attRecord?->status ?? 'present',
                        'remarks' => $attRecord?->remarks ?? '',
                        'is_recorded' => $attRecord !== null,
                        'attendance_rate' => $stuAttRate,
                        'progress_percent' => (int) $enr->progress_percent,
                    ];
                }

                // Gradebook matrix rows
                $existingResults = AssessmentResult::query()
                    ->whereIn('student_id', $studentIds)
                    ->whereIn('assessment_id', $gradebookAssessments->pluck('id')->all())
                    ->get()
                    ->groupBy('student_id');

                $transcriptCalc = app(TranscriptCalculatorService::class);
                $totalCourseMax = (float) $gradebookAssessments->sum('maximum_score');
                if ($totalCourseMax <= 0) {
                    $totalCourseMax = 100.0;
                }

                foreach ($sectionEnrollments as $enr) {
                    $stu = $enr->student;
                    if (! $stu) {
                        continue;
                    }
                    $stuResults = $existingResults->get($stu->id, collect())->keyBy('assessment_id');
                    $scoresMap = [];
                    $earnedTotal = 0.0;
                    $hasAnyScore = false;

                    foreach ($gradebookAssessments as $ass) {
                        $res = $stuResults->get($ass->id);
                        $scoreVal = $res?->score !== null ? (float) $res->score : null;
                        if ($scoreVal !== null) {
                            $earnedTotal += $scoreVal;
                            $hasAnyScore = true;
                        }
                        $scoresMap[$ass->id] = [
                            'score' => $scoreVal,
                            'feedback' => $res?->feedback ?? '',
                        ];
                    }

                    $pct = $hasAnyScore ? round(($earnedTotal / $totalCourseMax) * 100.0, 1) : null;
                    $eval = $pct !== null ? $transcriptCalc->evaluatePercentage($pct) : ['letter' => 'IP', 'gpa_points' => 0.0, 'remark' => 'In Progress'];

                    $gradebookRows[] = [
                        'student_id' => $stu->id,
                        'student_number' => $stu->student_number,
                        'full_name' => $stu->full_name,
                        'scores' => $scoresMap,
                        'earned_total' => round($earnedTotal, 2),
                        'max_total' => $totalCourseMax,
                        'percentage' => $pct,
                        'letter_grade' => $eval['letter'],
                        'gpa_points' => $eval['gpa_points'],
                        'remark' => $eval['remark'],
                    ];

                    // Evaluate Early Warning At-Risk Flags
                    $attInfo = collect($attendanceRoster)->firstWhere('student_id', $stu->id);
                    $stuAttRate = (int) ($attInfo['attendance_rate'] ?? 100);
                    $stuProgress = (int) $enr->progress_percent;
                    $riskReasons = [];

                    if ($stuAttRate < 85) {
                        $riskReasons[] = "Low Attendance ({$stuAttRate}% < 85%)";
                    }
                    if ($stuProgress < 40) {
                        $riskReasons[] = "Stalled LMS Progress ({$stuProgress}%)";
                    }
                    if ($pct !== null && $pct < 60.0) {
                        $riskReasons[] = "Academic Grade Alert ({$pct}% · {$eval['letter']})";
                    }

                    if ($riskReasons !== []) {
                        $atRiskLearners[] = [
                            'student_id' => $stu->id,
                            'student_number' => $stu->student_number,
                            'full_name' => $stu->full_name,
                            'cohort' => $stu->cohort ?? '2026 Cohort B',
                            'attendance_rate' => $stuAttRate,
                            'progress_percent' => $stuProgress,
                            'percentage' => $pct,
                            'letter_grade' => $eval['letter'],
                            'reasons' => $riskReasons,
                        ];
                    }
                }
            }

            $slotQuery = TimetableSlot::query()
                ->with(['courseSection.course', 'courseSection.instructor.user', 'classroom']);

            if ($instructorProfile) {
                $slotQuery->whereHas('courseSection', function ($q) use ($instructorProfile): void {
                    $q->where('instructor_id', $instructorProfile->id);
                });
            }

            $slotModels = $slotQuery->orderBy('start_time')
                ->get()
                ->sortBy(fn (TimetableSlot $s): string => $s->day_order . '-' . $s->start_time)
                ->values();

            $weeklyTimetable = $slotModels->map(static fn (TimetableSlot $s): array => [
                'day_of_week' => $s->day_of_week,
                'timeRange' => $s->formatted_time_range,
                'sessionType' => $s->session_type,
                'sectionCode' => $s->courseSection?->section_code ?? 'SEC',
                'courseTitle' => $s->courseSection?->course?->title ?? 'Course',
                'roomCode' => $s->classroom?->code ?? 'TBA',
                'roomName' => $s->classroom?->name ?? 'Classroom',
                'instructorName' => $s->courseSection?->instructor?->user?->full_name ?? 'Faculty',
                'deliveryMode' => $s->courseSection?->delivery_mode ?? 'Hybrid',
                'notes' => $s->notes,
            ])->all();

            $activeLearnersCount = (int) StudentProfile::query()->where('status', 'active')->count();
            $assessmentsCount = (int) Assessment::query()->count();

            $totalAttendance = AttendanceRecord::query()->count();
            if ($totalAttendance > 0) {
                $presentCount = AttendanceRecord::query()->whereIn('status', ['present', 'late'])->count();
                $attendanceRate = (int) round(($presentCount / $totalAttendance) * 100);
            }

            $portalNotifications = Notification::query()
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(20)
                ->get()
                ->map(static function (Notification $n): array {
                    $cleanedSubject = trim(preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', '', (string) $n->subject_name));
                    $lower = strtolower($cleanedSubject);
                    $category = 'academic';
                    if (str_contains($lower, 'announcement')) {
                        $category = 'announcement';
                    } elseif (str_contains($lower, 'maintenance') || str_contains($lower, 'alert') || str_contains($lower, 'sms')) {
                        $category = 'system';
                    } elseif (str_contains($lower, 'tuition') || str_contains($lower, 'bursary') || str_contains($lower, 'payment') || str_contains($lower, 'receipt')) {
                        $category = 'finance';
                    }

                    return [
                        'id' => $n->id,
                        'subject_name' => $cleanedSubject,
                        'message' => (string) $n->message,
                        'status' => (string) $n->status,
                        'category' => $category,
                        'created_at' => $n->created_at?->diffForHumans() ?? 'Recently',
                        'timestamp' => $n->created_at?->format('M d, H:i') ?? '',
                    ];
                })
                ->all();
            $unreadNotificationsCount = (int) Notification::query()
                ->where('user_id', $user->id)
                ->where('status', '!=', 'read')
                ->count();
        } catch (Throwable) {
            // Keep default metrics if database tables are empty
        }

        $data = array_merge($payload, [
            'pageId' => 'instructor',
            'activeSidebar' => 'instructor',
            'courses' => $courses,
            'sections' => $sections,
            'activeSection' => $activeSection,
            'sessionDate' => $sessionDate,
            'attendanceRoster' => $attendanceRoster,
            'gradebookAssessments' => $gradebookAssessments,
            'gradebookRows' => $gradebookRows,
            'atRiskLearners' => $atRiskLearners,
            'portalNotifications' => $portalNotifications,
            'unreadNotificationsCount' => $unreadNotificationsCount,
            'weeklyTimetable' => $weeklyTimetable,
            'teachingTimetableHeading' => 'My Weekly Teaching Timetable',
            'attendanceCaptureHeading' => 'Mobile 3-Tap Attendance Capture',
            'gradebookHeading' => 'Spreadsheet Gradebook Matrix',
            'atRiskMonitorTitle' => 'At-Risk Learner Early Warning Monitor',
            'manageGradebookTitle' => 'Manage Official Gradebook Assessments',
            'activeTermName' => $activeTermName,
            'activeLearnersCount' => $activeLearnersCount ?: 86,
            'attendanceRate' => $attendanceRate,
            'assessmentsCount' => $assessmentsCount ?: 12,
            'title' => 'Instructor Portal | SmartEdge Tech Academy',
            'headerTitle' => 'Instructor Dashboard',
            'headerSubtitle' => 'Teaching delivery, mobile attendance capture, and interactive gradebook',
        ]);

        return Inertia::render('Instructor/Dashboard', $data);
    }

    public function secureData(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('viewAny', WorkflowCase::class)) {
            return response()->json([
                'ok' => true,
                'session' => $user->toSessionPayload(),
                'secureLoaded' => true,
                'staff' => [],
                'assignments' => [],
                'cases' => [],
                'managementRights' => [],
            ]);
        }

        try {
            $payload = $this->buildOperationalPayload($user);

            return response()->json([
                'ok' => true,
                'session' => $payload['userSession'],
                'secureLoaded' => true,
                'departments' => $payload['departments'],
                'staff' => $payload['staff'],
                'assignments' => $payload['assignments'],
                'cases' => $payload['cases'],
                'managementRights' => $payload['managementRights'],
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'error' => 'Secure dashboard data is unavailable until the database is configured.',
            ], 503);
        }
    }

    private function buildOperationalPayload(User $user, bool $forceAllDepartments = false, ?string $focusDepartmentSlug = null): array
    {
        $role = $user->primaryRoleSlug();
        $allDepartments = $forceAllDepartments
            || $user->can('viewAll', Department::class)
            || in_array($role, ['student', 'instructor'], true);

        $deptSlug = $user->primaryDepartmentSlug();

        $deptQuery = Department::query()
            ->withCount([
                'workflowCases as computed_open_cases' => static function ($q): void {
                    $q->whereNotIn('status', ['Approved', 'Denied', 'Closed']);
                },
                'workflowCases as computed_pending_cases' => static function ($q): void {
                    $q->where('status', 'Pending');
                },
            ])
            ->orderBy('category')
            ->orderBy('name');

        if (! $allDepartments && $deptSlug) {
            $deptQuery->where('slug', $deptSlug);
        }

        $deptModels = $deptQuery->get();
        $departments = $deptModels->map(static fn (Department $d): array => [
            'id' => $d->id,
            'slug' => $d->slug,
            'name' => $d->name,
            'category' => $d->category,
            'leadPosition' => $d->lead_position,
            'email' => $d->email,
            'image' => $d->image ?: 'academic-affairs-2026.webp',
            'mission' => $d->mission ?? '',
            'functions' => $d->functions_json ?? [],
            'openCases' => (int) ($d->computed_open_cases ?? $d->open_cases),
            'pending' => (int) ($d->computed_pending_cases ?? $d->pending_cases),
            'serviceLevel' => (int) $d->service_level,
            'portalStatus' => $d->portal_status,
            'health' => (int) $d->health,
        ])->all();

        $deptIds = $deptModels->pluck('id')->all();
        $staff = [];
        $assignments = [];
        $cases = [];

        if ($deptIds !== [] && $user->can('viewAny', WorkflowCase::class)) {
            $staffModels = StaffProfile::query()
                ->whereHas('assignments', static function ($q) use ($deptIds): void {
                    $q->whereIn('department_id', $deptIds)->where('status', 'active');
                })
                ->orderBy('full_name')
                ->get();

            if ($user->can('manage', DepartmentAssignment::class)) {
                $staffModels = StaffProfile::query()->where('status', 'Active')->orderBy('full_name')->get();
            }

            $staff = $staffModels->map(static fn (StaffProfile $s): array => [
                'id' => $s->staff_id,
                'name' => $s->full_name,
                'position' => $s->position,
                'department' => $s->department_name,
                'email' => $s->email,
                'bio' => $s->bio ?? '',
                'status' => $s->status,
                'supervisor' => $s->supervisor ?? '',
                'photo' => $s->photo ?: 'campus-collaboration.webp',
            ])->all();

            $assignmentModels = DepartmentAssignment::query()
                ->with(['department', 'assignedByUser', 'staff'])
                ->whereIn('department_id', $deptIds)
                ->where('status', 'active')
                ->get();

            $assignments = $assignmentModels->map(static fn (DepartmentAssignment $a): array => [
                'department' => $a->department?->slug ?? '',
                'departmentName' => $a->department?->name ?? '',
                'staffId' => $a->staff_id,
                'staff' => $a->staff ? [
                    'id' => $a->staff->staff_id,
                    'name' => $a->staff->full_name,
                    'position' => $a->staff->position,
                    'photo' => $a->staff->photo ?: 'campus-collaboration.webp',
                ] : null,
                'assignedRole' => $a->assigned_role,
                'assignmentType' => $a->assignment_type,
                'assignedBy' => $a->assignedByUser?->full_name ?? ($a->assigned_by_name ?: 'Academy Director'),
                'assignedAt' => $a->assigned_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
            ])->all();

            $caseQuery = WorkflowCase::query()
                ->with(['department', 'assignedStaff', 'application.studentProfile', 'application.financeRecord'])
                ->withCount('notes')
                ->whereIn('department_id', $deptIds);

            if ($role === 'super_admin') {
                $caseQuery->where('confidentiality', 'standard');
            } elseif ($role === 'admissions_leadership') {
                $caseQuery->whereHas('department', static function ($q): void {
                    $q->where('slug', 'admissions-enrollment');
                });
            }

            if ($focusDepartmentSlug !== null && $focusDepartmentSlug !== '') {
                $aliasSlug = match ($focusDepartmentSlug) {
                    'helpdesk-technology' => 'it-helpdesk',
                    'it-helpdesk' => 'helpdesk-technology',
                    'registrar-records' => 'registration-records',
                    'registration-records' => 'registrar-records',
                    default => null,
                };
                $caseQuery->whereHas('department', static function ($q) use ($focusDepartmentSlug, $aliasSlug): void {
                    $q->where('slug', $focusDepartmentSlug);
                    if ($aliasSlug !== null) {
                        $q->orWhere('slug', $aliasSlug);
                    }
                });
            }

            $caseModels = $caseQuery->orderByDesc('updated_at')->take(100)->get();
            $cases = $caseModels->map(static function (WorkflowCase $c): array {
                $isApp = $c->source_type === 'application' && $c->application !== null;
                $app = $isApp ? $c->application : null;
                $student = $app?->studentProfile;
                $finance = $app?->financeRecord;

                return [
                    'id' => $c->case_id,
                    'department' => $c->department?->slug ?? '',
                    'departmentName' => $c->department?->name ?? '',
                    'title' => $c->title,
                    'requester' => $c->requester_type,
                    'status' => $c->status,
                    'stage' => $c->stage,
                    'assigned' => $c->assignedStaff?->full_name ?? ($c->assigned_name ?: 'Unassigned'),
                    'assignedStaffId' => $c->assigned_staff_id,
                    'priority' => $c->priority,
                    'decisionReason' => $c->decision_reason,
                    'updated' => $c->updated_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                    'sourceType' => $c->source_type,
                    'isApplication' => $isApp,
                    'applicationReference' => $app?->application_reference,
                    'isEnrolled' => $student !== null,
                    'studentNumber' => $student?->student_number,
                    'hasTemporaryPassword' => ! empty($student?->temporary_password),
                    'tuitionInvoice' => $finance?->invoice_number,
                    'tuitionAmount' => (float) ($finance?->total_amount ?? 0),
                    'currency' => $finance?->currency ?? 'USD',
                    'isSlaBreached' => $c->isSlaBreached(),
                    'notesCount' => (int) ($c->notes_count ?? 0),
                ];
            })->all();
        }

        return [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'departments' => $departments,
            'staff' => $staff,
            'assignments' => $assignments,
            'cases' => $cases,
            'managementRights' => config('smartedge.management_rights', []),
        ];
    }
}
