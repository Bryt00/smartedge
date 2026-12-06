<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Course Syllabus Modules (Weekly Units / Topics)
        Schema::create('course_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->integer('week_number')->default(1);
            $table->string('title', 180);
            $table->text('summary')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestampsTz();

            $table->index(['course_id', 'week_number'], 'idx_course_module_week');
        });

        // 2. Lesson Items (Lecture Notes, Video Streams, Slide Attachments)
        Schema::create('lesson_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_module_id')->constrained('course_modules')->cascadeOnDelete();
            $table->string('title', 180);
            $table->enum('item_type', ['lecture_notes', 'video_stream', 'resource_link'])->default('lecture_notes');
            $table->text('content_body')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('attachment_path', 500)->nullable();
            $table->integer('estimated_minutes')->default(30);
            $table->integer('sort_order')->default(1);
            $table->timestampsTz();
        });

        // 3. Student Lesson Completions
        Schema::create('lesson_completions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lesson_item_id')->constrained('lesson_items')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->timestampTz('completed_at')->useCurrent();

            $table->unique(['lesson_item_id', 'student_id'], 'uq_lesson_student_completion');
        });

        // 4. Time-Bound LMS Assignment Dropboxes
        Schema::create('lms_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('course_module_id')->nullable()->constrained('course_modules')->nullOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained('assessments')->nullOnDelete();
            $table->string('title', 180);
            $table->text('instructions');
            $table->decimal('max_score', 8, 2)->default(100.00);
            $table->timestampTz('available_from')->nullable();
            $table->timestampTz('due_at')->nullable();
            $table->boolean('allow_late')->default(true); // true = allow late (flagged), false = hard cutoff
            $table->timestampsTz();

            $table->index(['course_id', 'due_at'], 'idx_lms_assignment_course_due');
        });

        // 5. Student Assignment Dropbox Submissions
        Schema::create('lms_assignment_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lms_assignment_id')->constrained('lms_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->text('submission_text')->nullable();
            $table->string('repository_url', 500)->nullable();
            $table->string('file_path', 500)->nullable();
            $table->string('original_filename', 255)->nullable();
            $table->integer('file_size')->nullable();
            $table->boolean('is_late')->default(false);
            $table->enum('status', ['submitted', 'graded', 'returned'])->default('submitted');
            $table->decimal('score', 8, 2)->nullable();
            $table->text('tutor_feedback')->nullable();
            $table->foreignId('graded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('submitted_at')->useCurrent();
            $table->timestampTz('graded_at')->nullable();
            $table->timestampsTz();

            $table->unique(['lms_assignment_id', 'student_id'], 'uq_assignment_student_sub');
        });

        // 6. Time-Bound LMS Quizzes
        Schema::create('lms_quizzes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('course_module_id')->nullable()->constrained('course_modules')->nullOnDelete();
            $table->foreignId('assessment_id')->nullable()->constrained('assessments')->nullOnDelete();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->integer('time_limit_minutes')->default(30);
            $table->decimal('max_score', 8, 2)->default(40.00);
            $table->timestampTz('available_from')->nullable();
            $table->timestampTz('due_at')->nullable();
            $table->boolean('allow_late')->default(false); // false = hard cutoff when timer/due_at expires
            $table->boolean('is_published')->default(true);
            $table->timestampsTz();

            $table->index(['course_id', 'due_at'], 'idx_lms_quiz_course_due');
        });

        // 7. Quiz Question Bank (Multiple Choice, True/False, Accepted-Match Short Answer)
        Schema::create('lms_quiz_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lms_quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
            $table->enum('question_type', ['multiple_choice', 'true_false', 'short_answer'])->default('multiple_choice');
            $table->text('question_text');
            $table->jsonb('options_json')->nullable(); // For MC / TF choices
            $table->text('accepted_answers'); // Pipe-separated accepted answers for short_answer (e.g. "403|403 Forbidden|HTTP 403") or exact key for MC/TF
            $table->boolean('is_case_sensitive')->default(false);
            $table->decimal('points', 6, 2)->default(10.00);
            $table->text('explanation')->nullable();
            $table->integer('sort_order')->default(1);
            $table->timestampsTz();
        });

        // 8. Student Quiz Attempts (Auto-Graded + Tutor Score Override)
        Schema::create('lms_quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lms_quiz_id')->constrained('lms_quizzes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->timestampTz('started_at')->useCurrent();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->boolean('is_late')->default(false);
            $table->jsonb('answers_json')->nullable(); // Map of question_id => student_answer
            $table->jsonb('grading_breakdown_json')->nullable(); // Per-question auto-grade details
            $table->decimal('auto_score', 8, 2)->default(0.00);
            $table->decimal('override_score', 8, 2)->nullable();
            $table->decimal('final_score', 8, 2)->default(0.00);
            $table->text('tutor_feedback')->nullable();
            $table->foreignId('overridden_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['in_progress', 'submitted', 'overridden'])->default('submitted');
            $table->timestampsTz();

            $table->unique(['lms_quiz_id', 'student_id'], 'uq_quiz_student_attempt');
        });

        // 9. Course Discussion Forum Threads & Announcements
        Schema::create('course_forum_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('author_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_announcement')->default(false);
            $table->timestampsTz();

            $table->index(['course_id', 'is_pinned', 'created_at'], 'idx_forum_course_pinned');
        });

        // 10. Course Discussion Forum Replies
        Schema::create('course_forum_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('course_forum_threads')->cascadeOnDelete();
            $table->foreignId('author_user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_instructor_endorsement')->default(false);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_forum_replies');
        Schema::dropIfExists('course_forum_threads');
        Schema::dropIfExists('lms_quiz_attempts');
        Schema::dropIfExists('lms_quiz_questions');
        Schema::dropIfExists('lms_quizzes');
        Schema::dropIfExists('lms_assignment_submissions');
        Schema::dropIfExists('lms_assignments');
        Schema::dropIfExists('lesson_completions');
        Schema::dropIfExists('lesson_items');
        Schema::dropIfExists('course_modules');
    }
};

