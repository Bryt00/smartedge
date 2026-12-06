<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->string('staff_id', 40)->primary();
            $table->string('full_name', 180);
            $table->string('position', 180);
            $table->string('department_name', 180);
            $table->string('email', 180)->unique();
            $table->text('bio')->nullable();
            $table->enum('status', ['Active', 'Inactive', 'Pending'])->default('Active');
            $table->string('supervisor', 180)->nullable();
            $table->string('photo', 255)->nullable();
            $table->timestampsTz();
        });

        Schema::create('department_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('department_id', 30);
            $table->string('staff_id', 40);
            $table->string('assigned_role', 180);
            $table->string('assignment_type', 120);
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('assigned_by_name', 180)->nullable();
            $table->timestampTz('assigned_at')->useCurrent();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestampTz('updated_at')->useCurrent();

            $table->foreign('department_id')->references('id')->on('departments');
            $table->foreign('staff_id')->references('staff_id')->on('staff_profiles');

            $table->unique(['department_id', 'staff_id'], 'uq_department_staff');
            $table->index(['department_id', 'status'], 'idx_assignment_department');
        });

        Schema::create('workflow_cases', function (Blueprint $table) {
            $table->string('case_id', 40)->primary();
            $table->string('department_id', 30);
            $table->string('title', 255);
            $table->string('requester_type', 120);
            $table->string('status', 80);
            $table->string('stage', 120);
            $table->string('assigned_staff_id', 40)->nullable();
            $table->string('assigned_name', 180)->nullable();
            $table->enum('priority', ['Low', 'Normal', 'High', 'Urgent'])->default('Normal');
            $table->enum('confidentiality', ['standard', 'restricted', 'highly_restricted'])->default('standard');
            $table->string('source_type', 80)->nullable();
            $table->string('source_id', 80)->nullable();
            $table->text('decision_reason')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();

            $table->foreign('department_id')->references('id')->on('departments');
            $table->foreign('assigned_staff_id')->references('staff_id')->on('staff_profiles')->nullOnDelete();

            $table->index(['department_id', 'status'], 'idx_case_department_status');
            $table->index('updated_at', 'idx_case_updated');
        });

        Schema::create('case_history', function (Blueprint $table) {
            $table->id();
            $table->string('case_id', 40);
            $table->foreignId('user_id')->constrained('users');
            $table->string('action_name', 80);
            $table->string('old_status', 80)->nullable();
            $table->string('new_status', 80)->nullable();
            $table->string('old_stage', 120)->nullable();
            $table->string('new_stage', 120)->nullable();
            $table->text('reason')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->foreign('case_id')->references('case_id')->on('workflow_cases')->cascadeOnDelete();
            $table->index(['case_id', 'created_at'], 'idx_case_history_case');
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action_name', 120);
            $table->string('entity_type', 120);
            $table->string('entity_id', 180)->nullable();
            $table->jsonb('details_json')->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['user_id', 'created_at'], 'idx_audit_user_date');
            $table->index(['entity_type', 'entity_id'], 'idx_audit_entity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('case_history');
        Schema::dropIfExists('workflow_cases');
        Schema::dropIfExists('department_assignments');
        Schema::dropIfExists('staff_profiles');
    }
};
