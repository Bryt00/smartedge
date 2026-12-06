<?php

declare(strict_types=1);

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command(
    'smartedge:create-user {email} {name} {role} {--department=} {--password=} {--force-change}',
    function (string $email, string $name, string $role) {
        $departmentSlug = $this->option('department');
        $password = (string) ($this->option('password') ?: bin2hex(random_bytes(8)) . 'A!9');
        $forceChange = (bool) $this->option('force-change');

        $roleModel = Role::query()->where('slug', $role)->first();
        if (! $roleModel) {
            $this->error("Unknown role slug: {$role}");

            return 1;
        }

        $departmentId = null;
        if ($departmentSlug) {
            $deptModel = Department::query()->where('slug', $departmentSlug)->first();
            if (! $deptModel) {
                $this->error("Unknown department slug: {$departmentSlug}");

                return 1;
            }
            $departmentId = $deptModel->id;
        }

        DB::transaction(function () use ($email, $name, $password, $forceChange, $roleModel, $departmentId): void {
            $user = User::query()->updateOrCreate(
                ['email' => strtolower(trim($email))],
                [
                    'full_name' => trim($name),
                    'password_hash' => Hash::make($password),
                    'status' => 'active',
                    'force_password_change' => $forceChange,
                ]
            );

            UserRole::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'role_id' => $roleModel->id,
                    'department_id' => $departmentId,
                ],
                []
            );
        });

        $this->info("SmartEdge user provisioned: {$email} ({$role})");
        if (! $this->option('password')) {
            $this->line("Generated password: {$password}");
        }

        return 0;
    }
)->purpose('Create or update an authorized SmartEdge portal user with role and department');
