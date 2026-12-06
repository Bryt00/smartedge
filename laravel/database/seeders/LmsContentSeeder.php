<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\CourseForumReply;
use App\Models\CourseForumThread;
use App\Models\CourseModule;
use App\Models\LessonItem;
use App\Models\LmsAssignment;
use App\Models\LmsQuiz;
use App\Models\LmsQuizQuestion;
use App\Models\User;
use Illuminate\Database\Seeder;

class LmsContentSeeder extends Seeder
{
    public function run(): void
    {
        $instructorUser = User::query()->where('email', 'instructor@smartedgetech-academy.net')->first();
        $studentUser = User::query()->where('email', 'student@smartedgetech-academy.net')->first();

        $courses = Course::query()->where('status', 'active')->orderBy('id')->get();

        foreach ($courses as $course) {
            // 1. Seed 3 Weekly Modules per Course
            $m1 = CourseModule::query()->updateOrCreate(
                ['course_id' => $course->id, 'week_number' => 1],
                [
                    'title' => "Foundations & Architecture of {$course->title}",
                    'summary' => 'Core principles, development environment setup, and architectural standards.',
                    'is_published' => true,
                ]
            );

            LessonItem::query()->updateOrCreate(
                ['course_module_id' => $m1->id, 'sort_order' => 1],
                [
                    'title' => "{$course->code} Lecture 1.1: Core Principles & Industry Standards",
                    'item_type' => 'lecture_notes',
                    'content_body' => "Welcome to {$course->code} ({$course->title}). In this opening module we examine clean architectural patterns, security boundaries, and hands-on engineering workflows used across production systems.",
                    'estimated_minutes' => 45,
                ]
            );

            LessonItem::query()->updateOrCreate(
                ['course_module_id' => $m1->id, 'sort_order' => 2],
                [
                    'title' => "{$course->code} Lab Walkthrough 1.2: Toolchain & Repository Setup",
                    'item_type' => 'video_stream',
                    'content_body' => 'Follow the step-by-step laboratory walkthrough to configure your local workstation, Git branching model, and automated test runner.',
                    'video_url' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
                    'estimated_minutes' => 35,
                ]
            );

            $m2 = CourseModule::query()->updateOrCreate(
                ['course_id' => $course->id, 'week_number' => 2],
                [
                    'title' => 'Applied Implementation & Practical Laboratory',
                    'summary' => 'Hands-on implementation, debugging, and performance verification.',
                    'is_published' => true,
                ]
            );

            LessonItem::query()->updateOrCreate(
                ['course_module_id' => $m2->id, 'sort_order' => 1],
                [
                    'title' => "{$course->code} Lecture 2.1: Implementation Patterns & Edge Cases",
                    'item_type' => 'lecture_notes',
                    'content_body' => 'Deep dive into defensive coding, input validation, transactional integrity, and automated verification suites.',
                    'estimated_minutes' => 50,
                ]
            );

            // Find course assessments (Midterm = 40 pts, Final Capstone = 60 pts)
            $midtermAssessment = Assessment::query()
                ->where('course_id', $course->id)
                ->where('title', 'like', 'Midterm%')
                ->first();

            $finalAssessment = Assessment::query()
                ->where('course_id', $course->id)
                ->where('title', 'like', 'Final%')
                ->first();

            // 2. Seed Time-Bound Quiz linked to Midterm Assessment
            $quiz = LmsQuiz::query()->updateOrCreate(
                [
                    'course_id' => $course->id,
                    'title' => "Midterm Technical Competency Quiz — {$course->code}",
                ],
                [
                    'course_module_id' => $m1->id,
                    'assessment_id' => $midtermAssessment?->id,
                    'description' => 'Time-bound technical assessment covering Week 1 & Week 2 core concepts. Includes Multiple Choice, True/False, and Accepted-Match Short Answer questions.',
                    'time_limit_minutes' => 30,
                    'max_score' => (float) ($midtermAssessment?->maximum_score ?? 40.00),
                    'available_from' => now()->subDays(7),
                    'due_at' => now()->addDays(21),
                    'allow_late' => false,
                    'is_published' => true,
                ]
            );

            LmsQuizQuestion::query()->updateOrCreate(
                ['lms_quiz_id' => $quiz->id, 'sort_order' => 1],
                [
                    'question_type' => 'multiple_choice',
                    'question_text' => 'Which HTTP status code specifically indicates that the server understood the request but refuses to authorize it (Forbidden)?',
                    'options_json' => ['200 OK', '401 Unauthorized', '403 Forbidden', '500 Internal Server Error'],
                    'accepted_answers' => '403 Forbidden|403',
                    'is_case_sensitive' => false,
                    'points' => 15.00,
                    'explanation' => 'HTTP 403 Forbidden indicates authenticated access lacks sufficient permissions.',
                ]
            );

            LmsQuizQuestion::query()->updateOrCreate(
                ['lms_quiz_id' => $quiz->id, 'sort_order' => 2],
                [
                    'question_type' => 'true_false',
                    'question_text' => 'Wrapping multi-step database writes inside an atomic transaction ensures that partial failures roll back cleanly.',
                    'options_json' => ['True', 'False'],
                    'accepted_answers' => 'True',
                    'is_case_sensitive' => false,
                    'points' => 10.00,
                    'explanation' => 'ACID transactions guarantee atomicity across related database operations.',
                ]
            );

            LmsQuizQuestion::query()->updateOrCreate(
                ['lms_quiz_id' => $quiz->id, 'sort_order' => 3],
                [
                    'question_type' => 'short_answer',
                    'question_text' => 'What standard Git command is used to create and switch to a new branch named "feature-lms" in a single step? (Provide the command)',
                    'options_json' => null,
                    'accepted_answers' => 'git checkout -b feature-lms|git switch -c feature-lms',
                    'is_case_sensitive' => false,
                    'points' => 15.00,
                    'explanation' => 'Both `git checkout -b <branch>` and `git switch -c <branch>` create and switch to a new branch.',
                ]
            );

            // 3. Seed Time-Bound Assignment Dropbox linked to Final Capstone Assessment
            LmsAssignment::query()->updateOrCreate(
                [
                    'course_id' => $course->id,
                    'title' => "Final Capstone Deliverable Dropbox — {$course->code}",
                ],
                [
                    'course_module_id' => $m2->id,
                    'assessment_id' => $finalAssessment?->id,
                    'instructions' => "Upload your project archive (ZIP/PDF) or provide your GitHub repository URL along with architectural notes for {$course->title}.",
                    'max_score' => (float) ($finalAssessment?->maximum_score ?? 60.00),
                    'available_from' => now()->subDays(7),
                    'due_at' => now()->addDays(45),
                    'allow_late' => true,
                ]
            );

            // 4. Seed Course Discussion Forum Thread for SE-101
            if ($course->code === 'SE-101' && $instructorUser) {
                $thread = CourseForumThread::query()->updateOrCreate(
                    [
                        'course_id' => $course->id,
                        'title' => 'Welcome to SE-101: Lab Environment & Submission Guidelines',
                    ],
                    [
                        'author_user_id' => $instructorUser->id,
                        'body' => 'Welcome everyone! Please complete Week 1 Lecture 1.1 and Lab 1.2 before attempting the Midterm Technical Competency Quiz. Post any questions about Git branching or clean code principles in this thread.',
                        'is_pinned' => true,
                        'is_announcement' => true,
                    ]
                );

                if ($studentUser) {
                    CourseForumReply::query()->updateOrCreate(
                        [
                            'thread_id' => $thread->id,
                            'author_user_id' => $studentUser->id,
                        ],
                        [
                            'body' => 'Thank you Instructor! Are we allowed to use both `git switch -c` and `git checkout -b` in our lab submissions?',
                            'is_instructor_endorsement' => false,
                        ]
                    );
                }
            }
        }
    }
}

