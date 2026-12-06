<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StudentProfile;
use App\Models\User;

class StudentProfilePolicy
{
    /**
     * Determine whether the user can access the Student Portal.
     */
    public function viewPortal(User $user): bool
    {
        return in_array($user->primaryRoleSlug(), [
            'student',
            'academy_director',
            'super_admin',
        ], true);
    }

    /**
     * Determine whether the user can view a specific student profile.
     */
    public function view(User $user, StudentProfile $studentProfile): bool
    {
        $role = $user->primaryRoleSlug();

        if (in_array($role, ['super_admin', 'academy_director', 'admissions_leadership'], true)) {
            return true;
        }

        return (int) $studentProfile->user_id === (int) $user->id
            || strtolower((string) $studentProfile->email) === strtolower($user->email);
    }
}
