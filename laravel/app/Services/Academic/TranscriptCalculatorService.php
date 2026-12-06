<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\CourseEnrollment;
use App\Models\StudentProfile;

class TranscriptCalculatorService
{
    /**
     * Map a percentage score (0 - 100) to official letter grade, 4.0 GPA points, and academic standing remark.
     *
     * @return array{letter: string, gpa_points: float, remark: string}
     */
    public function evaluatePercentage(float $percentage): array
    {
        return match (true) {
            $percentage >= 90.0 => ['letter' => 'A', 'gpa_points' => 4.00, 'remark' => 'Distinction'],
            $percentage >= 85.0 => ['letter' => 'A-', 'gpa_points' => 3.70, 'remark' => 'Excellent'],
            $percentage >= 80.0 => ['letter' => 'B+', 'gpa_points' => 3.30, 'remark' => 'Very Good'],
            $percentage >= 75.0 => ['letter' => 'B', 'gpa_points' => 3.00, 'remark' => 'Good'],
            $percentage >= 70.0 => ['letter' => 'B-', 'gpa_points' => 2.70, 'remark' => 'Above Average'],
            $percentage >= 65.0 => ['letter' => 'C+', 'gpa_points' => 2.30, 'remark' => 'Satisfactory'],
            $percentage >= 60.0 => ['letter' => 'C', 'gpa_points' => 2.00, 'remark' => 'Pass'],
            $percentage >= 50.0 => ['letter' => 'D', 'gpa_points' => 1.00, 'remark' => 'Marginal Pass'],
            default => ['letter' => 'F', 'gpa_points' => 0.00, 'remark' => 'Fail / Repeat'],
        };
    }

    /**
     * Determine overall academic honours/standing classification based on cumulative GPA.
     */
    public function classifyAcademicStanding(float $cumulativeGpa, int $gradedCoursesCount): string
    {
        if ($gradedCoursesCount === 0) {
            return 'In Progress (Practical Track)';
        }

        return match (true) {
            $cumulativeGpa >= 3.70 => 'Completed with Distinction',
            $cumulativeGpa >= 3.00 => 'Completed with Honors',
            $cumulativeGpa >= 2.00 => 'Competency Certified & Passed',
            default => 'Course In Progress',
        };
    }

