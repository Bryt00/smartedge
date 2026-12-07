<?php

declare(strict_types=1);

use App\Http\Controllers\AdmissionLetterController;
use App\Http\Controllers\AdmissionsController;
use App\Http\Controllers\AdmissionStatusTrackerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CohortManagerController;
use App\Http\Controllers\CommunicationHubController;
use App\Http\Controllers\CredentialVerificationController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FinanceWorkspaceController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InstructorWorkspaceController;
use App\Http\Controllers\IntakeController;
use App\Http\Controllers\LmsWorkspaceController;
use App\Http\Controllers\MomoPaymentController;
use App\Http\Controllers\PortalDashboardController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SecurityHardeningController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffAssignmentController;
use App\Http\Controllers\StaffWorkspaceController;
use App\Http\Controllers\StudentWorkspaceController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\WorkflowCaseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Website Routes (Clean Canonical URLs + 301 Redirects)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'home'])->name('public.home');
Route::redirect('/index.html', '/', 301);

Route::get('/programs', [PublicController::class, 'programs'])->name('public.programs');
Route::redirect('/programs.html', '/programs', 301);
Route::get('/courses', [PublicController::class, 'programs'])->name('public.courses');
Route::redirect('/courses.html', '/courses', 301);

Route::get('/portals', [PublicController::class, 'portals'])->name('public.portals');
Route::redirect('/portals.html', '/portals', 301);

Route::get('/apply', [PublicController::class, 'apply'])->name('public.apply');
Route::redirect('/apply.html', '/apply', 301);

Route::get('/contact', [PublicController::class, 'contact'])->name('public.contact');
Route::redirect('/contact.html', '/contact', 301);

// Public Official Institutional Policies & Governance
Route::get('/policies', [PublicController::class, 'policies'])->name('public.policies');
Route::redirect('/policies.html', '/policies', 301);
Route::get('/privacy', function () { return redirect('/policies#privacy'); })->name('public.privacy');
Route::get('/terms', function () { return redirect('/policies#terms'); })->name('public.terms');

// Public Self-Service Admissions Status & Offer Letter Tracker (Rate-limited against brute-force enumeration)
Route::middleware('throttle:20,1')->group(function (): void {
    Route::get('/admissions/status', [AdmissionStatusTrackerController::class, 'show'])->name('admissions.status');
    Route::get('/track', [AdmissionStatusTrackerController::class, 'show']);
    Route::get('/api/admissions/status-check', [AdmissionStatusTrackerController::class, 'checkApi'])->name('admissions.status.api');
    Route::post('/admissions/status/reupload', [AdmissionStatusTrackerController::class, 'reupload'])->name('admissions.status.reupload');
    Route::get('/admissions/status/letter/download', [AdmissionLetterController::class, 'downloadFromApplicantPortal'])->name('admissions.status.letter.download');
});

// Public Credential Verification Endpoint
Route::get('/verify', function () {
    return redirect('/#verify-demo');
})->name('public.verify');
Route::get('/verify-credential/{studentNumber}', [CredentialVerificationController::class, 'verify'])->name('credential.verify');

// MTN MoMo Webhook
Route::post('/api/momo/callback', [MomoPaymentController::class, 'callback'])->middleware('throttle:60,1');

/*
|--------------------------------------------------------------------------
| Public Intake Form Submissions
|--------------------------------------------------------------------------
*/
Route::post('/apply', [IntakeController::class, 'submitApplication'])->name('intake.application');
Route::post('/api/application', [IntakeController::class, 'submitApplication']);
Route::post('/api/application.php', [IntakeController::class, 'submitApplication']);

Route::post('/contact', [IntakeController::class, 'submitContact'])->name('intake.contact');
Route::post('/api/contact', [IntakeController::class, 'submitContact']);
Route::post('/api/contact.php', [IntakeController::class, 'submitContact']);

