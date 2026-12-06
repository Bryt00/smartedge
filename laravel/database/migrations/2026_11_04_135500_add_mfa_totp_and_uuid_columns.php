<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Tables to equip with a unique UUID column for public/route identification.
     *
     * @var array<int, string>
     */
    private array $uuidTables = [
        'users',
        'applications',
        'application_documents',
        'student_profiles',
        'instructor_profiles',
        'courses',
        'course_sections',
        'classrooms',
        'timetable_slots',
        'assessments',
        'assessment_results',
        'course_modules',
        'lesson_items',
        'lms_assignments',
        'lms_assignment_submissions',
        'lms_quizzes',
        'lms_quiz_questions',
        'lms_quiz_attempts',
        'course_forum_threads',
        'course_forum_replies',
        'finance_records',
        'payment_transactions',
    ];

    public function up(): void
    {
        // 1. Add TOTP MFA columns to users table
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'mfa_secret')) {
                $table->string('mfa_secret', 255)->nullable()->after('mfa_enabled');
            }
            if (! Schema::hasColumn('users', 'mfa_backup_codes')) {
                $table->jsonb('mfa_backup_codes')->nullable()->after('mfa_secret');
            }
            if (! Schema::hasColumn('users', 'mfa_confirmed_at')) {
                $table->timestampTz('mfa_confirmed_at')->nullable()->after('mfa_backup_codes');
            }
        });

        // 2. Add UUID column to all target tables, backfill existing rows, and enforce NOT NULL + UNIQUE
        foreach ($this->uuidTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->uuid('uuid')->nullable()->after('id');
                });
            }

            // Backfill using PostgreSQL gen_random_uuid() or PHP Str::uuid()
            $rows = DB::table($tableName)->whereNull('uuid')->select('id')->get();
            foreach ($rows as $row) {
                DB::table($tableName)
                    ->where('id', $row->id)
                    ->update(['uuid' => (string) Str::uuid()]);
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->uuid('uuid')->nullable(false)->default(DB::raw('gen_random_uuid()'))->change();
                $table->unique('uuid', "uq_{$tableName}_uuid");
            });
        }
    }

    public function down(): void
    {
        foreach ($this->uuidTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->dropUnique("uq_{$tableName}_uuid");
                    $table->dropColumn('uuid');
                });
            }
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['mfa_secret', 'mfa_backup_codes', 'mfa_confirmed_at']);
        });
    }
};
