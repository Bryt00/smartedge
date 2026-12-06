<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('lesson_items', 'drive_url')) {
                $table->string('drive_url', 500)->nullable()->after('video_url');
            }
        });

        Schema::table('lms_quizzes', function (Blueprint $table): void {
            if (! Schema::hasColumn('lms_quizzes', 'max_attempts')) {
                $table->integer('max_attempts')->default(1)->after('time_limit_minutes');
            }
        });

        Schema::table('lms_quiz_attempts', function (Blueprint $table): void {
            $table->dropUnique('uq_quiz_student_attempt');
            if (! Schema::hasColumn('lms_quiz_attempts', 'attempt_number')) {
                $table->integer('attempt_number')->default(1)->after('student_id');
            }
            $table->index(['lms_quiz_id', 'student_id', 'attempt_number'], 'idx_quiz_student_attempt_num');
        });
    }

    public function down(): void
    {
        Schema::table('lms_quiz_attempts', function (Blueprint $table): void {
            $table->dropIndex('idx_quiz_student_attempt_num');
            if (Schema::hasColumn('lms_quiz_attempts', 'attempt_number')) {
                $table->dropColumn('attempt_number');
            }
            $table->unique(['lms_quiz_id', 'student_id'], 'uq_quiz_student_attempt');
        });

        Schema::table('lms_quizzes', function (Blueprint $table): void {
            if (Schema::hasColumn('lms_quizzes', 'max_attempts')) {
                $table->dropColumn('max_attempts');
            }
        });

        Schema::table('lesson_items', function (Blueprint $table): void {
            if (Schema::hasColumn('lesson_items', 'drive_url')) {
                $table->dropColumn('drive_url');
            }
        });
    }
};

