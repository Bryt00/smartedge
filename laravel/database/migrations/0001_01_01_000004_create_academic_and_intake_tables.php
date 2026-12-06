<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180)->unique();
            $table->string('tagline', 255)->nullable();
            $table->string('category', 120)->nullable();
            $table->string('duration', 120)->nullable();
            $table->string('delivery_modes', 255)->nullable();
            $table->string('mode_label', 120)->nullable();
            $table->string('image', 255)->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestampsTz();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_reference', 40)->unique();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->string('first_name', 120);
            $table->string('last_name', 120);
            $table->string('email', 180);
            $table->string('phone', 80);
            $table->string('gender', 40)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('applicant_type', 100);
            $table->string('program_category', 120)->nullable();
            $table->string('program_name', 180);
            $table->string('award_level', 120)->nullable();
            $table->string('delivery_mode', 100);
            $table->string('study_schedule', 100)->nullable();
            $table->string('funding_type', 120)->nullable();
            $table->string('highest_education', 180)->nullable();
            $table->string('emergency_contact', 180)->nullable();
            $table->string('emergency_phone', 80)->nullable();
            $table->string('address', 500)->nullable();
            $table->text('message')->nullable();
            $table->timestampTz('consent_at');
            $table->string('ip_address', 64)->nullable();
            $table->enum('status', ['new', 'review', 'approved', 'denied', 'withdrawn'])->default('new');
            $table->timestampTz('submitted_at')->useCurrent();

            $table->index(['status', 'submitted_at'], 'idx_application_status');
            $table->index('email', 'idx_application_email');
        });

        Schema::create('contact_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_reference', 40)->unique();
            $table->string('full_name', 180);
            $table->string('email', 180);
            $table->string('subject_name', 180);
            $table->text('message');
            $table->string('ip_address', 64)->nullable();
            $table->enum('status', ['new', 'assigned', 'closed'])->default('new');
            $table->timestampTz('submitted_at')->useCurrent();

            $table->index(['status', 'submitted_at'], 'idx_contact_status');
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('student_number', 50)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->unique()->constrained('applications')->nullOnDelete();
            $table->string('first_name', 120);
            $table->string('last_name', 120);
            $table->string('email', 180);
            $table->string('phone', 80)->nullable();
            $table->string('program_name', 180)->nullable();
            $table->enum('status', ['active', 'inactive', 'graduated', 'withdrawn'])->default('active');
            $table->timestampsTz();

            $table->index('email', 'idx_student_email');
        });

        Schema::create('instructor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('staff_id', 40)->nullable();
            $table->string('specialization', 255)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestampsTz();

            $table->foreign('staff_id')->references('staff_id')->on('staff_profiles')->nullOnDelete();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 180);
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('instructor_profiles')->nullOnDelete();
            $table->enum('status', ['active', 'inactive', 'completed'])->default('active');
            $table->timestampsTz();
        });

        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->smallInteger('progress_percent')->default(0);
            $table->enum('status', ['enrolled', 'completed', 'withdrawn'])->default('enrolled');
            $table->timestampTz('enrolled_at')->useCurrent();

            $table->unique(['course_id', 'student_id'], 'uq_course_student');
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('course_enrollments')->cascadeOnDelete();
            $table->date('session_date');
            $table->enum('status', ['present', 'absent', 'late', 'excused']);
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('recorded_at')->useCurrent();

            $table->unique(['enrollment_id', 'session_date'], 'uq_attendance');
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('title', 180);
            $table->decimal('maximum_score', 8, 2)->default(100.00);
            $table->timestampTz('due_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->decimal('score', 8, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('graded_at')->nullable();

            $table->unique(['assessment_id', 'student_id'], 'uq_assessment_student');
        });

        Schema::create('finance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('student_profiles')->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->unique()->constrained('applications')->nullOnDelete();
            $table->string('invoice_number', 80)->nullable()->unique();
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->decimal('amount_paid', 12, 2)->default(0.00);
            $table->enum('status', ['pending_invoice', 'part_payment', 'paid', 'blocked', 'refunded'])->default('pending_invoice');
            $table->timestampsTz();

            $table->index(['status', 'updated_at'], 'idx_finance_status');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->enum('channel', ['portal', 'email', 'sms'])->default('portal');
            $table->string('subject_name', 180);
            $table->text('message');
            $table->enum('status', ['queued', 'sent', 'read', 'failed'])->default('queued');
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('finance_records');
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('course_enrollments');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('instructor_profiles');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('contact_requests');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('programs');
    }
};
