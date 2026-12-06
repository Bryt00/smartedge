<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WorkflowCase;

class WorkflowCasePolicy
{
    /**
     * Determine whether the user can view operational workflow case queues.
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
     * Determine whether the user can view a specific workflow case.
     */
    public function view(User $user, WorkflowCase $workflowCase): bool
    {
        $role = $user->primaryRoleSlug();
        $deptSlug = $workflowCase->department?->slug ?? '';

        if (in_array($role, ['super_admin', 'academy_director'], true)) {
            return true;
        }

        if ($role === 'admissions_leadership') {
            return $deptSlug === 'admissions-enrollment';
        }

        if (in_array($role, ['department_lead', 'department_officer', 'finance'], true)) {
            return $user->primaryDepartmentSlug() === $deptSlug;
        }

        return false;
    }

    /**
     * Determine whether the user belongs to a role that may submit case transitions.
     */
    public function act(User $user): bool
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
     * Determine whether the user can make final approval/denial decisions on a case.
     */
    public function decide(User $user, WorkflowCase $workflowCase): bool
    {
        $deptSlug = $workflowCase->department?->slug ?? '';

        return $this->decideForDepartmentSlug($user, $deptSlug);
    }

    /**
     * Determine whether the user can advance stage or set pending status on a case.
     */
    public function advance(User $user, WorkflowCase $workflowCase): bool
    {
        $deptSlug = $workflowCase->department?->slug ?? '';

        return $this->advanceForDepartmentSlug($user, $deptSlug);
    }

    /**
     * Determine whether the user is authorized for the given transition action on a case.
     */
    public function transition(User $user, WorkflowCase $workflowCase, string $action): bool
    {
        return match ($action) {
            'approve', 'deny' => $this->decide($user, $workflowCase),
            'pending', 'next' => $this->advance($user, $workflowCase),
            default => false,
        };
    }

    /**
     * Determine whether the user can assign staff to a workflow case.
     */
    public function assignStaff(User $user, WorkflowCase $workflowCase): bool
    {
        $role = $user->primaryRoleSlug();
        $deptSlug = $workflowCase->department?->slug ?? '';

        return in_array($role, ['super_admin', 'academy_director'], true)
            || ($role === 'admissions_leadership' && $deptSlug === 'admissions-enrollment')
            || ($role === 'department_lead' && $user->primaryDepartmentSlug() === $deptSlug);
    }

    /**
     * Determine whether the user can add notes to a workflow case timeline.
     */
    public function addNote(User $user, WorkflowCase $workflowCase): bool
    {
        return $this->view($user, $workflowCase);
    }

    /**
     * Determine whether the user can export workflow cases to CSV.
     */
    public function export(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Department-slug helper used when evaluating decision authority before loading a case model.
     */
    public function decideForDepartmentSlug(User $user, string $departmentSlug): bool
    {
        $role = $user->primaryRoleSlug();

        return in_array($role, ['super_admin', 'academy_director'], true)
            || ($role === 'admissions_leadership' && $departmentSlug === 'admissions-enrollment')
            || ($role === 'department_lead' && $user->primaryDepartmentSlug() === $departmentSlug)
            || ($role === 'finance' && $departmentSlug === 'finance-student-accounts');
    }

    /**
     * Department-slug helper used when evaluating stage-advance authority before loading a case model.
     */
    public function advanceForDepartmentSlug(User $user, string $departmentSlug): bool
    {
        if ($this->decideForDepartmentSlug($user, $departmentSlug)) {
            return true;
        }

        $role = $user->primaryRoleSlug();

        return in_array($role, ['department_lead', 'department_officer', 'finance'], true)
            && $user->primaryDepartmentSlug() === $departmentSlug;
    }
}
