<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FinanceRecord;
use App\Models\User;

class FinanceRecordPolicy
{
    /**
     * Determine whether the user can view the student tuition & clearance ledger.
     */
    public function viewAny(User $user): bool
    {
        $role = $user->primaryRoleSlug();

        if (in_array($role, ['super_admin', 'academy_director', 'admissions_leadership', 'finance'], true)) {
            return true;
        }

        return in_array($role, ['department_lead', 'department_officer'], true)
            && $user->primaryDepartmentSlug() === 'finance-student-accounts';
    }

    /**
     * Determine whether the user can view a specific student's finance record.
     */
    public function view(User $user, FinanceRecord $financeRecord): bool
    {
        if ($this->viewAny($user)) {
            return true;
        }

        return $user->primaryRoleSlug() === 'student'
            && $financeRecord->student !== null
            && (
                (int) $financeRecord->student->user_id === (int) $user->id
                || strtolower((string) $financeRecord->student->email) === strtolower($user->email)
            );
    }
}
