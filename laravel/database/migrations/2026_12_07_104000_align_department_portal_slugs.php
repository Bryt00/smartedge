<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('departments')) {
            return;
        }

        $aliases = [
            'it-helpdesk' => 'helpdesk-technology',
            'registration-records' => 'registrar-records',
        ];

        foreach ($aliases as $oldSlug => $canonicalSlug) {
            $targetExists = DB::table('departments')->where('slug', $canonicalSlug)->exists();
            if (! $targetExists) {
                DB::table('departments')
                    ->where('slug', $oldSlug)
                    ->update([
                        'slug' => $canonicalSlug,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive slug alignment
    }
};
