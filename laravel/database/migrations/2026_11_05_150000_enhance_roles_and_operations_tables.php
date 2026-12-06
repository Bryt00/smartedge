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
        // 1. Add intake_capacity to programs
        Schema::table('programs', function (Blueprint $table) {
            if (! Schema::hasColumn('programs', 'intake_capacity')) {
                $table->integer('intake_capacity')->default(40);
            }
        });

        // 2. Add admission_notes and rejection_reason to applications
        Schema::table('applications', function (Blueprint $table) {
            if (! Schema::hasColumn('applications', 'admission_notes')) {
                $table->text('admission_notes')->nullable();
            }
            if (! Schema::hasColumn('applications', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
        });

        // 3. Create workflow_case_notes table for departmental timeline discussion
        if (! Schema::hasTable('workflow_case_notes')) {
            Schema::create('workflow_case_notes', function (Blueprint $table) {
                $table->id();
                $table->string('case_id', 30);
                $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('author_name', 120);
                $table->text('note');
                $table->boolean('is_internal')->default(true);
                $table->timestampTz('created_at')->useCurrent();

                $table->foreign('case_id')->references('case_id')->on('workflow_cases')->cascadeOnDelete();
                $table->index(['case_id', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workflow_case_notes');

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['admission_notes', 'rejection_reason']);
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn(['intake_capacity']);
        });
    }
};