    /**
     * Build a complete official academic transcript and GPA summary for a StudentProfile.
     *
     * @return array{
     *   student_number: string,
     *   full_name: string,
     *   program_name: string,
     *   cohort: string,
     *   cumulative_gpa: float,
     *   overall_percentage: float,
     *   academic_standing: string,
     *   total_credits_attempted: int,
     *   total_credits_earned: int,
     *   graded_courses_count: int,
     *   courses: array<int, array<string, mixed>>,
     *   verification_hash: string
     * }
     */
    public function generateTranscript(StudentProfile $student): array
    {
        $enrollments = CourseEnrollment::query()
            ->with(['course.assessments', 'courseSection.academicTerm', 'courseSection.instructor.user'])
            ->where('student_id', $student->id)
            ->orderBy('id')
            ->get();

        $resultsByAssessment = AssessmentResult::query()
            ->where('student_id', $student->id)
            ->whereNotNull('score')
            ->get()
            ->keyBy('assessment_id');

        $courseRecords = [];
        $totalQualityPoints = 0.0;
        $totalGradedCredits = 0;
        $totalCreditsAttempted = 0;
        $totalCreditsEarned = 0;
        $gradedCoursesCount = 0;
        $percentageSum = 0.0;

        foreach ($enrollments as $enrollment) {
            $course = $enrollment->course;
            if (! $course) {
                continue;
            }

            $creditHours = max(1, (int) ($course->credit_hours ?: 3));
            $totalCreditsAttempted += $creditHours;

            $assessments = $course->assessments ?? collect();
            $earnedScore = 0.0;
            $maxPossibleFromGraded = 0.0;
            $totalCourseMax = (float) $assessments->sum('maximum_score');
            if ($totalCourseMax <= 0) {
                $totalCourseMax = 100.0;
            }

            $gradedItemsCount = 0;
            $assessmentBreakdown = [];

            foreach ($assessments as $assessment) {
                /** @var Assessment $assessment */
                $res = $resultsByAssessment->get($assessment->id);
                $scoreVal = $res !== null ? (float) $res->score : null;
                $maxVal = (float) $assessment->maximum_score;

                if ($scoreVal !== null) {
                    $earnedScore += $scoreVal;
                    $maxPossibleFromGraded += $maxVal;
                    $gradedItemsCount++;
                }

                $assessmentBreakdown[] = [
                    'assessment_id' => $assessment->id,
                    'title' => $assessment->title,
                    'score' => $scoreVal,
                    'max_score' => $maxVal,
                    'feedback' => $res?->feedback,
                    'graded_at' => $res?->graded_at?->format('Y-m-d'),
                ];
            }

            $isGraded = $gradedItemsCount > 0;
            $percentage = 0.0;
            $letter = 'IP'; // In Progress
            $gpaPoints = 0.0;
            $remark = 'In Progress';

            if ($isGraded) {
                // Calculate normalized percentage out of total course maximum score
                $percentage = round(($earnedScore / $totalCourseMax) * 100.0, 2);
                $eval = $this->evaluatePercentage($percentage);
                $letter = $eval['letter'];
                $gpaPoints = $eval['gpa_points'];
                $remark = $eval['remark'];

                $totalQualityPoints += ($gpaPoints * $creditHours);
                $totalGradedCredits += $creditHours;
                $gradedCoursesCount++;
                $percentageSum += $percentage;

                if ($gpaPoints >= 1.00) {
                    $totalCreditsEarned += $creditHours;
                }
            }

            $courseRecords[] = [
                'course_id' => $course->id,
                'code' => $course->code,
                'title' => $course->title,
                'section_code' => $enrollment->courseSection?->section_code ?? ($course->code . '-A'),
                'term_name' => $enrollment->courseSection?->academicTerm?->name ?? 'Term 1 (2026/2027)',
                'term_code' => $enrollment->courseSection?->academicTerm?->code ?? '2026-T1',
                'instructor' => $enrollment->courseSection?->instructor?->user?->full_name ?? 'Faculty',
                'credit_hours' => $creditHours,
                'earned_score' => round($earnedScore, 2),
                'total_max_score' => round($totalCourseMax, 2),
                'percentage' => $percentage,
                'letter_grade' => $letter,
                'gpa_points' => $gpaPoints,
                'remark' => $remark,
                'is_graded' => $isGraded,
                'status' => $enrollment->status,
                'assessments' => $assessmentBreakdown,
            ];
        }

        $cumulativeGpa = $totalGradedCredits > 0
            ? round($totalQualityPoints / $totalGradedCredits, 2)
            : 0.00;

        $overallPercentage = $gradedCoursesCount > 0
            ? round($percentageSum / $gradedCoursesCount, 1)
            : 0.0;

        $standing = $this->classifyAcademicStanding($cumulativeGpa, $gradedCoursesCount);

        $verificationHash = strtoupper(substr(hash(
            'sha256',
            $student->student_number . '|' . number_format($cumulativeGpa, 2) . '|' . $totalCreditsEarned . '|' . config('app.key')
        ), 0, 20));

        return [
            'student_number' => $student->student_number,
            'full_name' => $student->full_name,
            'program_name' => $student->program_name ?? 'Software Engineering',
            'cohort' => $student->cohort ?? '2026 Cohort B',
            'cumulative_gpa' => $cumulativeGpa,
            'overall_percentage' => $overallPercentage,
            'academic_standing' => $standing,
            'total_credits_attempted' => $totalCreditsAttempted,
            'total_credits_earned' => $totalCreditsEarned,
            'graded_courses_count' => $gradedCoursesCount,
            'courses' => $courseRecords,
            'verification_hash' => $verificationHash,
        ];
    }
}

