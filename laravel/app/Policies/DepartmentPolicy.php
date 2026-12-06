<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    /**
     * Determine whether the user can view all 22 department portals.
     */
    public function viewAll(User $user): bool
    {
        return in_array($user->primaryRoleSlug(), [
            'super_admin',
            'academy_director',
            'admissions_leadership',
        ], true);
    }

    /**
     * Determine whether the user can view a specific department portal.
     */
    public function view(User $user, Department $department): bool
    {
        if ($this->viewAll($user)) {
            return true;
        }

        return $user->primaryDepartmentSlug() === $department->slug;
    }

    /**
     * Determine whether the user can open the Finance & Student Accounts dashboard.
     */
    public function viewFinancePortal(User $user): bool
    {
        $role = $user->primaryRoleSlug();

        if (in_array($role, ['super_admin', 'academy_director', 'admissions_leadership', 'finance'], true)) {
            return true;
        }

        return in_array($role, ['department_lead', 'department_officer'], true)
            && $user->primaryDepartmentSlug() === 'finance-student-accounts';
    }

    /**
     * Determine whether the user can open the Super Administrator dashboard.
     */
    public function viewSuperAdminPortal(User $user): bool
    {
        return in_array($user->primaryRoleSlug(), ['super_admin', 'academy_director'], true);
    }

    /**
     * Determine whether the user can open the Academy Director dashboard.
     */
    public function viewAcademyDirectorPortal(User $user): bool
    {
        return $user->primaryRoleSlug() === 'academy_director';
    }

    /**
     * Determine whether the user can open the Admissions Control dashboard.
     */
    public function viewAdmissionsControlPortal(User $user): bool
    {
        return in_array($user->primaryRoleSlug(), [
            'admissions_leadership',
            'academy_director',
            'super_admin',
        ], true);
    }
}
