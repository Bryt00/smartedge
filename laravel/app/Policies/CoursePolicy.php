<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /**
     * Determine whether the user can access the Instructor Portal.
     */
    public function viewInstructorPortal(User $user): bool
    {
        return in_array($user->primaryRoleSlug(), [
            'instructor',
            'academy_director',
            'super_admin',
        ], true);
    }

    /**
     * Determine whether the user can view courses.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            'instructor',
            'student',
            'academy_director',
            'super_admin',
            'department_lead',
            'department_officer',
        ]);
    }

    /**
     * Determine whether the user can view a specific course.
     */
    public function view(User $user, Course $course): bool
    {
        return $this->viewAny($user);
    }
}
