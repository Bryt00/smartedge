<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DepartmentAssignment;
use App\Models\InstructorProfile;
use App\Models\Role;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Identity\InstitutionalEmailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class ProvisionStaffMemberAction
{
    public function __construct(
        private readonly InstitutionalEmailService $emailService
    ) {}

    /**
     * Provision a new staff user account, StaffProfile, optional InstructorProfile & DepartmentAssignment
     * with strictly auto-generated {firstname}.{lastname}@{domain} institutional email.
     *
     * @param array<string, mixed> $data
     * @return array{user: User, staff: StaffProfile, institutional_email: string, staff_id: string, temporary_password: string}
     */
    public function execute(array $data, User $actor): array
    {
        return DB::transaction(function () use ($data, $actor): array {
            $firstName = trim((string) $data['first_name']);
            $lastName = trim((string) $data['last_name']);
            $fullName = trim($firstName . ' ' . $lastName);
            $personalEmail = ! empty($data['personal_email']) ? strtolower(trim((string) $data['personal_email'])) : null;
            $position = trim((string) $data['position']);
            $roleSlug = trim((string) $data['role_slug']);
            $departmentSlug = ! empty($data['department_slug']) ? trim((string) $data['department_slug']) : null;
            $specialization = ! empty($data['specialization']) ? trim((string) $data['specialization']) : null;

            $customEmail = ! empty($data['custom_email']) ? strtolower(trim((string) $data['custom_email'])) : null;

            // Use explicit custom email if supplied, otherwise auto-generate {firstname}.{lastname}@{staff_domain}
            $institutionalEmail = $customEmail ?: $this->emailService->generateStaffEmail($firstName, $lastName);
            $staffId = $this->generateNextStaffId();
            $tempPassword = 'SE@' . Str::random(5) . '!' . random_int(10, 99);

            $department = $departmentSlug
                ? Department::query()->where('slug', $departmentSlug)->first()
                : null;

            $user = User::query()->create([
                'full_name' => $fullName,
                'email' => $institutionalEmail,
                'personal_email' => $personalEmail,
                'password_hash' => Hash::make($tempPassword),
                'status' => 'active',
                'force_password_change' => true,
            ]);

            $role = Role::query()->where('slug', $roleSlug)->first();
            if ($role) {
                $user->roles()->attach($role->id, [
                    'department_id' => $department?->id,
                    'is_primary' => true,
                    'assigned_at' => now(),
                ]);
            }

            $staff = StaffProfile::query()->create([
                'staff_id' => $staffId,
                'full_name' => $fullName,
                'position' => $position,
                'department_name' => $department?->name ?? 'Academic & Institutional Operations',
                'email' => $institutionalEmail,
                'personal_email' => $personalEmail,
                'bio' => "{$position} at SmartEdge Tech Academy.",
                'status' => 'Active',
                'supervisor' => $actor->full_name ?: 'Academy Director',
                'photo' => 'campus-collaboration.webp',
            ]);

            if ($roleSlug === 'instructor') {
                InstructorProfile::query()->create([
                    'user_id' => $user->id,
                    'staff_id' => $staffId,
                    'specialization' => $specialization ?: $position,
                    'status' => 'active',
                ]);
            }

            if ($department) {
                $assignRole = $roleSlug === 'department_lead' ? 'Lead' : 'Officer';
                DepartmentAssignment::query()->create([
                    'department_id' => $department->id,
                    'staff_id' => $staffId,
                    'assigned_role' => $assignRole,
                    'assignment_type' => 'Primary',
                    'assigned_by_user_id' => $actor->id,
                    'assigned_by_name' => $actor->full_name,
                    'assigned_at' => now(),
                    'status' => 'active',
                ]);
            }

            $this->emailService->provisionDomainMailbox(
                $institutionalEmail,
                $tempPassword,
                $personalEmail,
                $fullName,
                'staff',
                (int) $actor->id
            );

            if ($personalEmail && filter_var($personalEmail, FILTER_VALIDATE_EMAIL)) {
                $this->dispatchStaffWelcomeEmail($personalEmail, $fullName, $staffId, $institutionalEmail, $tempPassword, $position);
            }

            AuditLog::record(
                'staff_member_provisioned',
                'staff_profile',
                $staffId,
                [
                    'full_name' => $fullName,
                    'institutional_email' => $institutionalEmail,
                    'personal_email' => $personalEmail,
                    'role' => $roleSlug,
                    'department' => $department?->slug,
                ],
                (int) $actor->id
            );

            return [
                'user' => $user,
                'staff' => $staff,
                'institutional_email' => $institutionalEmail,
                'staff_id' => $staffId,
                'temporary_password' => $tempPassword,
            ];
        });
    }

    private function generateNextStaffId(): string
    {
        $base = StaffProfile::query()->count() + 1;
        for ($i = 0; $i < 1000; $i++) {
            $candidate = 'SEA-STF-' . str_pad((string) ($base + $i), 3, '0', STR_PAD_LEFT);
            $exists = StaffProfile::query()->where('staff_id', $candidate)->exists()
                || InstructorProfile::query()->where('staff_id', $candidate)->exists();
            if (! $exists) {
                return $candidate;
            }
        }

        return 'SEA-STF-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }

    private function dispatchStaffWelcomeEmail(
        string $personalEmail,
        string $fullName,
        string $staffId,
        string $institutionalEmail,
        string $tempPassword,
        string $position
    ): void {
        $subject = "Welcome to SmartEdge Tech Academy — Official Staff Account [{$staffId}]";
        $loginUrl = url('/login');
        $viewData = [
            'fullName' => $fullName,
            'staffId' => $staffId,
            'institutionalEmail' => $institutionalEmail,
            'tempPassword' => $tempPassword,
            'position' => $position,
            'loginUrl' => $loginUrl,
        ];

        try {
            Mail::send('emails.staff-welcome', $viewData, static function ($message) use ($personalEmail, $subject): void {
                $message->to($personalEmail)->subject($subject);
            });
        } catch (Throwable $e) {
            report($e);
            try {
                Mail::mailer('log')->send('emails.staff-welcome', $viewData, static function ($message) use ($personalEmail, $subject): void {
                    $message->to($personalEmail)->subject($subject);
                });
            } catch (Throwable) {
                // Ignore fallback log error
            }
        }
    }
}
