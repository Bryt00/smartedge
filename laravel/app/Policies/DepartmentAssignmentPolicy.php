<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DepartmentAssignment;
use App\Models\User;

class DepartmentAssignmentPolicy
{
    /**
     * Determine whether the user can view department staffing assignments.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'super_admin',
            'academy_director',
            'admissions_leadership',
            'department_lead',
            'department_officer',
            'finance',
        ]);
    }

    /**
     * Determine whether the user can assign or remove staff across departments.
     */
    public function manage(User $user): bool
    {
        return in_array($user->primaryRoleSlug(), [
            'super_admin',
            'academy_director',
        ], true);
    }

    /**
     * Determine whether the user can create a staff assignment.
     */
    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    /**
     * Determine whether the user can remove a staff assignment.
     */
    public function delete(User $user, ?DepartmentAssignment $assignment = null): bool
    {
        return $this->manage($user);
    }

    /**
     * Determine whether the user can export the institution-wide staff assignment register.
     */
    public function export(User $user): bool
    {
        return in_array($user->primaryRoleSlug(), [
            'super_admin',
            'academy_director',
            'admissions_leadership',
        ], true);
    }
}
