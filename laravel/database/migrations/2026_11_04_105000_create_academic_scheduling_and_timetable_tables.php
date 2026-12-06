<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->enum('status', ['upcoming', 'active', 'completed', 'archived'])->default('active');
            $table->timestampsTz();

            $table->index(['is_current', 'status'], 'idx_academic_year_current');
        });

        Schema::create('academic_terms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 40)->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->enum('status', ['upcoming', 'active', 'completed'])->default('active');
            $table->timestampsTz();

            $table->index(['academic_year_id', 'is_current'], 'idx_academic_term_current');
        });

        Schema::create('classrooms', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 140);
            $table->string('building', 120)->nullable();
            $table->integer('capacity')->default(30);
            $table->enum('room_type', ['lecture_hall', 'computer_lab', 'network_lab', 'hardware_workshop', 'virtual_room'])->default('computer_lab');
            $table->text('facilities')->nullable();
            $table->enum('status', ['active', 'maintenance', 'inactive'])->default('active');
            $table->timestampsTz();
        });

        Schema::create('course_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->cascadeOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('instructor_profiles')->nullOnDelete();
            $table->string('section_code', 60)->unique();
            $table->string('cohort_name', 100)->nullable();
            $table->enum('delivery_mode', ['In-person', 'Online', 'Hybrid'])->default('Hybrid');
            $table->integer('max_capacity')->default(35);
            $table->enum('status', ['scheduled', 'active', 'completed', 'cancelled'])->default('active');
            $table->timestampsTz();

            $table->index(['course_id', 'academic_term_id'], 'idx_section_course_term');
            $table->index('instructor_id', 'idx_section_instructor');
        });

        Schema::create('timetable_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_section_id')->constrained('course_sections')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->enum('day_of_week', ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']);
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('session_type', ['Lecture', 'Practical Lab', 'Workshop', 'Tutorial', 'Seminar'])->default('Lecture');
            $table->string('notes', 255)->nullable();
            $table->timestampsTz();

            $table->index(['day_of_week', 'start_time', 'end_time'], 'idx_timetable_day_time');
            $table->index(['classroom_id', 'day_of_week'], 'idx_timetable_room_day');
        });

        Schema::table('course_enrollments', function (Blueprint $table): void {
            $table->foreignId('course_section_id')
                ->nullable()
                ->after('course_id')
                ->constrained('course_sections')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('course_enrollments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('course_section_id');
        });

        Schema::dropIfExists('timetable_slots');
        Schema::dropIfExists('course_sections');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('academic_terms');
        Schema::dropIfExists('academic_years');
    }
};

