<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('roles') || ! Schema::hasTable('user_roles')) {
            return;
        }

        // Bootstrap Super Administrator accounts are provisioned via .env / ProductionBootstrapSeeder
        // and should not be forced through the first-time student onboarding password reset gate.
        DB::table('users')
            ->whereIn('id', function ($query): void {
                $query->select('user_roles.user_id')
                    ->from('user_roles')
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->where('roles.slug', 'super_admin');
            })
            ->where('force_password_change', true)
            ->update([
                'force_password_change' => false,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Non-destructive fix
    }
};
