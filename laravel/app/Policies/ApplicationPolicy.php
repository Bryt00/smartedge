<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    /**
     * Determine whether the user can view the admissions applications list.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'super_admin',
            'academy_director',
            'admissions_leadership',
        ]);
    }

    /**
     * Determine whether the user can view an application file.
     */
    public function view(User $user, Application $application): bool
    {
        return $user->hasAnyRole([
            'super_admin',
            'academy_director',
            'admissions_leadership',
        ]);
    }

    /**
     * Determine whether the user can admit and enroll an applicant as a student.
     */
    public function admit(User $user, Application $application): bool
    {
        return $user->hasAnyRole([
            'super_admin',
            'academy_director',
            'admissions_leadership',
        ]);
    }

    /**
     * Determine whether the user can deny an applicant.
     */
    public function deny(User $user, Application $application): bool
    {
        return $user->hasAnyRole([
            'super_admin',
            'academy_director',
            'admissions_leadership',
        ]);
    }

    /**
     * Determine whether the user can update the status of an application.
     */
    public function update(User $user, Application $application): bool
    {
        return $user->hasAnyRole([
            'super_admin',
            'academy_director',
            'admissions_leadership',
        ]);
    }
}
