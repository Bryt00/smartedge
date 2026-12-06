<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->integer('priority')->default(10);
            $table->timestampsTz();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->string('slug', 120)->unique();
            $table->string('name', 180);
            $table->string('category', 120);
            $table->string('lead_position', 180);
            $table->string('email', 180);
            $table->string('image', 255)->nullable();
            $table->text('mission')->nullable();
            $table->jsonb('functions_json')->nullable();
            $table->smallInteger('health')->default(0);
            $table->integer('open_cases')->default(0);
            $table->integer('pending_cases')->default(0);
            $table->smallInteger('service_level')->default(0);
            $table->enum('portal_status', ['Active', 'Inactive', 'Planned'])->default('Active');
            $table->timestampsTz();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 180);
            $table->string('email', 180)->unique();
            $table->string('password_hash', 255);
            $table->enum('status', ['active', 'inactive', 'locked'])->default('active');
            $table->boolean('force_password_change')->default(true);
            $table->boolean('mfa_enabled')->default(false);
            $table->integer('failed_login_count')->default(0);
            $table->timestampTz('locked_until')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('last_activity_at')->nullable();
            $table->timestampTz('password_changed_at')->nullable();
            $table->rememberToken();
            $table->timestampsTz();

            $table->index('status', 'idx_users_status');
            $table->index('last_activity_at', 'idx_users_last_activity');
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('department_id', 30)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestampTz('assigned_at')->useCurrent();

            $table->foreign('department_id')
                ->references('id')
                ->on('departments')
                ->nullOnDelete();

            $table->unique(['user_id', 'role_id', 'department_id'], 'uq_user_role_department');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('attempted_identifier', 180);
            $table->string('ip_address', 64);
            $table->boolean('success')->default(false);
            $table->timestampTz('attempted_at')->useCurrent();

            $table->index(['attempted_identifier', 'ip_address', 'attempted_at'], 'idx_login_attempts');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('login_attempts');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('users');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('roles');
    }
};