/*
|--------------------------------------------------------------------------
| Authentication & System Endpoints (Unified Entry Point)
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Legacy portal URL 301 redirects to canonical /login
Route::redirect('/portal-management', '/login?portal=management', 301)->name('auth.management');
Route::redirect('/portal-management.html', '/login?portal=management', 301);
Route::redirect('/portal-student', '/login?portal=student', 301)->name('auth.student');
Route::redirect('/portal-student.html', '/login?portal=student', 301);
Route::redirect('/portal-instructor', '/login?portal=instructor', 301)->name('auth.instructor');
Route::redirect('/portal-instructor.html', '/login?portal=instructor', 301);

Route::post('/api/login', [AuthController::class, 'login'])->name('api.login');
Route::post('/api/login.php', [AuthController::class, 'login']);

Route::post('/api/logout', [AuthController::class, 'logout'])->name('api.logout');
Route::post('/api/logout.php', [AuthController::class, 'logout']);

// Self-Service Password Reset & 2FA Login Challenge
Route::get('/forgot-password', [SecurityHardeningController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [SecurityHardeningController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [SecurityHardeningController::class, 'showResetPassword'])->name('password.reset.form');
Route::post('/reset-password', [SecurityHardeningController::class, 'resetPassword'])->name('password.update');

Route::get('/mfa-challenge', [SecurityHardeningController::class, 'showMfaChallenge'])->name('security.mfa.challenge');
Route::post('/mfa-challenge', [SecurityHardeningController::class, 'verifyMfaChallenge'])->middleware('throttle:6,1')->name('security.mfa.verify');

Route::get('/api/health', [HealthController::class, 'check'])->name('api.health');
Route::redirect('/api/health.php', '/api/health', 301);

/*
|--------------------------------------------------------------------------
| Protected Portal Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'portal.auth'])->group(function (): void {
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('auth.change-password');
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/api/change-password', [AuthController::class, 'changePassword']);
    Route::post('/api/change-password.php', [AuthController::class, 'changePassword']);

    // TOTP Two-Factor Authentication (MFA) Setup & Management
    Route::get('/workspace/security/mfa', [SecurityHardeningController::class, 'showMfaSetup'])->name('security.mfa.setup');
    Route::post('/workspace/security/mfa/enable', [SecurityHardeningController::class, 'enableMfa'])->name('security.mfa.enable');
    Route::post('/workspace/security/mfa/disable', [SecurityHardeningController::class, 'disableMfa'])->name('security.mfa.disable');

    // Central Command Dashboard
    Route::get('/dashboard', [PortalDashboardController::class, 'dashboard'])->name('dashboard');
    Route::redirect('/dashboard.php', '/dashboard', 301);
    Route::redirect('/portal', '/dashboard', 301)->name('portal.central');
    Route::redirect('/portal.php', '/dashboard', 301);

    Route::redirect('/management', '/workspace', 301)->name('portal.management');
    Route::redirect('/management.php', '/workspace', 301);

    // Unified Staff Workspace & Operations
    Route::get('/workspace', [StaffWorkspaceController::class, 'index'])->name('workspace.index');
    Route::redirect('/workspace.php', '/workspace', 301);

    // Institutional Audit Trail & System Logs
    Route::get('/workspace/audit', [StaffWorkspaceController::class, 'audit'])->name('workspace.audit');
    Route::redirect('/workspace/audit.php', '/workspace/audit', 301);
    Route::redirect('/workspace/system-logs', '/workspace/audit', 301);
    Route::redirect('/admin/logs', '/workspace/audit', 301);
    Route::redirect('/admin/system-logs', '/workspace/audit', 301);
    Route::redirect('/admin', '/workspace', 301);

    // Institutional Executive Summary Report & User Account Management
    Route::get('/workspace/executive-summary', [StaffWorkspaceController::class, 'executiveSummary'])->name('workspace.executive-summary');
    Route::redirect('/workspace/executive-summary.php', '/workspace/executive-summary', 301);
    Route::post('/workspace/users/{user}/toggle-status', [StaffWorkspaceController::class, 'toggleUserStatus'])->name('workspace.users.toggle-status');
    Route::post('/workspace/users/{user}/status', [StaffWorkspaceController::class, 'toggleUserStatus'])->name('workspace.users.status');
    Route::post('/workspace/students/{student}/status', [StaffWorkspaceController::class, 'transitionStudentStatus'])->name('workspace.students.transition-status');

    // Academic Scheduling & Timetable Builder
    Route::get('/workspace/timetable', [TimetableController::class, 'index'])->name('workspace.timetable');
    Route::redirect('/workspace/timetable.php', '/workspace/timetable', 301);
    Route::post('/workspace/timetable/slots', [TimetableController::class, 'storeSlot'])->name('workspace.timetable.slots.store');
    Route::delete('/workspace/timetable/slots/{slot}', [TimetableController::class, 'destroySlot'])->name('workspace.timetable.slots.destroy');
    Route::post('/workspace/timetable/sections', [TimetableController::class, 'storeSection'])->name('workspace.timetable.sections.store');
    Route::post('/workspace/timetable/classrooms', [TimetableController::class, 'storeClassroom'])->name('workspace.timetable.classrooms.store');

    // Secure Document Retrieval
    Route::get('/workspace/documents/{document}', [DocumentController::class, 'show'])->name('workspace.documents.show');

    // Institutional Communication Hub & Broadcast Center
    Route::get('/workspace/communications', [CommunicationHubController::class, 'index'])->name('workspace.communications.index');
    Route::post('/workspace/communications/broadcast', [CommunicationHubController::class, 'store'])->name('workspace.communications.broadcast');
    Route::delete('/workspace/communications/broadcasts/{broadcast}', [CommunicationHubController::class, 'destroy'])->name('workspace.communications.destroy');
    Route::post('/workspace/communications/test-sms', [CommunicationHubController::class, 'testSms'])->name('workspace.communications.test-sms');
    Route::post('/workspace/announcements/{broadcast}/dismiss', [CommunicationHubController::class, 'dismiss'])->name('workspace.announcements.dismiss');

    Route::get('/api/secure-data', [PortalDashboardController::class, 'secureData'])->name('api.secure-data');
    Route::redirect('/api/secure-data.php', '/api/secure-data', 301);

    // Role 1: Super Administrator
    Route::middleware('portal.role:super_admin,academy_director')->group(function (): void {
        Route::get('/super-admin', [PortalDashboardController::class, 'superAdmin'])->name('portal.super-admin');
        Route::redirect('/super-admin.php', '/super-admin', 301);

        // Staff Account Provisioning ({firstname}.{lastname}@{domain}) & One-Time Passwords
        Route::post('/workspace/staff', [StaffWorkspaceController::class, 'storeStaff'])->name('workspace.staff.store');
        Route::post('/workspace/staff/preview-email', [StaffWorkspaceController::class, 'previewStaffEmail'])->name('workspace.staff.preview-email');
        Route::post('/workspace/users/{user}/reset-temp-password', [StaffWorkspaceController::class, 'issueTemporaryPassword'])->name('workspace.users.reset-temp-password');

        // Institutional Settings & Policies
        Route::get('/workspace/settings', [SettingController::class, 'index'])->name('workspace.settings');
        Route::post('/workspace/settings', [SettingController::class, 'update'])->name('workspace.settings.update');
        Route::post('/workspace/settings/test-ai', [SettingController::class, 'testAi'])->name('workspace.settings.test-ai');
    });

    // Role 2: Academy Director
    Route::middleware('portal.role:academy_director')->group(function (): void {
        Route::get('/academy-director', [PortalDashboardController::class, 'academyDirector'])->name('portal.academy-director');
        Route::redirect('/academy-director.php', '/academy-director', 301);
    });

    // Role 3: Admissions & Enrollment Leadership
    Route::middleware('portal.role:admissions_leadership,academy_director,super_admin')->group(function (): void {
        Route::get('/admissions-control', [PortalDashboardController::class, 'admissionsControl'])->name('portal.admissions-control');
        Route::redirect('/admissions-control.php', '/admissions-control', 301);

        Route::get('/api/admissions/applications', [AdmissionsController::class, 'index'])->name('api.admissions.index');
        Route::get('/api/admissions/applications/{reference}', [AdmissionsController::class, 'show'])->name('api.admissions.show');
        Route::post('/api/admissions/admit/{reference}', [AdmissionsController::class, 'admit'])->name('api.admissions.admit');
        Route::post('/api/admissions/deny/{reference}', [AdmissionsController::class, 'deny'])->name('api.admissions.deny');
        Route::post('/admissions/applications/{application}/admit', [AdmissionsController::class, 'admitDirect'])->name('admissions.admit');
        Route::post('/admissions/applications/{application}/deny', [AdmissionsController::class, 'denyDirect'])->name('admissions.deny');
        Route::post('/admissions/applications/{application}/notes', [AdmissionsController::class, 'updateNotes'])->name('admissions.notes');
        Route::post('/admissions/documents/{document}/verify', [DocumentController::class, 'verify'])->name('admissions.documents.verify');
        Route::post('/admissions/documents/{document}/reject', [DocumentController::class, 'reject'])->name('admissions.documents.reject');
        Route::get('/api/admissions/credentials/{studentNumber}', [AdmissionsController::class, 'credentials'])->name('api.admissions.credentials');

        // Official Admission Letter Template & Index Number Format Management
        Route::post('/admissions/letter-template', [AdmissionLetterController::class, 'storeTemplate'])->name('admissions.letter-template.store');
        Route::delete('/admissions/letter-template', [AdmissionLetterController::class, 'destroyTemplate'])->name('admissions.letter-template.destroy');
        Route::get('/admissions/letter-template/sample-docx', [AdmissionLetterController::class, 'downloadSampleDocx'])->name('admissions.letter-template.sample');
        Route::get('/admissions/letter-template/preview', [AdmissionLetterController::class, 'previewTemplate'])->name('admissions.letter-template.preview');
        Route::post('/admissions/applications/{application}/resend-offer', [AdmissionLetterController::class, 'resendOfferEmail'])->name('admissions.resend-offer');

        // Cohort & Intake Quota Management
        Route::get('/workspace/cohorts', [CohortManagerController::class, 'index'])->name('workspace.cohorts');
        Route::post('/workspace/cohorts/generate-code', [CohortManagerController::class, 'generateCode'])->name('cohorts.generate_code');
        Route::post('/workspace/cohorts', [CohortManagerController::class, 'store'])->name('cohorts.store');
        Route::put('/workspace/cohorts/{cohort}', [CohortManagerController::class, 'update'])->name('cohorts.update');
        Route::delete('/workspace/cohorts/{cohort}', [CohortManagerController::class, 'destroy'])->name('cohorts.destroy');
        Route::post('/workspace/cohorts/{cohort}/capacity', [CohortManagerController::class, 'adjustCohortCapacity'])->name('cohorts.capacity');
        Route::post('/workspace/programs/{program}/capacity', [CohortManagerController::class, 'adjustProgramCapacity'])->name('programs.capacity');
        Route::post('/workspace/applications/{application}/promote-waitlist', [CohortManagerController::class, 'promoteWaitlisted'])->name('applications.promote-waitlist');
    });

    // Department & Finance Portals
    Route::middleware('portal.role:super_admin,academy_director,admissions_leadership,department_lead,department_officer,finance')->group(function (): void {
        Route::get('/department', [PortalDashboardController::class, 'department'])->name('portal.department');
        Route::redirect('/department.php', '/department', 301);

        Route::get('/finance', [PortalDashboardController::class, 'finance'])->name('portal.finance');
        Route::redirect('/finance.php', '/finance', 301);
        Route::post('/finance/manual-payment', [FinanceWorkspaceController::class, 'manualPayment'])->name('finance.manual-payment');
        Route::post('/finance/adjust-invoice', [FinanceWorkspaceController::class, 'adjustInvoice'])->name('finance.adjust-invoice');
        Route::get('/finance/export-transactions', [FinanceWorkspaceController::class, 'exportTransactionsCsv'])->name('finance.export-transactions');
    });

    // Official Academic Transcript & Admission Letter (Accessible by student owner or authorized academic/admissions staff)
    Route::get('/student/admission-letter/download', [AdmissionLetterController::class, 'downloadFromStudentPortal'])->name('student.admission-letter.download');
    Route::get('/student/transcript', [InstructorWorkspaceController::class, 'showTranscript'])->name('student.transcript');
    Route::get('/workspace/transcript/{studentNumber}', [InstructorWorkspaceController::class, 'showTranscript'])->name('academic.transcript.student');

    // Official Treasury Receipts & Multi-Channel Bursary Slips
    Route::get('/finance/receipt/{reference}', [FinanceWorkspaceController::class, 'receipt'])->name('finance.receipt');
    Route::get('/receipt/{reference}', [FinanceWorkspaceController::class, 'receipt'])->name('treasury.receipt');
    Route::get('/student/receipt/{reference}', [FinanceWorkspaceController::class, 'receipt'])->name('student.receipt');

    // Shared LMS Forum & Submission Download Endpoints (Authenticated Portal Users)
    Route::post('/lms/courses/{code}/forum', [LmsWorkspaceController::class, 'storeForumThread'])->name('lms.forum.threads.store');
    Route::post('/lms/forum/threads/{thread}/replies', [LmsWorkspaceController::class, 'storeForumReply'])->name('lms.forum.replies.store');
    Route::get('/lms/submissions/{submission}/download', [LmsWorkspaceController::class, 'downloadSubmission'])->name('lms.submissions.download');
    Route::get('/lms/lessons/{lesson}/attachment', [LmsWorkspaceController::class, 'downloadLessonAttachment'])->name('lms.lessons.attachment');
    Route::post('/workspace/notifications/read-all', [LmsWorkspaceController::class, 'markNotificationsRead'])->name('notifications.read-all');

    // Student Portal & Workspace
    Route::middleware('portal.role:student,instructor,academy_director,super_admin')->group(function (): void {
        Route::get('/student', [PortalDashboardController::class, 'student'])->name('portal.student');
        Route::redirect('/student.php', '/student', 301);

        // Dedicated Student Sidenav Pages
        Route::get('/student/courses', [PortalDashboardController::class, 'studentCourses'])->name('student.courses');
        Route::get('/student/timetable', [PortalDashboardController::class, 'studentTimetable'])->name('student.timetable');
        Route::get('/student/attendance', [PortalDashboardController::class, 'studentAttendance'])->name('student.attendance');
        Route::get('/student/activities', [PortalDashboardController::class, 'studentActivities'])->name('student.activities');
        Route::get('/student/tuition', [PortalDashboardController::class, 'studentTuition'])->name('student.tuition');
        Route::get('/student/support', [PortalDashboardController::class, 'studentSupport'])->name('student.support');
        Route::get('/student/certificate', static fn () => redirect()->route('student.transcript'))->name('student.certificate');

        // Embedded Student LMS Classroom Routes
        Route::get('/student/courses/{code}', [LmsWorkspaceController::class, 'studentCourse'])->name('student.lms.course');
        Route::get('/student/lms/course/{code}', static fn (string $code) => redirect()->to("/student/courses/{$code}"));
        Route::get('/student/courses/{code}/certificate', [LmsWorkspaceController::class, 'courseCertificate'])->name('student.lms.certificate');
        Route::post('/student/lms/lessons/{lesson}/complete', [LmsWorkspaceController::class, 'completeLesson'])->name('student.lms.lessons.complete');
        Route::post('/student/lms/assignments/{assignment}/submit', [LmsWorkspaceController::class, 'submitAssignment'])->name('student.lms.assignments.submit');
        Route::post('/student/lms/quizzes/{quiz}/submit', [LmsWorkspaceController::class, 'submitQuiz'])->name('student.lms.quizzes.submit');

        // Student Self-Service Workspace Endpoints
        Route::post('/student/complete-onboarding', [StudentWorkspaceController::class, 'completeOnboarding'])->name('student.onboarding');
        Route::post('/api/student/complete-onboarding', [StudentWorkspaceController::class, 'completeOnboarding'])->name('api.student.onboarding');

        Route::post('/student/support-ticket', [StudentWorkspaceController::class, 'submitTicket'])->name('student.ticket');
        Route::post('/api/student/support-ticket', [StudentWorkspaceController::class, 'submitTicket'])->name('api.student.ticket');
        Route::get('/student/tickets/{caseId}', [StudentWorkspaceController::class, 'getTicketThread'])->name('student.tickets.thread');
        Route::post('/student/tickets/{caseId}/reply', [StudentWorkspaceController::class, 'replyTicket'])->name('student.tickets.reply');
        Route::post('/api/student/tickets/{caseId}/reply', [StudentWorkspaceController::class, 'replyTicket'])->name('api.student.tickets.reply');

        // MTN MoMo Payments
        Route::post('/student/pay-momo', [MomoPaymentController::class, 'initiate'])->name('student.pay-momo');
        Route::post('/api/momo/pay', [MomoPaymentController::class, 'initiate'])->name('api.momo.pay');
        Route::get('/api/momo/status/{reference}', [MomoPaymentController::class, 'status'])->name('api.momo.status');
    });

    // Instructor Portal & Academic Actions
    Route::middleware('portal.role:instructor,department_lead,academy_director,super_admin')->group(function (): void {
        Route::get('/instructor', [PortalDashboardController::class, 'instructor'])->name('portal.instructor');
        Route::redirect('/instructor.php', '/instructor', 301);

        Route::post('/instructor/attendance', [InstructorWorkspaceController::class, 'storeAttendance'])->name('instructor.attendance.store');
        Route::post('/instructor/attendance/mark', [InstructorWorkspaceController::class, 'markSingle'])->name('instructor.attendance.mark');
        Route::post('/instructor/grades', [InstructorWorkspaceController::class, 'storeGrades'])->name('instructor.grades.store');
        Route::post('/instructor/assessments', [InstructorWorkspaceController::class, 'storeAssessment'])->name('instructor.assessments.store');
        Route::put('/instructor/assessments/{assessment}', [InstructorWorkspaceController::class, 'updateAssessment'])->name('instructor.assessments.update');
        Route::delete('/instructor/assessments/{assessment}', [InstructorWorkspaceController::class, 'destroyAssessment'])->name('instructor.assessments.destroy');
        Route::get('/instructor/sections/{section}/export-grades', [InstructorWorkspaceController::class, 'exportGradebookCsv'])->name('instructor.sections.export-grades');
        Route::get('/instructor/sections/{section}/gradebook-template', [InstructorWorkspaceController::class, 'downloadSectionGradeTemplate'])->name('instructor.sections.gradebook-template');
        Route::post('/instructor/sections/{section}/import-grades', [InstructorWorkspaceController::class, 'importSectionGrades'])->name('instructor.sections.import-grades');
        Route::get('/instructor/courses/{code}/gradebook-template', [InstructorWorkspaceController::class, 'downloadCourseGradeTemplate'])->name('instructor.courses.gradebook-template');
        Route::post('/instructor/courses/{code}/import-grades', [InstructorWorkspaceController::class, 'importCourseGrades'])->name('instructor.courses.import-grades');
        Route::get('/instructor/sections/{section}/export-attendance', [InstructorWorkspaceController::class, 'exportAttendanceCsv'])->name('instructor.sections.export-attendance');

        // Embedded Instructor LMS Studio Routes
        Route::get('/instructor/courses/{code}', [LmsWorkspaceController::class, 'instructorCourse'])->name('instructor.lms.course');
        Route::post('/instructor/courses/{code}/lessons', [LmsWorkspaceController::class, 'storeModuleAndLesson'])->name('instructor.lms.lessons.store');
        Route::post('/instructor/lms/modules/{module}/toggle-publish', [LmsWorkspaceController::class, 'toggleModulePublish'])->name('instructor.lms.modules.toggle-publish');
        Route::put('/instructor/lms/lessons/{lesson}', [LmsWorkspaceController::class, 'updateLesson'])->name('instructor.lms.lessons.update');
        Route::delete('/instructor/lms/lessons/{lesson}', [LmsWorkspaceController::class, 'destroyLesson'])->name('instructor.lms.lessons.destroy');
        Route::post('/instructor/courses/{code}/assignments', [LmsWorkspaceController::class, 'storeAssignment'])->name('instructor.lms.assignments.store');
        Route::put('/instructor/lms/assignments/{assignment}', [LmsWorkspaceController::class, 'updateAssignment'])->name('instructor.lms.assignments.update');
        Route::delete('/instructor/lms/assignments/{assignment}', [LmsWorkspaceController::class, 'destroyAssignment'])->name('instructor.lms.assignments.destroy');
        Route::post('/instructor/lms/submissions/{submission}/grade', [LmsWorkspaceController::class, 'gradeAssignmentSubmission'])->name('instructor.lms.submissions.grade');
        Route::post('/instructor/lms/submissions/{submission}/ai-assist', [LmsWorkspaceController::class, 'draftAssignmentAiGrade'])->name('instructor.lms.submissions.ai-assist');
        Route::post('/instructor/courses/{code}/quizzes', [LmsWorkspaceController::class, 'storeQuizOrQuestion'])->name('instructor.lms.quizzes.store');
        Route::post('/instructor/courses/{code}/quizzes/{quiz}/ai-generate-questions', [LmsWorkspaceController::class, 'generateAiQuizQuestions'])->name('instructor.lms.quizzes.ai-generate');
        Route::put('/instructor/lms/quizzes/{quiz}', [LmsWorkspaceController::class, 'updateQuiz'])->name('instructor.lms.quizzes.update');
        Route::delete('/instructor/lms/quizzes/{quiz}', [LmsWorkspaceController::class, 'destroyQuiz'])->name('instructor.lms.quizzes.destroy');
        Route::delete('/instructor/lms/quiz-questions/{question}', [LmsWorkspaceController::class, 'destroyQuizQuestion'])->name('instructor.lms.quiz-questions.destroy');
        Route::post('/instructor/lms/quiz-attempts/{attempt}/override', [LmsWorkspaceController::class, 'overrideQuizAttempt'])->name('instructor.lms.quizzes.override');
        Route::post('/instructor/lms/quiz-attempts/{attempt}/approve-ai', [LmsWorkspaceController::class, 'approveQuizAiDraft'])->name('instructor.lms.quizzes.approve-ai');
        Route::post('/instructor/lms/quiz-attempts/{attempt}/regrade-ai', [LmsWorkspaceController::class, 'regradeQuizAttemptWithAi'])->name('instructor.lms.quizzes.regrade-ai');
        Route::delete('/instructor/lms/quiz-attempts/{attempt}', [LmsWorkspaceController::class, 'resetQuizAttempt'])->name('instructor.lms.quizzes.reset-attempt');
        Route::post('/instructor/lms/quiz-attempts/{attempt}/reset', [LmsWorkspaceController::class, 'resetQuizAttempt'])->name('instructor.lms.quizzes.reset-attempt-post');
        Route::post('/instructor/lms/forum/threads/{thread}/toggle-pin', [LmsWorkspaceController::class, 'togglePinForumThread'])->name('instructor.lms.forum.threads.toggle-pin');
        Route::delete('/instructor/lms/forum/threads/{thread}', [LmsWorkspaceController::class, 'destroyForumThread'])->name('instructor.lms.forum.threads.destroy');
        Route::delete('/instructor/lms/forum/replies/{reply}', [LmsWorkspaceController::class, 'destroyForumReply'])->name('instructor.lms.forum.replies.destroy');
    });

    // Operational Actions & Exports
    Route::post('/cases', [WorkflowCaseController::class, 'store'])->name('cases.store');
    Route::post('/api/case-action', [WorkflowCaseController::class, 'handleAction'])->name('api.case-action');
    Route::post('/api/case-action.php', [WorkflowCaseController::class, 'handleAction']);
    Route::post('/api/cases/{caseId}/advance', [WorkflowCaseController::class, 'advanceDirect'])->name('api.cases.advance');
    Route::post('/api/cases/{caseId}/decision', [WorkflowCaseController::class, 'decisionDirect'])->name('api.cases.decision');
    Route::post('/cases/{caseId}/assign', [WorkflowCaseController::class, 'assignStaff'])->name('cases.assign');
    Route::post('/cases/{caseId}/notes', [WorkflowCaseController::class, 'addNote'])->name('cases.notes.store');
    Route::get('/cases/{caseId}/notes', [WorkflowCaseController::class, 'getNotes'])->name('cases.notes.index');

    Route::post('/api/assignment-action', [StaffAssignmentController::class, 'handleAction'])->name('api.assignment-action');
    Route::post('/api/assignment-action.php', [StaffAssignmentController::class, 'handleAction']);

    Route::get('/api/export', [ExportController::class, 'exportCsv'])->name('api.export');
    Route::redirect('/api/export.php', '/api/export', 301);

    Route::get('/api/download-staff-register', [ExportController::class, 'downloadStaffRegister'])->name('api.download-staff-register');
    Route::redirect('/api/download-staff-register.php', '/api/download-staff-register', 301);
});
