<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Notification;
use App\Models\User;

class AcademicNotificationService
{
    /**
     * Send an in-app portal notification to a specific user ID.
     */
    public function notifyUser(?int $userId, string $subject, string $message): ?Notification
    {
        if (! $userId) {
            return null;
        }

        return Notification::query()->create([
            'user_id' => $userId,
            'channel' => 'portal',
            'subject_name' => mb_substr(trim($subject), 0, 180),
            'message' => trim($message),
            'status' => 'sent',
            'created_at' => now(),
            'sent_at' => now(),
        ]);
    }

    /**
     * Notify the assigned instructor of a course when a student submits work or posts a question.
     */
    public function notifyCourseInstructor(Course $course, string $subject, string $message): void
    {
        $course->loadMissing('instructor');
        $instructorUserId = $course->instructor?->user_id;

        if (! $instructorUserId) {
            $fallbackInstructor = User::query()
                ->whereHas('roles', fn ($q) => $q->where('slug', 'instructor'))
                ->value('id');
            $instructorUserId = $fallbackInstructor ? (int) $fallbackInstructor : null;
        }

        if ($instructorUserId) {
            $this->notifyUser((int) $instructorUserId, $subject, $message);
        }
    }

    /**
     * Broadcast an in-app portal notification to all students enrolled in a course.
     */
    public function notifyEnrolledStudents(Course $course, string $subject, string $message): int
    {
        $enrollments = CourseEnrollment::query()
            ->with('student')
            ->where('course_id', $course->id)
            ->get();

        $notified = 0;
        foreach ($enrollments as $enr) {
            $studentUserId = $enr->student?->user_id;
            if (! $studentUserId && $enr->student?->email) {
                $studentUserId = User::query()->where('email', $enr->student->email)->value('id');
            }

            if ($studentUserId) {
                $this->notifyUser((int) $studentUserId, $subject, $message);
                $notified++;
            }
        }

        return $notified;
    }

    /**
     * Mark all unread portal notifications as read for a given user.
     */
    public function markAllReadForUser(int $userId): int
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->where('status', '!=', 'read')
            ->update(['status' => 'read']);
    }
}

