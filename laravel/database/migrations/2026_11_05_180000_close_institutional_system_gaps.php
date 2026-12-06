<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Enhance application_documents with verification status & rejection feedback
        Schema::table('application_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('application_documents', 'status')) {
                $table->string('status', 30)->default('pending');
            }
            if (! Schema::hasColumn('application_documents', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
            if (! Schema::hasColumn('application_documents', 'verified_at')) {
                $table->timestampTz('verified_at')->nullable();
            }
            if (! Schema::hasColumn('application_documents', 'verified_by_user_id')) {
                $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        // 2. Enhance courses with credit hours, prerequisites, level, and description
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'credit_hours')) {
                $table->integer('credit_hours')->default(3);
            }
            if (! Schema::hasColumn('courses', 'prerequisite_course_id')) {
                $table->foreignId('prerequisite_course_id')->nullable()->constrained('courses')->nullOnDelete();
            }
            if (! Schema::hasColumn('courses', 'level')) {
                $table->string('level', 30)->default('100');
            }
            if (! Schema::hasColumn('courses', 'description')) {
                $table->text('description')->nullable();
            }
        });

        // 3. Enhance lesson_items with video lecture URL embed support
        Schema::table('lesson_items', function (Blueprint $table) {
            if (! Schema::hasColumn('lesson_items', 'video_url')) {
                $table->string('video_url', 500)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lesson_items', function (Blueprint $table) {
            $table->dropColumn(['video_url']);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['prerequisite_course_id']);
            $table->dropColumn(['credit_hours', 'prerequisite_course_id', 'level', 'description']);
        });

        Schema::table('application_documents', function (Blueprint $table) {
            $table->dropForeign(['verified_by_user_id']);
            $table->dropColumn(['status', 'rejection_reason', 'verified_at', 'verified_by_user_id']);
        });
    }
};

