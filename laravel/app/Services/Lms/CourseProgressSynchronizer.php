<?php

declare(strict_types=1);

namespace App\Services\Lms;

use App\Models\AssessmentResult;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\LmsAssignment;
use App\Models\LmsAssignmentSubmission;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\StudentProfile;

class CourseProgressSynchronizer
{
    /**
     * Automatically recalculate and persist a student's progress_percent and status for a Course
     * based on submitted/graded LMS assignments, attempted quizzes, and graded assessments.
     */
    public function sync(Course $course, StudentProfile $student): int
    {
        $assignmentIds = LmsAssignment::query()->where('course_id', $course->id)->pluck('id')->all();
        $quizIds = LmsQuiz::query()->where('course_id', $course->id)->pluck('id')->all();

        $totalTrackable = count($assignmentIds) + count($quizIds);

        if ($totalTrackable > 0) {
            $completedAssignments = $assignmentIds !== []
                ? LmsAssignmentSubmission::query()
                    ->where('student_id', $student->id)
                    ->whereIn('lms_assignment_id', $assignmentIds)
                    ->count()
                : 0;

            $completedQuizzes = $quizIds !== []
                ? LmsQuizAttempt::query()
                    ->where('student_id', $student->id)
                    ->whereIn('lms_quiz_id', $quizIds)
                    ->whereIn('status', ['submitted', 'overridden'])
                    ->distinct('lms_quiz_id')
                    ->count('lms_quiz_id')
                : 0;

            $completedTotal = $completedAssignments + $completedQuizzes;
            $progressPercent = (int) min(100, round(($completedTotal / $totalTrackable) * 100));
        } else {
            // Fallback to assessment results ratio if no LMS quizzes/assignments exist yet
            $assessmentIds = $course->assessments()->pluck('id')->all();
            if ($assessmentIds === []) {
                return 0;
            }
            $gradedCount = AssessmentResult::query()
                ->where('student_id', $student->id)
                ->whereIn('assessment_id', $assessmentIds)
                ->whereNotNull('score')
                ->count();

            $progressPercent = (int) min(100, round(($gradedCount / count($assessmentIds)) * 100));
        }

        $newStatus = $progressPercent >= 100 ? 'completed' : 'enrolled';

        CourseEnrollment::query()
            ->where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->update([
                'progress_percent' => $progressPercent,
                'status' => $newStatus,
            ]);

        return $progressPercent;
    }
}

