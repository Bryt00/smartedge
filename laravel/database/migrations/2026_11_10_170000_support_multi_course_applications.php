<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add selected_courses JSON column to applications table
        Schema::table('applications', function (Blueprint $table) {
            if (! Schema::hasColumn('applications', 'selected_courses')) {
                $table->json('selected_courses')->nullable()->after('program_name');
            }
        });

        // 2. Create application_courses pivot table for multi-course applications
        if (! Schema::hasTable('application_courses')) {
            Schema::create('application_courses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
                $table->foreignId('course_id')->nullable()->constrained('courses')->nullOnDelete();
                $table->string('course_code', 50)->nullable();
                $table->string('course_title', 180);
                $table->string('category', 120)->nullable();
                $table->decimal('tuition_fee', 10, 2)->nullable();
                $table->timestampsTz();

                $table->index(['application_id', 'program_id'], 'idx_app_courses_app_prog');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('application_courses');

        Schema::table('applications', function (Blueprint $table) {
            if (Schema::hasColumn('applications', 'selected_courses')) {
                $table->dropColumn('selected_courses');
            }
        });
    }
};

