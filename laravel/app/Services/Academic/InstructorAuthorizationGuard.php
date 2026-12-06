<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Models\Course;
use App\Models\CourseSection;
use App\Models\InstructorProfile;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

class InstructorAuthorizationGuard
{
    /**
     * Ensure the authenticated user is allowed to manage the specified course.
     * Super Admins, Academy Directors, and Department Leads can manage all courses.
     * Instructors can manage courses assigned to their InstructorProfile (or unassigned courses).
     */
    public function authorizeCourse(User $user, Course $course): void
    {
        if ($user->hasAnyRole(['super_admin', 'academy_director', 'department_lead'])) {
            return;
        }

        if (! $user->hasRole('instructor') && ! $user->can('instructor.grade')) {
            abort(Response::HTTP_FORBIDDEN, 'You are not authorized to manage academic course operations.');
        }

        $profile = InstructorProfile::query()->where('user_id', $user->id)->first();
        if (! $profile) {
            abort(Response::HTTP_FORBIDDEN, 'Instructor profile not found for this account.');
        }

        if ((int) $course->instructor_id !== (int) $profile->id) {
            // Also check if the instructor is assigned to any section of this course
            $teachesSection = CourseSection::query()
                ->where('course_id', $course->id)
                ->where('instructor_id', $profile->id)
                ->exists();

            if (! $teachesSection) {
                abort(
                    Response::HTTP_FORBIDDEN,
                    "Access denied: You are not assigned as instructor for Course {$course->code}."
                );
            }
        }
    }

    /**
     * Ensure the authenticated user is allowed to manage the specified course section.
     */
    public function authorizeSection(User $user, CourseSection $section): void
    {
        if ($user->hasAnyRole(['super_admin', 'academy_director', 'department_lead'])) {
            return;
        }

        if (! $user->hasRole('instructor') && ! $user->can('instructor.grade')) {
            abort(Response::HTTP_FORBIDDEN, 'You are not authorized to manage course section operations.');
        }

        $profile = InstructorProfile::query()->where('user_id', $user->id)->first();
        if (! $profile) {
            abort(Response::HTTP_FORBIDDEN, 'Instructor profile not found for this account.');
        }

        if ((int) $section->instructor_id !== (int) $profile->id) {
            $section->loadMissing('course');
            if ($section->course && (int) $section->course->instructor_id === (int) $profile->id) {
                return;
            }

            abort(
                Response::HTTP_FORBIDDEN,
                "Access denied: Section {$section->section_code} is assigned to another faculty instructor."
            );
        }
    }
}

