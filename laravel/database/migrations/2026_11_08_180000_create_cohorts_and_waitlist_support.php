<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cohorts')) {
            Schema::create('cohorts', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('name', 120);
                $table->string('code', 60)->unique();
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
                $table->string('delivery_mode', 80)->default('In-person');
                $table->string('study_schedule', 80)->default('Day');
                $table->date('start_date');
                $table->date('end_date')->nullable();
                $table->date('application_open_date')->nullable();
                $table->date('application_close_date')->nullable();
                $table->integer('intake_capacity')->default(40);
                $table->string('status', 40)->default('open');
                $table->text('description')->nullable();
                $table->timestamps();

                $table->index(['status', 'start_date'], 'idx_cohort_status_start');
                $table->index('program_id', 'idx_cohort_program');
            });
        }

        if (! Schema::hasColumn('applications', 'cohort_id')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->foreignId('cohort_id')->nullable()->after('program_id')->constrained('cohorts')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('student_profiles', 'cohort_id')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->foreignId('cohort_id')->nullable()->after('cohort')->constrained('cohorts')->nullOnDelete();
            });
        }

        if (\Illuminate\Support\Facades\DB::getDriverName() === 'pgsql') {
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE applications DROP CONSTRAINT IF EXISTS applications_status_check');
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE applications ADD CONSTRAINT applications_status_check CHECK (status IN ('new', 'review', 'under_review', 'approved', 'denied', 'withdrawn', 'waitlisted'))");
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('student_profiles', 'cohort_id')) {
            Schema::table('student_profiles', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cohort_id');
            });
        }

        if (Schema::hasColumn('applications', 'cohort_id')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropConstrainedForeignId('cohort_id');
            });
        }

        Schema::dropIfExists('cohorts');
    }
};
