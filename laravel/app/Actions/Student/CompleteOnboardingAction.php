<?php

declare(strict_types=1);

namespace App\Actions\Student;

use App\Models\AuditLog;
use App\Models\StudentProfile;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CompleteOnboardingAction
{
    /**
     * Record Academic Honor Code and Code of Conduct acceptance.
     */
    public function execute(User $user): StudentProfile
    {
        $student = StudentProfile::query()
            ->forUser($user)
            ->first();

        if (! $student) {
            throw new AccessDeniedHttpException('Student profile not found.');
        }

        $student->conduct_accepted_at = now();
        $student->save();

        AuditLog::record('student_onboarding_completed', 'student_profile', $student->student_number, [
            'user_id' => $user->id,
            'conduct_accepted' => true,
        ]);

        return $student;
    }
}
