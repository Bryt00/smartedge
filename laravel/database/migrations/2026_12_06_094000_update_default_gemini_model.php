<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        // Upgrade deprecated gemini-2.5-flash default to active Gemini 3.5 Flash-Lite
        DB::table('system_settings')
            ->where('key', 'gemini_model')
            ->where('value', 'gemini-2.5-flash')
            ->update([
                'value' => 'gemini-3.5-flash-lite',
                'updated_at' => now(),
            ]);

        // Ensure no placeholder test key stays stored in system_settings shadowing .env
        DB::table('system_settings')
            ->where('key', 'gemini_api_key')
            ->where('value', 'like', 'AIzaSyFakeVerificationKey%')
            ->update([
                'value' => '',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Non-destructive upgrade
    }
};
